<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complexes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('name');
            $table->string('suburb')->nullable();
            $table->timestamps();
        });

        Schema::create('body_corporates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('complex_id')->constrained('complexes')->cascadeOnDelete();
            $table->string('name');
            $table->string('managing_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->uuid('property_uid');
            $table->foreignUuid('complex_id')->nullable()->constrained('complexes')->nullOnDelete();
            $table->string('label');
            $table->string('erf_number')->nullable();
            $table->string('scheme_name')->nullable();
            $table->string('scheme_number')->nullable();
            $table->string('unit_number')->nullable();
            $table->string('title_deed_number')->nullable();
            $table->unsignedInteger('ownership_share_bps')->default(10000);
            $table->timestamps();
            $table->unique(['ownership_entity_id', 'property_uid']);
            $table->index('property_uid');
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->bigInteger('purchase_price_cents');
            $table->bigInteger('deposit_cents')->default(0);
            $table->bigInteger('bond_funded_cents')->default(0);
            $table->date('purchased_on');
            $table->timestamps();
        });

        Schema::create('acquisition_costs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->string('kind');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->timestamps();
        });

        Schema::create('valuations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->bigInteger('amount_cents');
            $table->string('basis');
            $table->date('valued_on');
            $table->timestamps();
        });

        Schema::create('property_improvements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('kind');
            $table->bigInteger('capital_cost_cents');
            $table->bigInteger('monthly_income_cents')->default(0);
            $table->bigInteger('monthly_expense_cents')->default(0);
            $table->date('commissioned_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_improvements');
        Schema::dropIfExists('valuations');
        Schema::dropIfExists('acquisition_costs');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('body_corporates');
        Schema::dropIfExists('complexes');
    }
};
