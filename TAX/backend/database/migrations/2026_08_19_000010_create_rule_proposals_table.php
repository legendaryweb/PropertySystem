<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The TAX-side rule proposal/approval workflow (K §13). Proposals are append-
 * only and never deleted (K §16.2). Only the approval action writes an ACTIVE
 * row into `sars_tax_rules`; a proposal itself can never be ACTIVE (K §13.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_proposals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('rule_id');
            $table->string('tax_type');
            $table->string('rule_name');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('tax_year')->nullable();
            $table->text('value')->nullable();
            $table->string('unit');
            $table->string('calculation_method')->nullable();
            $table->string('source_url');
            $table->string('source_document')->nullable();
            $table->date('source_date')->nullable();
            $table->string('confidence')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('supersedes_rule_id')->nullable();
            $table->string('status');
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index('rule_id');
            $table->index('status');
            $table->foreign('supersedes_rule_id')
                ->references('id')
                ->on('sars_tax_rules')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_proposals');
    }
};
