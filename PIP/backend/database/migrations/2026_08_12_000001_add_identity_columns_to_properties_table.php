<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Phase 2.4 — property identity (roadmap G5, deliverable E §2.1).
 *
 * Additive and reversible: new nullable columns plus two indexes. No existing
 * column is altered and no data is destroyed on rollback.
 *
 * All columns are nullable because listing data is genuinely incomplete — a
 * portal listing rarely carries a title deed number. Requiring complete
 * identity would reject most real input.
 */
return new class extends Migration
{
    /**
     * Partial so that rows without external identifiers do not collide with each
     * other on NULL, and so a soft-deleted property does not block re-ingest of
     * the same listing. Valid in both PostgreSQL and SQLite.
     */
    private const EXTERNAL_INDEX = 'properties_external_source_external_id_unique';

    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('erf_number')->nullable()->after('address');
            $table->string('scheme_name')->nullable()->after('erf_number');
            $table->string('scheme_number')->nullable()->after('scheme_name');
            $table->string('unit_number')->nullable()->after('scheme_number');
            $table->string('title_deed_number')->nullable()->after('unit_number');
            $table->string('external_source')->nullable()->after('title_deed_number');
            $table->string('external_id')->nullable()->after('external_source');
            $table->uuid('property_uid')->nullable()->after('external_id');

            $table->unique('property_uid');
            $table->index(['scheme_number', 'unit_number']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX '.self::EXTERNAL_INDEX.' ON properties (external_source, external_id) '
            .'WHERE external_source IS NOT NULL AND external_id IS NOT NULL AND deleted_at IS NULL'
        );

        $this->backfillProvisionalUids();
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS '.self::EXTERNAL_INDEX);

        Schema::table('properties', function (Blueprint $table) {
            $table->dropUnique(['property_uid']);
            $table->dropIndex(['scheme_number', 'unit_number']);

            $table->dropColumn([
                'erf_number',
                'scheme_name',
                'scheme_number',
                'unit_number',
                'title_deed_number',
                'external_source',
                'external_id',
                'property_uid',
            ]);
        });
    }

    /**
     * Provisional uids only. Until the registry exists (Phase 3.1) PIP mints its
     * own; the registry reconciles them afterwards. Safe because no other system
     * has consumed a uid yet — see deliverable E §3.6.
     */
    private function backfillProvisionalUids(): void
    {
        DB::table('properties')
            ->whereNull('property_uid')
            ->orderBy('id')
            ->chunkById(100, function ($properties) {
                foreach ($properties as $property) {
                    DB::table('properties')
                        ->where('id', $property->id)
                        ->update(['property_uid' => (string) Str::uuid7()]);
                }
            });
    }
};
