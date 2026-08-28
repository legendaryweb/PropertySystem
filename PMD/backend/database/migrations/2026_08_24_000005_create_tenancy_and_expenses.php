<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->bigInteger('contractual_rent_cents');
            $table->unsignedInteger('escalation_bps')->default(0);
            $table->unsignedTinyInteger('escalation_month')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->bigInteger('deposit_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('lease_escalations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->date('effective_on');
            $table->bigInteger('new_rent_cents');
            $table->timestamps();
        });

        Schema::create('rental_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->date('period_on');
            $table->bigInteger('amount_cents');
            $table->string('status')->default('confirmed');
            $table->timestamps();
        });

        Schema::create('rental_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->date('received_on');
            $table->bigInteger('amount_cents');
            $table->string('status')->default('confirmed');
            $table->char('checksum', 71)->nullable();
            $table->timestamps();
        });

        Schema::create('vacancies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('category');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->date('relates_to_on')->nullable();
            $table->string('status')->default('confirmed');
            $table->char('checksum', 71)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('vacancies');
        Schema::dropIfExists('rental_receipts');
        Schema::dropIfExists('rental_invoices');
        Schema::dropIfExists('lease_escalations');
        Schema::dropIfExists('leases');
        Schema::dropIfExists('tenants');
    }
};
