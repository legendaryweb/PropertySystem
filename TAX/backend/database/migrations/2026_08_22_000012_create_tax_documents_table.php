<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tax_profile_id')->constrained('tax_profiles')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('mime');
            $table->unsignedBigInteger('byte_size');
            $table->string('checksum_sha256', 64);
            $table->string('storage_path');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tax_profile_id', 'created_at']);
            $table->index('checksum_sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_documents');
    }
};
