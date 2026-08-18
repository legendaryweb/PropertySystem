<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only SARS tax rules (K §4.1).
 *
 * RF-030: the self-referential FK is added in a second Schema::table call.
 * Declaring it inside Schema::create is rejected by Postgres ("no unique
 * constraint matching given keys") and the table is never created.
 *
 * RF-001: the overlap exclusion is partial — ACTIVE rows only — so a
 * PENDING_REVIEW proposal can occupy the same dates as a live row (K §4.2
 * rule 4, K §13.4). SUPERSEDED / REJECTED rows are likewise unconstrained.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sars_tax_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('rule_id');
            $table->string('tax_type');
            $table->string('rule_name');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('tax_year')->nullable();
            $table->text('value')->nullable();
            $table->string('unit');
            $table->string('calculation_method')->nullable();
            $table->string('source_url')->nullable();
            $table->string('source_document')->nullable();
            $table->date('source_date')->nullable();
            $table->timestamp('retrieved_at')->nullable();
            $table->string('status');
            $table->string('confidence')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('supersedes_rule_id')->nullable();
            $table->timestamps();

            $table->index('rule_id');
            $table->index('tax_type');
            $table->index('status');
            $table->index(['rule_id', 'tax_year', 'status']);
        });

        Schema::table('sars_tax_rules', function (Blueprint $table) {
            $table->foreign('supersedes_rule_id')
                ->references('id')
                ->on('sars_tax_rules')
                ->nullOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement(
                'ALTER TABLE sars_tax_rules '
                .'ADD CONSTRAINT sars_tax_rules_no_overlapping_active_ranges '
                .'EXCLUDE USING gist ('
                .'rule_id WITH =, '
                .'daterange(effective_from, effective_to, \'[]\') WITH &&'
                .') WHERE (status = \'ACTIVE\')'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sars_tax_rules');
    }
};
