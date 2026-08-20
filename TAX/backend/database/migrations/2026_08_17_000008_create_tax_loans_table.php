<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_loans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lender_entity_id')->constrained('tax_entities')->restrictOnDelete();
            $table->foreignUuid('borrower_entity_id')->constrained('tax_entities')->restrictOnDelete();
            // ZAR as decimal string (D §5.3); integer cents live in movements.
            $table->decimal('principal', 15, 2);
            // Contractual interest rate in basis points (integer, no float).
            $table->integer('rate_bps');
            $table->string('accrual_frequency'); // monthly | annual (K §11.1)
            $table->string('payment_frequency'); // monthly | annual | none
            $table->bigInteger('interest_paid_cents')->default(0);
            $table->bigInteger('interest_unpaid_cents')->default(0);
            // Per agreement, never a system default (K §11.2): required, no default.
            $table->boolean('capitalises_interest');
            $table->date('start_date');
            $table->date('maturity')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['lender_entity_id', 'borrower_entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_loans');
    }
};
