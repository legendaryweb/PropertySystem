<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3.1 — relax `properties.property_uid` to a non-unique reference.
 *
 * Phase 2.4 minted one provisional uid per PIP row, so uniqueness held trivially.
 * Once the registry (E §3.1) mints one uid per *physical* unit, a single unit can
 * be represented by several PIP rows — one per listing source — so the column
 * becomes a many-to-one reference and must allow duplicates. Listing-level
 * dedupe stays on the partial unique index `(external_source, external_id)`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropUnique(['property_uid']);
            $table->index('property_uid');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['property_uid']);
            // Restoring uniqueness assumes no duplicate uids have been written
            // since this migration ran; that is the pre-Phase-3.1 state.
            $table->unique('property_uid');
        });
    }
};
