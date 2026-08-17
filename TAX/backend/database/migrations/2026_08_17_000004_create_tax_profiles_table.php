<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tax_entity_id')->constrained('tax_entities')->cascadeOnDelete();
            $table->foreignUuid('tax_year_id')->constrained('tax_years')->restrictOnDelete();
            // Per-company override of the tax year's dates (K §14.4); null means
            // "inherit the tax year". Individuals and trusts use the default.
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            // Whether the year is open or closed (K §2.2). Closure is explicit
            // and deferred to Phase 6.10 (K-Q6); default open.
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['tax_entity_id', 'tax_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_profiles');
    }
};
