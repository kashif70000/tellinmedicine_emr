<?php

namespace App\Services;

use App\Models\DirectoryFacility;
use App\Models\Laboratory;
use App\Models\Pharmacy;
use Illuminate\Support\Collection;

class DirectoryFacilitySyncService
{
    /**
     * Sync a Pharmacy record into directory_facilities (insert or enrich).
     */
    public function syncFromPharmacy(Pharmacy $pharmacy, string $country = 'US'): DirectoryFacility
    {
        $country = strtoupper(trim($country ?: 'US'));
        $source = $pharmacy->source ?: 'scraper';

        return $this->upsertFacility(DirectoryFacility::TYPE_PHARMACY, [
            'name' => $pharmacy->name,
            'category' => 'pharmacy',
            'street_address' => $pharmacy->street_address,
            'city' => $pharmacy->city,
            'state' => $pharmacy->state,
            'postal_code' => $pharmacy->postal_code,
            'country' => $country,
            'phone' => $pharmacy->phone,
            'fax' => $pharmacy->fax,
            'website' => $pharmacy->website,
            'latitude' => $pharmacy->latitude,
            'longitude' => $pharmacy->longitude,
            'npi' => $pharmacy->npi,
            'primary_source' => $source,
            'external_id' => $pharmacy->google_place_id ?: $pharmacy->npi,
            'external_url' => $pharmacy->external_source_url,
        ]);
    }

    /**
     * Sync a Laboratory record into directory_facilities (insert or enrich).
     */
    public function syncFromLaboratory(Laboratory $lab, string $country = 'US'): DirectoryFacility
    {
        $country = strtoupper(trim($country ?: 'US'));
        $source = $lab->source ?: 'scraper';

        return $this->upsertFacility(DirectoryFacility::TYPE_LABORATORY, [
            'name' => $lab->name,
            'category' => $lab->category ?: 'laboratory',
            'street_address' => $lab->street_address,
            'city' => $lab->city,
            'state' => $lab->state,
            'postal_code' => $lab->postal_code,
            'country' => $country,
            'phone' => $lab->phone,
            'fax' => $lab->fax,
            'website' => $lab->website,
            'latitude' => $lab->latitude,
            'longitude' => $lab->longitude,
            'npi' => $lab->npi,
            'primary_source' => $source,
            'external_id' => $lab->google_place_id ?: $lab->npi,
            'external_url' => $lab->external_source_url,
        ]);
    }

    /**
     * Promote a DirectoryFacility (pharmacy) into the pharmacies table so FK relations remain intact.
     */
    public function promoteToPharmacy(DirectoryFacility $facility): Pharmacy
    {
        $existing = null;

        if (!empty($facility->npi)) {
            $existing = Pharmacy::where('npi', $facility->npi)->first();
        }

        if (!$existing) {
            $query = Pharmacy::where('name', $facility->name);
            if ($facility->city) {
                $query->where('city', $facility->city);
            }
            if ($facility->state) {
                $query->where('state', $facility->state);
            }
            if ($facility->street_address) {
                $query->where('street_address', $facility->street_address);
            }
            $existing = $query->first();
        }

        if ($existing) {
            $updates = [];
            foreach (['street_address', 'city', 'state', 'postal_code', 'phone', 'fax', 'website', 'npi'] as $field) {
                if (empty($existing->{$field}) && !empty($facility->{$field})) {
                    $updates[$field] = $facility->{$field};
                }
            }
            if ($existing->latitude === null && $facility->latitude !== null) {
                $updates['latitude'] = $facility->latitude;
                $updates['longitude'] = $facility->longitude;
            }
            if (!empty($updates)) {
                $existing->update($updates);
            }

            return $existing;
        }

        return Pharmacy::create([
            'name' => $facility->name,
            'street_address' => $facility->street_address,
            'city' => $facility->city,
            'state' => $facility->state,
            'postal_code' => $facility->postal_code,
            'phone' => $facility->phone,
            'fax' => $facility->fax,
            'npi' => $facility->npi,
            'website' => $facility->website,
            'latitude' => $facility->latitude,
            'longitude' => $facility->longitude,
            'source' => $facility->primary_source ?: 'directory_facilities',
            'external_source_url' => $facility->external_url,
        ]);
    }

