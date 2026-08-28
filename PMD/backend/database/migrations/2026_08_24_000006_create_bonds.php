<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bonds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('bank');
            $table->string('account_number')->nullable();
            $table->bigInteger('original_principal_cents');
            $table->unsignedInteger('original_term_months');
            $table->unsignedTinyInteger('payment_day');
            $table->bigInteger('scheduled_repayment_cents');
            $table->date('first_payment_on');
            $table->date('maturity_on')->nullable();
            $table->string('rate_type')->default('linked');
            $table->timestamps();
        });

        Schema::create('bond_rate_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('bond_id')->constrained('bonds')->cascadeOnDelete();
            $table->date('effective_on');
            $table->unsignedInteger('rate_bps');
            $table->timestamps();
            $table->unique(['bond_id', 'effective_on']);
        });

        Schema::create('bond_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('bond_id')->constrained('bonds')->cascadeOnDelete();
            $table->string('type');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->timestamps();
        });

        Schema::create('bond_statements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('bond_id')->constrained('bonds')->cascadeOnDelete();
            $table->date('statement_on');
            $table->bigInteger('closing_balance_cents');
            $table->char('checksum', 71)->nullable();
            $table->timestamps();
        });

        Schema::create('bond_reconciliation_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('bond_id')->constrained('bonds')->cascadeOnDelete();
            $table->foreignUuid('bond_statement_id')->constrained('bond_statements')->cascadeOnDelete();
            $table->bigInteger('schedule_closing_cents');
            $table->bigInteger('statement_closing_cents');
            $table->bigInteger('difference_cents');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bond_reconciliation_items');
        Schema::dropIfExists('bond_statements');
        Schema::dropIfExists('bond_movements');
        Schema::dropIfExists('bond_rate_changes');
        Schema::dropIfExists('bonds');
    }
};
