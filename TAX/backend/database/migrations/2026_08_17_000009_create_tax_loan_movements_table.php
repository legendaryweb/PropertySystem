<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_loan_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('loan_id')->constrained('tax_loans')->cascadeOnDelete();
            // advance | repayment (append-only; the two are never netted, K §19.2).
            $table->string('type');
            $table->bigInteger('amount_cents');
            $table->date('occurred_on');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['loan_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_loan_movements');
    }
};
