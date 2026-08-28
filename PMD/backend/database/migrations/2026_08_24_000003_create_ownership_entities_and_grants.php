<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ownership_entities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kind');
            $table->string('legal_name');
            $table->string('registration_number')->nullable();
            $table->string('tax_number')->nullable();
            $table->uuid('tax_entity_id')->nullable();
            $table->uuid('tax_profile_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['kind', 'legal_name']);
        });

        Schema::create('entity_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('grant_level');
            $table->timestamps();
            $table->unique(['ownership_entity_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_grants');
        Schema::dropIfExists('ownership_entities');
    }
};
