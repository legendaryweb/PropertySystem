<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3.1 — property registry (deliverable E §3.2).
 *
 * The registry is a `registry` schema inside the `pip` database, accessed only
 * over HTTP and never by a foreign key from a PIP table (E §3.5). It mints the
 * `property_uid` that PIP and PMD both store, so neither owns it.
 *
 * The raw identity columns below match E §3.2 exactly. The `*_norm` columns are
 * the normalised comparison keys E §3.3 requires ("case-fold, collapse
 * whitespace, strip punctuation, drop noise words"); they are stored so the
 * exact/strong rules can be answered with indexed lookups rather than a scan.
 */
return new class extends Migration
{
    public function up(): void
    {
        // `migrate:fresh` drops only tables in the connection's search_path
        // (`public`), never the `registry` schema. Recreating from scratch keeps
        // the migration idempotent across repeated test runs; in production this
        // is a one-shot no-op because the schema does not yet exist.
        DB::statement('DROP SCHEMA IF EXISTS registry CASCADE');
        DB::statement('CREATE SCHEMA registry');

        Schema::create('registry.properties', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->text('erf_number')->nullable();
            $table->text('scheme_name')->nullable();
            $table->text('scheme_number')->nullable();
            $table->text('unit_number')->nullable();
            $table->text('title_deed_number')->nullable();
            $table->text('municipality')->nullable();
            $table->text('suburb')->nullable();
            $table->text('normalised_address')->nullable();

            $table->text('erf_number_norm')->nullable();
            $table->text('scheme_name_norm')->nullable();
            $table->text('scheme_number_norm')->nullable();
            $table->text('unit_number_norm')->nullable();
            $table->text('title_deed_number_norm')->nullable();
            $table->text('municipality_norm')->nullable();
            $table->text('suburb_norm')->nullable();

            $table->timestamps();

            $table->index('title_deed_number_norm');
            $table->index(['scheme_number_norm', 'unit_number_norm']);
            $table->index(['scheme_name_norm', 'unit_number_norm', 'suburb_norm']);
            $table->index(['erf_number_norm', 'municipality_norm']);
        });

        Schema::create('registry.property_aliases', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uid');
            $table->text('source')->nullable();
            $table->text('source_ref')->nullable();
            $table->jsonb('claimed_identity')->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->text('resolved_by');
            $table->timestamp('created_at')->useCurrent();

            // Internal to the registry — not a PIP-table foreign key (E §3.5).
            $table->foreign('uid')->references('uid')->on('registry.properties');
            $table->unique(['source', 'source_ref']);
        });

        Schema::create('registry.merge_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('kept_uid');
            $table->uuid('merged_uid');
            $table->text('reason')->nullable();
            $table->timestamp('merged_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registry.merge_log');
        Schema::dropIfExists('registry.property_aliases');
        Schema::dropIfExists('registry.properties');
        DB::statement('DROP SCHEMA IF EXISTS registry');
    }
};