    /**
     * Promote a DirectoryFacility (laboratory) into the laboratories table so FK relations remain intact.
     */
    public function promoteToLaboratory(DirectoryFacility $facility): Laboratory
    {
        $existing = null;

        if (!empty($facility->npi)) {
            $existing = Laboratory::where('npi', $facility->npi)->first();
        }

        if (!$existing) {
            $query = Laboratory::where('name', $facility->name);
            if ($facility->city) {
                $query->where('city', $facility->city);
            }
            if ($facility->state) {
                $query->where('state', $facility->state);
            }
            if ($facility->street_address) {
                $query->where('street_address', $facility->street_address);
            }
            $existing = $query->first();
        }

        if ($existing) {
            $updates = [];
            foreach (['category', 'street_address', 'city', 'state', 'postal_code', 'phone', 'fax', 'website', 'npi'] as $field) {
                if (empty($existing->{$field}) && !empty($facility->{$field})) {
                    $updates[$field] = $facility->{$field};
                }
            }
            if ($existing->latitude === null && $facility->latitude !== null) {
                $updates['latitude'] = $facility->latitude;
                $updates['longitude'] = $facility->longitude;
            }
            if (!empty($updates)) {
                $existing->update($updates);
            }

            return $existing;
        }

        return Laboratory::create([
            'name' => $facility->name,
            'category' => $facility->category,
            'street_address' => $facility->street_address,
            'city' => $facility->city,
            'state' => $facility->state,
            'postal_code' => $facility->postal_code,
            'phone' => $facility->phone,
            'fax' => $facility->fax,
            'npi' => $facility->npi,
            'website' => $facility->website,
            'latitude' => $facility->latitude,
            'longitude' => $facility->longitude,
            'source' => $facility->primary_source ?: 'directory_facilities',
            'external_source_url' => $facility->external_url,
        ]);
    }

