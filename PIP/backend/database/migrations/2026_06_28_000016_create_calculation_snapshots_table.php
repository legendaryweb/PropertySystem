<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculation_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('engine');
            $table->string('engine_version');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->jsonb('inputs');
            $table->jsonb('outputs');
            $table->timestamp('calculated_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id', 'engine']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_snapshots');
    }
};
