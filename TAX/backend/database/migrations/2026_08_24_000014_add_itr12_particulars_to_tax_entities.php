<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->string('identity_number')->nullable()->after('tax_reference_number');
            $table->string('marital_status')->nullable()->after('medical_scheme_dependants');
            $table->string('marriage_type')->nullable()->after('marital_status');
        });
    }

    public function down(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->dropColumn(['identity_number', 'marital_status', 'marriage_type']);
        });
    }
};
