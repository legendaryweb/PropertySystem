<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->string('tax_residency')->nullable()->after('tax_reference_number');
        });
    }

    public function down(): void
    {
        Schema::table('tax_entities', function (Blueprint $table) {
            $table->dropColumn('tax_residency');
        });
    }
};
