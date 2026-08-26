<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('name');
            $table->string('role')->nullable();
            $table->timestamps();
        });

        Schema::create('organisations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('name');
            $table->string('kind')->nullable();
            $table->timestamps();
        });

        Schema::create('agm_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('complex_id')->constrained('complexes')->cascadeOnDelete();
            $table->date('held_on');
            $table->text('resolution')->nullable();
            $table->timestamps();
        });

        Schema::create('arrears', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->date('period_on');
            $table->bigInteger('contractual_cents');
            $table->bigInteger('received_cents');
            $table->bigInteger('amount_cents');
            $table->timestamps();
            $table->unique(['lease_id', 'period_on']);
        });

        Schema::create('tenant_deposits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->bigInteger('amount_cents');
            $table->date('held_on');
            $table->date('released_on')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->date('occurred_on');
            $table->string('kind');
            $table->bigInteger('amount_cents')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('financial_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->date('period_on');
            $table->string('kind');
            $table->string('value_label');
            $table->string('engine_version');
            $table->json('figures');
            $table->json('assumption_ids')->nullable();
            $table->uuid('superseded_by')->nullable();
            $table->timestamps();
            $table->index(['property_id', 'period_on', 'kind']);
        });

        Schema::create('calculations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('engine');
            $table->string('engine_version');
            $table->json('inputs');
            $table->json('assumption_ids');
            $table->json('result');
            $table->timestamp('as_of');
            $table->timestamps();
        });

        Schema::create('scenario_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('scenario_id')->constrained('scenarios')->cascadeOnDelete();
            $table->json('base');
            $table->json('modified');
            $table->string('value_label')->default('PROJECTED');
            $table->timestamps();
        });

        Schema::create('acquisition_capacity_projections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->bigInteger('available_capital_cents');
            $table->bigInteger('required_capital_cents');
            $table->bigInteger('monthly_accumulation_cents');
            $table->bigInteger('protected_reserve_cents');
            $table->unsignedInteger('months_to_capacity');
            $table->json('assumption_ids');
            $table->string('wording');
            $table->string('value_label')->default('PROJECTED');
            $table->timestamps();
        });

        Schema::create('warnings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('code');
            $table->string('value_label');
            $table->text('wording');
            $table->bigInteger('actual_cents');
            $table->bigInteger('threshold_cents');
            $table->date('period_on');
            $table->timestamps();
        });

        Schema::create('evidence', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('entity');
            $table->uuid('entity_id');
            $table->string('role')->nullable();
            $table->timestamps();
        });

        Schema::create('timeline_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('entity');
            $table->uuid('entity_id');
            $table->string('event');
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
        });

        Schema::create('amortisation_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('bond_id')->constrained('bonds')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->bigInteger('opening_cents');
            $table->bigInteger('interest_cents');
            $table->bigInteger('scheduled_repayment_cents');
            $table->bigInteger('capital_cents');
            $table->bigInteger('additional_capital_cents');
            $table->bigInteger('advances_cents');
            $table->bigInteger('total_payment_cents');
            $table->bigInteger('closing_cents');
            $table->string('value_label');
            $table->unsignedInteger('rate_bps_closing');
            $table->timestamps();
            $table->unique(['bond_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amortisation_periods');
        Schema::dropIfExists('timeline_events');
        Schema::dropIfExists('evidence');
        Schema::dropIfExists('warnings');
        Schema::dropIfExists('acquisition_capacity_projections');
        Schema::dropIfExists('scenario_results');
        Schema::dropIfExists('calculations');
        Schema::dropIfExists('financial_periods');
        Schema::dropIfExists('maintenance_events');
        Schema::dropIfExists('tenant_deposits');
        Schema::dropIfExists('arrears');
        Schema::dropIfExists('agm_records');
        Schema::dropIfExists('organisations');
        Schema::dropIfExists('people');
    }
};
