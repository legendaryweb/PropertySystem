<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ownership_entities', function (Blueprint $table) {
            $table->unsignedTinyInteger('financial_year_start_month')->default(1);
        });

        Schema::table('arrears', function (Blueprint $table) {
            $table->bigInteger('written_off_cents')->default(0);
        });

        Schema::table('tenant_deposits', function (Blueprint $table) {
            $table->bigInteger('accrued_interest_cents')->default(0);
        });

        Schema::create('other_incomes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('kind');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->date('relates_to_on');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_incomes');
        Schema::table('tenant_deposits', function (Blueprint $table) {
            $table->dropColumn('accrued_interest_cents');
        });
        Schema::table('arrears', function (Blueprint $table) {
            $table->dropColumn('written_off_cents');
        });
        Schema::table('ownership_entities', function (Blueprint $table) {
            $table->dropColumn('financial_year_start_month');
        });
    }
};
