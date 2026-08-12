<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_price_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('ZAR');
            $table->timestamp('observed_at');
            $table->string('source')->nullable();
            $table->foreignId('evidence_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('previous_amount', 14, 2)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['property_id', 'observed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_price_points');
    }
};
