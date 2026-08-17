<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Human label, e.g. "2026/27". Carries no calendar meaning of its
            // own — the dates are the source of truth (K §14.4).
            $table->string('label')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_years');
    }
};
