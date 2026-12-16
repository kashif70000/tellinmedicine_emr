<?php

namespace App\Services\Fax;

use App\Models\DirectoryFacility;
use App\Models\Laboratory;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class DirectoryFacilityFaxBackfillService
{
    public function __construct(
        protected FaxMatchService $matcher
    ) {}

    /**
     * Backfill missing fax numbers on existing pharmacies and laboratories from directory_facilities.
     *
     * @param  array{type?: string, limit?: int|null, dry_run?: bool}  $options
     * @return array{pharmacies: array<string, int>, laboratories: array<string, int>}
     */
    public function backfill(array $options = []): array
    {
        $type = $options['type'] ?? 'all';
        $limit = isset($options['limit']) && (int) $options['limit'] > 0 ? (int) $options['limit'] : null;
        $dryRun = (bool) ($options['dry_run'] ?? false);

        $report = [
            'pharmacies' => ['scanned' => 0, 'matched' => 0, 'updated' => 0, 'unmatched' => 0],
            'laboratories' => ['scanned' => 0, 'matched' => 0, 'updated' => 0, 'unmatched' => 0],
        ];

        if (in_array($type, ['all', 'pharmacy', 'pharmacies'], true)) {
            $report['pharmacies'] = $this->backfillEntityType(
                Pharmacy::class,
                DirectoryFacility::TYPE_PHARMACY,
                $limit,
                $dryRun
            );
        }

        if (in_array($type, ['all', 'laboratory', 'laboratories', 'lab'], true)) {
            $report['laboratories'] = $this->backfillEntityType(
                Laboratory::class,
                DirectoryFacility::TYPE_LABORATORY,
                $limit,
                $dryRun
            );
        }

        return $report;
    }

    /**
     * Match and update a given Eloquent model class (Pharmacy or Laboratory).
     *
     * @param  class-string<Pharmacy|Laboratory>  $modelClass
     * @return array{scanned: int, matched: int, updated: int, unmatched: int}
     */
    protected function backfillEntityType(string $modelClass, string $facilityType, ?int $limit, bool $dryRun): array
    {
        $stats = ['scanned' => 0, 'matched' => 0, 'updated' => 0, 'unmatched' => 0];

        $query = $modelClass::query()
            ->where(function ($q) {
                $q->whereNull('fax')->orWhere('fax', '');
            })
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        /** @var EloquentCollection<int, Pharmacy|Laboratory> $entities */
        $entities = $query->get();

        foreach ($entities as $entity) {
            $stats['scanned']++;
            $best = $this->findBestMatch($entity, $facilityType);

            if (!$best) {
                $stats['unmatched']++;
                continue;
            }

            $stats['matched']++;

            if (!$dryRun) {
                $updates = [
                    'fax' => $best['fax'],
                    'fax_source' => 'directory_facilities',
                    'fax_lookup_status' => 'found',
                    'fax_match_score' => $best['score'],
                    'fax_lookup_notes' => 'Backfilled from directory_facilities (' . implode('; ', $best['reasons']) . ')',
                    'fax_verified_at' => now(),
                    'fax_last_checked_at' => now(),
                ];

                if (empty($entity->npi) && !empty($best['npi'])) {
                    $updates['npi'] = $best['npi'];
                }

                $entity->update($updates);
                $stats['updated']++;
            }
        }

        return $stats;
    }

    /**
     * Find the highest-scoring DirectoryFacility candidate with a valid fax number.
     *
     * @return array{fax: string, npi: ?string, score: int, reasons: array<int, string>}|null
     */
    public function findBestMatch(Pharmacy|Laboratory $entity, string $facilityType): ?array
    {
        $candidates = $this->queryCandidates($entity, $facilityType);
        if ($candidates->isEmpty()) {
            return null;
        }

        $localPayload = [
            'name' => $entity->name,
            'street_address' => $entity->street_address,
            'city' => $entity->city,
            'state' => $entity->state,
            'postal_code' => $entity->postal_code,
            'phone' => $entity->phone,
        ];

        $bestMatch = null;
        $bestScore = 0;

        foreach ($candidates as $facility) {
            $candidatePayload = [
                'npi' => (string) ($facility->npi ?? ''),
                'organization_name' => (string) $facility->name,
                'other_names' => [],
                'practice_address' => [
                    'address_1' => (string) ($facility->street_address ?? ''),
                    'city' => (string) ($facility->city ?? ''),
                    'state' => (string) ($facility->state ?? ''),
                    'postal_code' => (string) ($facility->postal_code ?? ''),
                    'telephone_number' => (string) ($facility->phone ?? ''),
                    'fax_number' => (string) ($facility->fax ?? ''),
                ],
                'mailing_address' => [],
            ];

            $scored = $this->matcher->scoreCandidate($localPayload, $candidatePayload);
            $score = (int) ($scored['score'] ?? 0);
            $fax = trim((string) ($scored['practice_fax'] ?? ''));

            if ($fax === '') {
                continue;
            }

            // Accept strong NPPES/directory confidence (>= 80) or exact phone + location/name alignment (>= 70 with phone match)
            $isAccepted = $score >= FaxMatchService::MIN_ACCEPTANCE_SCORE
                || ($score >= 70 && (($scored['breakdown']['phone'] ?? 0) === 15));

            if ($isAccepted && $score > $bestScore) {
                $bestScore = $score;
                $bestMatch = [
                    'fax' => $fax,
                    'npi' => $facility->npi ?: null,
                    'score' => $score,
                    'reasons' => $scored['reasons'] ?? [],
                ];
            }
        }

        return $bestMatch;
    }

    /**
     * Query narrow candidate rows from directory_facilities using NPI, ZIP, city/state, or phone.
     *
     * @return EloquentCollection<int, DirectoryFacility>
     */
    protected function queryCandidates(Pharmacy|Laboratory $entity, string $facilityType): EloquentCollection
    {
        $base = DirectoryFacility::query()
            ->where('facility_type', $facilityType)
            ->whereNotNull('fax')
            ->where('fax', '!=', '');

        if (!empty($entity->npi)) {
            $byNpi = (clone $base)->where('npi', $entity->npi)->limit(10)->get();
            if ($byNpi->isNotEmpty()) {
                return $byNpi;
            }
        }

        $zip5 = preg_replace('/\D+/', '', (string) ($entity->postal_code ?? ''));
        $zip5 = substr($zip5, 0, 5);
        $state = $this->normalizeUsState($entity->state);
        $city = trim((string) ($entity->city ?? ''));

        if ($zip5 !== '' && strlen($zip5) === 5) {
            $byZip = (clone $base)
                ->where('country', 'US')
                ->where('postal_code', 'like', $zip5 . '%')
                ->limit(40)
                ->get();

            if ($byZip->isNotEmpty()) {
                return $byZip;
            }
        }

        if ($state !== '' && $city !== '') {
            return (clone $base)
                ->where('country', 'US')
                ->where('state', $state)
                ->whereRaw('LOWER(city) = ?', [strtolower($city)])
                ->limit(50)
                ->get();
        }

        return new EloquentCollection();
    }

    /**
     * Normalize full US state names (e.g. MASSACHUSETTS) to 2-letter USPS codes (MA).
     */
    protected function normalizeUsState(?string $raw): string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '' || strlen($val) === 2) {
            return $val;
        }

        static $states = [
            'ALABAMA' => 'AL', 'ALASKA' => 'AK', 'ARIZONA' => 'AZ', 'ARKANSAS' => 'AR',
            'CALIFORNIA' => 'CA', 'COLORADO' => 'CO', 'CONNECTICUT' => 'CT', 'DELAWARE' => 'DE',
            'DISTRICT OF COLUMBIA' => 'DC', 'FLORIDA' => 'FL', 'GEORGIA' => 'GA', 'HAWAII' => 'HI',
            'IDAHO' => 'ID', 'ILLINOIS' => 'IL', 'INDIANA' => 'IN', 'IOWA' => 'IA',
            'KANSAS' => 'KS', 'KENTUCKY' => 'KY', 'LOUISIANA' => 'LA', 'MAINE' => 'ME',
            'MARYLAND' => 'MD', 'MASSACHUSETTS' => 'MA', 'MICHIGAN' => 'MI', 'MINNESOTA' => 'MN',
            'MISSISSIPPI' => 'MS', 'MISSOURI' => 'MO', 'MONTANA' => 'MT', 'NEBRASKA' => 'NE',
            'NEVADA' => 'NV', 'NEW HAMPSHIRE' => 'NH', 'NEW JERSEY' => 'NJ', 'NEW MEXICO' => 'NM',
            'NEW YORK' => 'NY', 'NORTH CAROLINA' => 'NC', 'NORTH DAKOTA' => 'ND', 'OHIO' => 'OH',
            'OKLAHOMA' => 'OK', 'OREGON' => 'OR', 'PENNSYLVANIA' => 'PA', 'RHODE ISLAND' => 'RI',
            'SOUTH CAROLINA' => 'SC', 'SOUTH DAKOTA' => 'SD', 'TENNESSEE' => 'TN', 'TEXAS' => 'TX',
            'UTAH' => 'UT', 'VERMONT' => 'VT', 'VIRGINIA' => 'VA', 'WASHINGTON' => 'WA',
            'WEST VIRGINIA' => 'WV', 'WISCONSIN' => 'WI', 'WYOMING' => 'WY',
        ];

        return $states[$val] ?? $val;
    }
}
