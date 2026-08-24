<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('tax_residency');
            $table->boolean('has_disability')->default(false)->after('date_of_birth');
            $table->unsignedTinyInteger('medical_scheme_member_months')->default(0)->after('has_disability');
            $table->unsignedTinyInteger('medical_scheme_dependants')->default(0)->after('medical_scheme_member_months');
        });
    }

    public function down(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->dropColumn([
                'date_of_birth',
                'has_disability',
                'medical_scheme_member_months',
                'medical_scheme_dependants',
            ]);
        });
    }
};
