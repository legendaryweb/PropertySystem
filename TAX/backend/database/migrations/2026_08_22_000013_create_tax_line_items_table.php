<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_line_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tax_profile_id')->constrained('tax_profiles')->cascadeOnDelete();
            $table->foreignUuid('tax_document_id')->nullable()->constrained('tax_documents')->nullOnDelete();
            $table->string('code');
            $table->string('direction');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->string('supplier')->nullable();
            $table->string('property_label')->nullable();
            $table->string('status');
            $table->string('provenance');
            $table->string('source_system')->nullable();
            $table->string('source_entity')->nullable();
            $table->string('source_id')->nullable();
            $table->string('source_checksum', 64)->nullable();
            $table->text('review_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['tax_profile_id', 'status']);
            $table->unique(['source_system', 'source_entity', 'source_id'], 'tax_line_items_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_line_items');
    }
};
