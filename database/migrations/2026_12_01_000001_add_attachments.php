<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chat: one optional file or photo per message.
        // Skips anything already added by servora_v12_upgrade.sql.
        if (! Schema::hasColumn('messages', 'attachment_path')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('attachment_path')->nullable()->after('body');
            });
        }

        if (! Schema::hasColumn('messages', 'attachment_name')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('attachment_name', 150)->nullable()->after('attachment_path');
            });
        }

        // Refund request evidence (photos / PDF).
        if (! Schema::hasTable('refund_attachments')) {
            Schema::create('refund_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
                $table->string('path');
                $table->string('original_name', 150);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_attachments');
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_name']);
        });
    }
};
