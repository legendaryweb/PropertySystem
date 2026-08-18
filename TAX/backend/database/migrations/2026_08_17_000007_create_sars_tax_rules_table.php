<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sars_tax_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Stable machine key (e.g. SECTION_7C_OFFICIAL_RATE) — never the PK.
            $table->string('rule_id');
            // personal | company | trust | donations | official_rate | medical
            $table->string('tax_type');
            $table->string('rule_name');
            $table->date('effective_from');
            // Null means "still current" (K §4.1).
            $table->date('effective_to')->nullable();
            // Year-scoped rules ("2026/27"); null for date-scoped rules.
            $table->string('tax_year')->nullable();
            // Decimal string, JSON for bracket tables / age bands, null for descriptive rules.
            $table->text('value')->nullable();
            // ZAR | percent | ratio | count | bracket_table
            $table->string('unit');
            // flat_amount | percentage | progressive_brackets | per_period_rate | credit_per_month
            $table->string('calculation_method')->nullable();
            $table->string('source_url')->nullable();
            $table->string('source_document')->nullable();
            $table->date('source_date')->nullable();
            $table->timestamp('retrieved_at')->nullable();
            // PENDING_REVIEW | ACTIVE | SUPERSEDED | REJECTED
            $table->string('status');
            // Extraction confidence, exposed as presentation_level across boundaries.
            $table->string('confidence')->nullable();
            $table->text('notes')->nullable();
            // Row id of the version this one replaces (append-only supersession).
            $table->foreignUuid('supersedes_rule_id')->nullable()->constrained('sars_tax_rules')->nullOnDelete();
            $table->timestamps();

            $table->index('rule_id');
            $table->index('tax_type');
            $table->index('status');
        });

        // K §4.2 rule 4: one ACTIVE row per (rule_id, scope) per instant. Overlapping
        // effective ranges for the same rule_id are a data error the schema must
        // prevent, not a runtime concern. daterange uses inclusive bounds ('[]'), so
        // adjacent periods (e.g. …-28 Feb and 1 Mar-…) do not overlap.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement(
                'ALTER TABLE sars_tax_rules '
                .'ADD CONSTRAINT sars_tax_rules_no_overlapping_ranges '
                .'EXCLUDE USING gist (rule_id WITH =, daterange(effective_from, effective_to, \'[]\') WITH &&)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sars_tax_rules');
    }
};
