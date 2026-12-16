<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DirectoryFacility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LocationsController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $this->authorizeAdmin($request);

        $facilityType = DirectoryFacility::mapSlugToType($type);
        abort_if($facilityType === null, 404);

        $meta = $this->metaFor($facilityType, $type);

        $totals = DirectoryFacility::query()
            ->where('facility_type', $facilityType)
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL THEN 1 ELSE 0 END) as with_coords,
                SUM(CASE WHEN phone IS NOT NULL AND phone != '' THEN 1 ELSE 0 END) as with_phone
            ")
            ->first();

        $countryBreakdown = DirectoryFacility::query()
            ->where('facility_type', $facilityType)
            ->select('country', DB::raw('COUNT(*) as total'))
            ->groupBy('country')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'code' => $row->country,
                'name' => DirectoryFacility::countryLabel($row->country),
                'total' => (int) $row->total,
            ]);

        $sources = DirectoryFacility::query()
            ->where('facility_type', $facilityType)
            ->whereNotNull('primary_source')
            ->select('primary_source', DB::raw('COUNT(*) as total'))
            ->groupBy('primary_source')
            ->orderByDesc('total')
            ->get();

        return view('admin.locations.index', [
            'slug' => $type,
            'facilityType' => $facilityType,
            'meta' => $meta,
            'totalCount' => (int) ($totals->total_count ?? 0),
            'withCoordsCount' => (int) ($totals->with_coords ?? 0),
            'withPhoneCount' => (int) ($totals->with_phone ?? 0),
            'countryBreakdown' => $countryBreakdown,
            'sources' => $sources,
        ]);
    }

    public function data(Request $request, string $type): JsonResponse
    {
        $this->authorizeAdmin($request);

        $facilityType = DirectoryFacility::mapSlugToType($type);
        abort_if($facilityType === null, 404);

        $query = DirectoryFacility::query()->ofType($facilityType);

        $country = strtoupper(trim((string) $request->query('country', '')));
        if ($country !== '') {
            $query->where('country', $country);
        }

        $state = trim((string) $request->query('state', ''));
        if ($state !== '') {
            $query->where('state', $state);
        }

        $source = trim((string) $request->query('source', ''));
        if ($source !== '') {
            $query->where('primary_source', $source);
        }

        if ($request->boolean('has_coords')) {
            $query->whereNotNull('latitude')->whereNotNull('longitude');
        }

        if ($request->boolean('has_phone')) {
            $query->whereNotNull('phone')->where('phone', '!=', '');
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->search($search);
        }

        $records = $query
            ->select([
                'id',
                'facility_type',
                'name',
                'category',
                'street_address',
                'city',
                'state',
                'postal_code',
                'country',
                'phone',
                'fax',
                'website',
                'latitude',
                'longitude',
                'npi',
                'cms_facility_id',
                'clia_number',
                'primary_source',
                'sources_found',
                'external_url',
            ])
            ->orderBy('name')
            ->paginate(25);

        $records->getCollection()->transform(function (DirectoryFacility $item) {
            return [
                'id' => $item->id,
                'name' => $item->display_name ?: $item->name,
                'raw_name' => $item->name,
                'category' => $item->category,
                'street_address' => $item->street_address,
                'city' => $item->city,
                'state' => $item->state,
                'postal_code' => $item->postal_code,
                'country' => $item->country,
                'country_name' => DirectoryFacility::countryLabel($item->country),
                'phone' => $item->phone,
                'fax' => $item->fax,
                'website' => $item->website,
                'latitude' => $item->latitude,
                'longitude' => $item->longitude,
                'npi' => $item->npi,
                'cms_facility_id' => $item->cms_facility_id,
                'clia_number' => $item->clia_number,
                'primary_source' => $item->primary_source,
                'sources_found' => $item->sources_found ?: [],
                'external_url' => $item->external_url,
            ];
        });

        return response()->json($records);
    }

    public function states(Request $request, string $type): JsonResponse
    {
        $this->authorizeAdmin($request);

        $facilityType = DirectoryFacility::mapSlugToType($type);
        abort_if($facilityType === null, 404);

        $query = DirectoryFacility::query()
            ->ofType($facilityType)
            ->whereNotNull('state')
            ->where('state', '!=', '');

        $country = strtoupper(trim((string) $request->query('country', '')));
        if ($country !== '') {
            $query->where('country', $country);
        }

        $states = $query->select('state')
            ->distinct()
            ->orderBy('state')
            ->limit(250)
            ->pluck('state');

        return response()->json(['states' => $states]);
    }

    public function show(Request $request, DirectoryFacility $facility): JsonResponse
    {
        $this->authorizeAdmin($request);

        $mapUrl = null;
        if ($facility->latitude !== null && $facility->longitude !== null) {
            $mapUrl = "https://www.google.com/maps?q={$facility->latitude},{$facility->longitude}";
        }

        return response()->json([
            'id' => $facility->id,
            'facility_type' => $facility->facility_type,
            'name' => $facility->name,
            'display_name' => $facility->display_name,
            'category' => $facility->category,
            'street_address' => $facility->street_address,
            'city' => $facility->city,
            'state' => $facility->state,
            'postal_code' => $facility->postal_code,
            'country' => $facility->country,
            'country_name' => DirectoryFacility::countryLabel($facility->country),
            'phone' => $facility->phone,
            'fax' => $facility->fax,
            'website' => $facility->website,
            'latitude' => $facility->latitude,
            'longitude' => $facility->longitude,
            'map_url' => $mapUrl,
            'npi' => $facility->npi,
            'cms_facility_id' => $facility->cms_facility_id,
            'clia_number' => $facility->clia_number,
            'hospital_type' => $facility->hospital_type,
            'ownership' => $facility->ownership,
            'emergency_services' => $facility->emergency_services,
            'primary_source' => $facility->primary_source,
            'sources_found' => $facility->sources_found ?: [],
            'external_id' => $facility->external_id,
            'external_url' => $facility->external_url,
            'metadata' => $facility->metadata ?: [],
        ]);
    }

    protected function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Unauthorized. Admin access only.');
    }

    /**
     * @return array<string, string>
     */
    protected function metaFor(string $facilityType, string $slug): array
    {
        return match ($facilityType) {
            DirectoryFacility::TYPE_HOSPITAL => [
                'title' => 'Hospitals Directory',
                'subtitle' => 'Browse verified hospitals, medical centers, and regional facilities across all supported countries.',
                'singular' => 'Hospital',
                'plural' => 'Hospitals',
                'icon' => 'ti-building-hospital',
                'accent' => '#2E37A4',
                'slug' => $slug,
            ],
            DirectoryFacility::TYPE_PHARMACY => [
                'title' => 'Pharmacies Directory',
                'subtitle' => 'Browse global retail, community, and hospital pharmacies synced from official registries and open maps.',
                'singular' => 'Pharmacy',
                'plural' => 'Pharmacies',
                'icon' => 'ti-pill',
                'accent' => '#0f766e',
                'slug' => $slug,
            ],
            DirectoryFacility::TYPE_LABORATORY => [
                'title' => 'Laboratories Directory',
                'subtitle' => 'Browse clinical medical laboratories, pathology centers, and diagnostic facilities worldwide.',
                'singular' => 'Laboratory',
                'plural' => 'Laboratories',
                'icon' => 'ti-flask',
                'accent' => '#0284c7',
                'slug' => $slug,
            ],
        };
    }
}
