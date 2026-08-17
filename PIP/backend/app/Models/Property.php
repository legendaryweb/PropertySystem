<?php

namespace App\Models;

use App\Contracts\RegistryResolver;
use App\Domain\Reference\ChecksumSource;
use App\Domain\Reference\ComputesChecksum;
use App\Domain\Reference\ReferenceEnvelope;
use App\Models\Concerns\RecordsOutboxEvents;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Property extends Model implements ChecksumSource
{
    use ComputesChecksum, HasFactory, RecordsOutboxEvents, SoftDeletes;

    protected $fillable = [
        'user_id',
        'complex_id',
        'suburb_id',
        'estate_agent_id',
        'address',
        'erf_number',
        'scheme_name',
        'scheme_number',
        'unit_number',
        'title_deed_number',
        'external_source',
        'external_id',
        'property_uid',
        'latitude',
        'longitude',
        'bedrooms',
        'bathrooms',
        'listing_price',
        'monthly_levies',
        'monthly_rates',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'listing_price' => 'decimal:2',
            'monthly_levies' => 'decimal:2',
            'monthly_rates' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'metadata' => 'array',
        ];
    }

    /**
     * `property_uid` is minted by the registry, never locally (deliverable E §3.6).
     * The registry resolves the property's identity claims to a stable uid; PIP
     * stores it and does not own it. Phase 3.1 removed the provisional local
     * minting that Phase 2.4 used before the registry existed.
     */
    protected static function booted(): void
    {
        static::creating(function (self $property): void {
            if ($property->property_uid === null) {
                $property->property_uid = app(RegistryResolver::class)
                    ->resolve($property->registryClaims())['property_uid'];
            }
        });

        static::saved(function (self $property): void {
            static::syncLocation($property);
        });
    }

    /**
     * Identity claims for the registry (deliverable E §3.3). Suburb and
     * municipality names are denormalised through the suburb relationship so the
     * strong-match rules (4 and 5) have something to compare.
     *
     * @return array<string, mixed>
     */
    public function registryClaims(): array
    {
        $claims = [
            'source' => $this->external_source,
            'source_ref' => $this->external_id,
            'erf_number' => $this->erf_number,
            'scheme_name' => $this->scheme_name,
            'scheme_number' => $this->scheme_number,
            'unit_number' => $this->unit_number,
            'title_deed_number' => $this->title_deed_number,
            'municipality' => null,
            'suburb' => null,
            'address' => $this->address,
        ];

        if ($this->suburb_id !== null) {
            $suburb = $this->suburb()->with('municipality')->first();

            if ($suburb !== null) {
                $claims['suburb'] = $suburb->name;
                $claims['municipality'] = $suburb->municipality?->name;
            }
        }

        return $claims;
    }

    /**
     * Material fields for a cross-system reference checksum (deliverable E §4.1).
     *
     * Material = facts a consumer renders or reasons over: the identity of the
     * unit, the asking price and running costs, and its location. Excluded on
     * purpose: `description`/`metadata` (marketing copy), `external_source`/
     * `external_id` (PIP's internal dedupe key), relationship ids and
     * timestamps — so a cosmetic edit never churns the checksum.
     *
     * @return array<string, mixed>
     */
    public function checksumFields(): array
    {
        return [
            'address' => $this->address,
            'erf_number' => $this->erf_number,
            'scheme_name' => $this->scheme_name,
            'scheme_number' => $this->scheme_number,
            'unit_number' => $this->unit_number,
            'title_deed_number' => $this->title_deed_number,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'listing_price' => $this->listing_price,
            'monthly_levies' => $this->monthly_levies,
            'monthly_rates' => $this->monthly_rates,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'property_uid' => $this->property_uid,
        ];
    }

    protected function outboxEntity(): string
    {
        return 'property';
    }

    protected function outboxEntityUid(): ?string
    {
        return $this->property_uid;
    }

    /**
     * A cross-system reference envelope for this property (deliverable E §4),
     * read at `$asOf`. `display` is a render-only cache; the checksum is the
     * part a consumer compares to detect a material change.
     *
     * @param  array<string, mixed>  $display
     */
    public function referenceEnvelope(DateTimeInterface $asOf, array $display = []): ReferenceEnvelope
    {
        return new ReferenceEnvelope(
            system: ReferenceEnvelope::SYSTEM_PIP,
            entity: 'property',
            id: $this->id,
            checksum: $this->referenceChecksum(),
            asOf: $asOf->format('Y-m-d\TH:i:s\Z'),
            uid: $this->property_uid,
            propertyUid: $this->property_uid,
            display: $display,
        );
    }

    /**
     * Keep the PostGIS `location` geography column in sync with the decimal
     * `latitude`/`longitude` columns, which remain the plain-JSON API
     * representation. `location` has no Eloquent cast (PostgreSQL geography is
     * not an attribute type Laravel can round-trip), so it is written directly
     * after the row is persisted.
     *
     * PostgreSQL-only: the geography type and PostGIS functions do not exist on
     * other drivers, and on those the radius query uses a decimal bounding box
     * instead (see scopeWithinRadius).
     */
    private static function syncLocation(self $property): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // ST_MakePoint(longitude, latitude): x first, then y. NULL coordinates
        // produce a NULL point, clearing the location when coords are removed.
        DB::update(
            'UPDATE properties SET location = ST_SetSRID(ST_MakePoint(?::float8, ?::float8), 4326)::geography WHERE id = ?',
            [$property->longitude, $property->latitude, $property->id],
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function complex(): BelongsTo
    {
        return $this->belongsTo(Complex::class);
    }

    public function suburb(): BelongsTo
    {
        return $this->belongsTo(Suburb::class);
    }

    public function estateAgent(): BelongsTo
    {
        return $this->belongsTo(EstateAgent::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(ListingPricePoint::class);
    }

    /**
     * Restrict to properties within `$kilometers` of a point.
     *
     * On PostgreSQL this uses the PostGIS `geography` column added in Phase 2.6
     * (`ST_DWithin`, exact great-circle distance). On any other driver — which
     * has no spatial type — it falls back to a latitude/longitude bounding box:
     * a superset, not an exact radius.
     */
    public function scopeWithinRadius(Builder $query, ?float $latitude, ?float $longitude, ?float $kilometers): Builder
    {
        if ($latitude === null || $longitude === null || $kilometers === null || $kilometers <= 0) {
            return $query;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query->whereRaw(
                'ST_DWithin(location, ST_SetSRID(ST_MakePoint(?::float8, ?::float8), 4326)::geography, ?::float8)',
                [$longitude, $latitude, $kilometers * 1000],
            );
        }

        return $this->boundingBox($query, $latitude, $longitude, $kilometers);
    }

    /**
     * Approximate fallback: ~111.32 km per degree of longitude at the equator,
     * scaled by cos(latitude). The cosine is clamped to avoid division by zero
     * near the poles.
     */
    private function boundingBox(Builder $query, float $latitude, float $longitude, float $kilometers): Builder
    {
        $latDelta = $kilometers / 110.574;
        $lngDelta = $kilometers / (111.320 * max(cos(deg2rad($latitude)), 0.0001));

        return $query
            ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
            ->whereBetween('longitude', [$longitude - $lngDelta, $longitude + $lngDelta]);
    }
}
