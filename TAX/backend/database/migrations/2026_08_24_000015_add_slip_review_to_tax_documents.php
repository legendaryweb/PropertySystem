<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_documents', function (Blueprint $table) {
            $table->string('kind')->default('unknown');
            $table->string('supplier')->nullable();
            $table->date('occurred_on')->nullable();
            $table->string('property_label')->nullable();
            $table->string('review_status')->default('needs_review');
            $table->bigInteger('printed_total_cents')->nullable();
            $table->json('gaps')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('tax_slip_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tax_document_id')->constrained('tax_documents')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->bigInteger('line_total_cents')->nullable();
            $table->string('catalogue_key')->nullable();
            $table->string('treatment')->default('unknown');
            $table->boolean('taxable')->nullable();
            $table->string('tax_line_code')->nullable();
            $table->timestamps();

            $table->index(['tax_document_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_slip_items');
        Schema::table('tax_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn([
                'kind',
                'supplier',
                'occurred_on',
                'property_label',
                'review_status',
                'printed_total_cents',
                'gaps',
                'confirmed_at',
            ]);
        });
    }
};
