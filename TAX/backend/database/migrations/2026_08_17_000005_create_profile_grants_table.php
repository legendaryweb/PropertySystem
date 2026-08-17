<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tax_profile_id')->constrained('tax_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // owner | admin | integrate | view (K §3.2).
            $table->string('grant_level');
            $table->timestamps();

            $table->unique(['tax_profile_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_grants');
    }
};
