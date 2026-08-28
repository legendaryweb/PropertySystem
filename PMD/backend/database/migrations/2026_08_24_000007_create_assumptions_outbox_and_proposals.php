<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assumption_sets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assumptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('assumption_set_id')->constrained('assumption_sets')->cascadeOnDelete();
            $table->string('key');
            $table->bigInteger('value');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->index(['ownership_entity_id', 'key', 'effective_from']);
        });

        Schema::create('strategy_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('key');
            $table->bigInteger('threshold');
            $table->bigInteger('watch_band')->default(0);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->timestamps();
        });

        Schema::create('scenarios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('name');
            $table->json('modifications');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('checksum', 64);
            $table->string('kind')->nullable();
            $table->timestamps();
        });

        Schema::create('proposed_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ownership_entity_id')->constrained('ownership_entities')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('entity');
            $table->json('payload');
            $table->string('status')->default('proposed');
            $table->string('source')->default('human');
            $table->timestamps();
        });

        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->string('entity');
            $table->uuid('entity_id');
            $table->uuid('entity_uid')->nullable();
            $table->string('change');
            $table->string('checksum')->nullable();
            $table->timestamp('occurred_at');
            $table->index(['id']);
            $table->index(['entity', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('proposed_records');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('scenarios');
        Schema::dropIfExists('strategy_rules');
        Schema::dropIfExists('assumptions');
        Schema::dropIfExists('assumption_sets');
    }
};
