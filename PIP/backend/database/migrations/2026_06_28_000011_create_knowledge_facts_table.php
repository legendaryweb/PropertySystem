<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->string('fact_key');
            $table->jsonb('fact_value');
            $table->decimal('confidence', 5, 4)->default(0.5);
            $table->string('verification_status')->default('unverified');
            $table->unsignedInteger('source_count')->default(1);
            $table->unsignedInteger('evidence_count')->default(0);
            $table->timestamp('last_verified_at')->nullable();
            $table->foreignId('supersedes_id')->nullable()->constrained('knowledge_facts')->nullOnDelete();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id', 'fact_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_facts');
    }
};
