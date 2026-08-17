<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_entities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type'); // personal | business | trust (K §2.1)
            $table->string('name');
            $table->string('tax_reference_number')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_entities');
    }
};
