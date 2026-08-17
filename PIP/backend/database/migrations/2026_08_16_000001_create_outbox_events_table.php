<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3.4 — append-only outbox for change notification (deliverable D §10.1).
 *
 * Every material domain change writes exactly one row here, in the same
 * transaction as the change it describes, so an event cannot be lost or
 * invented. Consumers poll `GET /api/v1/changes?since=` and treat each event as
 * "something changed, go re-read" — the checksum is the only payload.
 *
 * The row is append-only: no `updated_at`, no delete path, and the cursor is the
 * opaque `id` (a timestamp would collide and clocks move).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->text('entity');
            $table->bigInteger('entity_id');
            $table->uuid('entity_uid')->nullable();
            $table->text('change'); // created | updated | deleted
            $table->text('checksum')->nullable(); // null on delete
            $table->timestampTz('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};
