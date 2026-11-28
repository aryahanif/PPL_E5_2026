<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Audit trail (m9-be-02). Append-only: written by App\Services\AuditRecorder.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->uuid('id')->primary();                 // eventId
            $table->dateTime('occurred_at');               // server time, UTC
            $table->string('actor_account_id', 64);        // F-1 account (no FK: accounts live in F-1)
            $table->string('actor_role', 10);              // Role: PM, TL, TW
            $table->string('action', 50);                  // CHANGE_REQUEST_DECIDED, MOM_FINALIZED
            $table->string('entity_type', 30);             // CHANGE_REQUEST, MOM (model HISTORY_TYPE)
            $table->uuid('entity_id');
            $table->string('project_id', 64);              // D-1
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('result', 20)->default('SUCCESS');
            $table->text('reason')->nullable();
            $table->string('request_id', 64)->nullable();  // X-Request-Id (AssignRequestId)
            $table->string('app_version', 50)->nullable(); // config('app.version')

            $table->index(['project_id', 'occurred_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