    /**
     * Search pharmacies across directory_facilities and promote top matches to pharmacies table.
     *
     * @return Collection<int, Pharmacy>
     */
    public function searchPharmaciesForClinical(string $term, int $limit = 15): Collection
    {
        $facilities = DirectoryFacility::query()
            ->ofType(DirectoryFacility::TYPE_PHARMACY)
            ->search($term)
            ->orderByRaw(
                'CASE WHEN name = ? THEN 1 WHEN name LIKE ? THEN 2 WHEN city LIKE ? THEN 3 ELSE 4 END',
                [$term, "{$term}%", "{$term}%"]
            )
            ->orderBy('name')
            ->limit($limit)
            ->get();

        if ($facilities->isEmpty()) {
            return Pharmacy::query()
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('street_address', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%")
                        ->orWhere('state', 'like', "%{$term}%")
                        ->orWhere('postal_code', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orderBy('name')
                ->limit($limit)
                ->get();
        }

        return $facilities->map(fn (DirectoryFacility $f) => $this->promoteToPharmacy($f))
            ->unique('id')
            ->values();
    }

    /**
     * Search laboratories across directory_facilities and promote top matches to laboratories table.
     *
     * @return Collection<int, Laboratory>
     */
    public function searchLaboratoriesForClinical(string $term, int $limit = 15): Collection
    {
        $facilities = DirectoryFacility::query()
            ->ofType(DirectoryFacility::TYPE_LABORATORY)
            ->search($term)
            ->orderByRaw(
                'CASE WHEN name = ? THEN 1 WHEN name LIKE ? THEN 2 WHEN city LIKE ? THEN 3 ELSE 4 END',
                [$term, "{$term}%", "{$term}%"]
            )
            ->orderBy('name')
            ->limit($limit)
            ->get();

        if ($facilities->isEmpty()) {
            return Laboratory::query()
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('category', 'like', "%{$term}%")
                        ->orWhere('street_address', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%")
                        ->orWhere('state', 'like', "%{$term}%")
                        ->orWhere('postal_code', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orderBy('name')
                ->limit($limit)
                ->get();
        }

        return $facilities->map(fn (DirectoryFacility $f) => $this->promoteToLaboratory($f))
            ->unique('id')
            ->values();
    }

    /**
     * Upsert a record into directory_facilities with dedupe_key safety.
     */
    protected function upsertFacility(string $facilityType, array $data): DirectoryFacility
    {
        $country = strtoupper((string) ($data['country'] ?? 'US'));
        $nameKey = preg_replace('/[^a-z0-9]+/', '', strtolower((string) $data['name']));
        $lat = $data['latitude'] ?? null;
        $lon = $data['longitude'] ?? null;
        $extId = $data['external_id'] ?? null;

        if ($lat !== null && $lon !== null) {
            $dedupeBase = "{$country}|{$facilityType}|{$nameKey}|" . round((float) $lat, 3) . '|' . round((float) $lon, 3);
        } else {
            $addrKey = preg_replace('/[^a-z0-9]+/', '', strtolower((string) ($data['street_address'] ?? '')));
            $cityKey = preg_replace('/[^a-z0-9]+/', '', strtolower((string) ($data['city'] ?? '')));
            $dedupeBase = "{$country}|{$facilityType}|{$nameKey}|{$addrKey}|{$cityKey}|{$extId}";
        }
        $dedupeKey = sha1($dedupeBase);

        $existing = null;
        if (!empty($data['npi'])) {
            $existing = DirectoryFacility::where('npi', $data['npi'])
                ->where('facility_type', $facilityType)
                ->first();
        }
        if (!$existing) {
            $existing = DirectoryFacility::where('dedupe_key', $dedupeKey)->first();
        }

        $source = (string) ($data['primary_source'] ?? 'scraper');

        if ($existing) {
            $sources = is_array($existing->sources_found) ? $existing->sources_found : [];
            if (!in_array($source, $sources, true)) {
                $sources[] = $source;
            }

            $updates = ['sources_found' => $sources];
            foreach (['category', 'street_address', 'city', 'state', 'postal_code', 'phone', 'fax', 'website', 'npi', 'external_id', 'external_url'] as $field) {
                if (empty($existing->{$field}) && !empty($data[$field])) {
                    $updates[$field] = $data[$field];
                }
            }
            if ($existing->latitude === null && $lat !== null) {
                $updates['latitude'] = $lat;
                $updates['longitude'] = $lon;
            }
            $existing->update($updates);

            return $existing;
        }

        return DirectoryFacility::create([
            'facility_type' => $facilityType,
            'name' => mb_substr((string) $data['name'], 0, 255),
            'category' => isset($data['category']) ? mb_substr((string) $data['category'], 0, 255) : null,
            'street_address' => isset($data['street_address']) ? mb_substr((string) $data['street_address'], 0, 255) : null,
            'city' => isset($data['city']) ? mb_substr((string) $data['city'], 0, 120) : null,
            'state' => isset($data['state']) ? mb_substr((string) $data['state'], 0, 60) : null,
            'postal_code' => isset($data['postal_code']) ? mb_substr((string) $data['postal_code'], 0, 20) : null,
            'country' => $country,
            'phone' => isset($data['phone']) ? mb_substr((string) $data['phone'], 0, 40) : null,
            'fax' => isset($data['fax']) ? mb_substr((string) $data['fax'], 0, 40) : null,
            'website' => $data['website'] ?? null,
            'latitude' => $lat,
            'longitude' => $lon,
            'npi' => $data['npi'] ?? null,
            'primary_source' => $source,
            'sources_found' => [$source],
            'external_id' => $extId ? mb_substr((string) $extId, 0, 191) : null,
            'external_url' => $data['external_url'] ?? null,
            'dedupe_key' => $dedupeKey,
            'metadata' => [],
        ]);
    }
}
