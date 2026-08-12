<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_response_cache', function (Blueprint $table) {
            $table->id();
            $table->string('input_hash', 64)->unique();
            $table->string('provider');
            $table->string('task');
            $table->jsonb('request_json');
            $table->jsonb('response_json');
            $table->decimal('confidence', 5, 4)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_response_cache');
    }
};
