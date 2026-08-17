<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_entity_relationships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('source_entity_id')->constrained('tax_entities')->cascadeOnDelete();
            $table->foreignUuid('target_entity_id')->constrained('tax_entities')->cascadeOnDelete();
            // shareholding | beneficiary | founder (K §2.3). Connected-person is
            // *derived* from these plus family relationship, never stored (K §2.3).
            $table->string('type');
            // Shareholding carries count and class; null for other types.
            $table->unsignedBigInteger('share_count')->nullable();
            $table->string('share_class')->nullable();
            $table->timestamps();

            $table->unique(['source_entity_id', 'target_entity_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_entity_relationships');
    }
};
