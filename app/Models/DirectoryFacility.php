<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DirectoryFacility extends Model
{
    protected $table = 'directory_facilities';

    public const TYPE_HOSPITAL = 'hospital';
    public const TYPE_PHARMACY = 'pharmacy';
    public const TYPE_LABORATORY = 'laboratory';

    public const COUNTRY_NAMES = [
        'US' => 'United States',
        'IN' => 'India',
        'GB' => 'United Kingdom',
        'PK' => 'Pakistan',
        'UG' => 'Uganda',
        'TZ' => 'Tanzania',
        'GH' => 'Ghana',
        'SS' => 'South Sudan',
        'CA' => 'Canada',
        'AE' => 'United Arab Emirates',
    ];

    protected $fillable = [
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
        'rating',
        'review_count',
        'hospital_type',
        'ownership',
        'emergency_services',
        'primary_source',
        'sources_found',
        'external_id',
        'external_url',
        'dedupe_key',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'rating' => 'float',
            'review_count' => 'integer',
            'emergency_services' => 'boolean',
            'sources_found' => 'array',
            'metadata' => 'array',
        ];
    }

    protected $appends = [
        'display_name',
    ];

    public function getDisplayNameAttribute(): string
    {
        return Pharmacy::cleanDisplayName($this->attributes['name'] ?? '');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('facility_type', $type);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('street_address', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%")
                ->orWhere('state', 'like', "%{$term}%")
                ->orWhere('postal_code', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('npi', 'like', "%{$term}%")
                ->orWhere('cms_facility_id', 'like', "%{$term}%");
        });
    }

    public static function mapSlugToType(string $slug): ?string
    {
        return match (strtolower($slug)) {
            'hospitals', 'hospital' => self::TYPE_HOSPITAL,
            'pharmacies', 'pharmacy' => self::TYPE_PHARMACY,
            'labs', 'laboratories', 'laboratory' => self::TYPE_LABORATORY,
            default => null,
        };
    }

    public static function countryLabel(?string $code): string
    {
        if (!$code) {
            return 'Unknown';
        }
        $upper = strtoupper($code);

        return self::COUNTRY_NAMES[$upper] ?? $upper;
    }
}
