<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.6 — PostGIS spatial location (roadmap G7).
 *
 * Adds a `geography(Point, 4326)` column to `properties` and `complexes`,
 * each with a GiST index, and backfills `properties.location` from the
 * existing decimal `latitude`/`longitude` columns.
 *
 * PostGIS is PostgreSQL-only, so this migration is a no-op on every other
 * driver — the feature tests run on SQLite, which has no spatial type, and
 * `Property::scopeWithinRadius()` falls back to a bounding box there.
 *
 * The decimal columns are kept as the plain-JSON API representation and are
 * never dropped. `complexes` has no coordinate source yet, so its geography
 * column starts NULL and is populated once a coordinate source exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->isPostgres()) {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        DB::statement('ALTER TABLE properties ADD COLUMN location geography(Point, 4326)');
        DB::statement('ALTER TABLE complexes ADD COLUMN location geography(Point, 4326)');

        DB::statement('CREATE INDEX properties_location_gist ON properties USING GIST (location)');
        DB::statement('CREATE INDEX complexes_location_gist ON complexes USING GIST (location)');

        DB::statement(
            'UPDATE properties '
            .'SET location = ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography '
            .'WHERE latitude IS NOT NULL AND longitude IS NOT NULL'
        );
    }

    public function down(): void
    {
        if (! $this->isPostgres()) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS properties_location_gist');
        DB::statement('DROP INDEX IF EXISTS complexes_location_gist');

        Schema::table('properties', function ($table) {
            $table->dropColumn('location');
        });

        Schema::table('complexes', function ($table) {
            $table->dropColumn('location');
        });
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
