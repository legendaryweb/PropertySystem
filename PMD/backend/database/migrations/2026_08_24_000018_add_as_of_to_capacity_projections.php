<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acquisition_capacity_projections', function (Blueprint $table) {
            $table->date('as_of')->nullable()->after('ownership_entity_id');
            $table->unique(['ownership_entity_id', 'as_of']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('acquisition_capacity_projections', function (Blueprint $table) {
            $table->dropUnique(['ownership_entity_id', 'as_of']);
            $table->dropColumn('as_of');
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('property_id');
        });
    }
};
