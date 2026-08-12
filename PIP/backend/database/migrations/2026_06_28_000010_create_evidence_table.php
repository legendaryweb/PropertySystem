<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source');
            $table->string('source_type');
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->string('url')->nullable();
            $table->date('captured_date')->nullable();
            $table->date('verified_date')->nullable();
            $table->decimal('confidence', 5, 4)->default(0.5);
            $table->boolean('verified')->default(false);
            $table->string('checksum', 64)->nullable();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidence');
    }
};
