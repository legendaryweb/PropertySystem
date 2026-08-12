<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fact_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_fact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evidence_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['knowledge_fact_id', 'evidence_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fact_evidence');
    }
};
