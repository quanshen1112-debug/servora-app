<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Live customer-service chat: every ticket becomes a thread of messages.
        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('sender_role', 10);                                   // user | admin
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['support_ticket_id', 'id']);
        });

        // When the visitor last had the chat window open (decides whether an email reply is needed).
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dateTime('user_seen_at')->nullable()->after('replied_at');
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn('user_seen_at');
        });
        Schema::dropIfExists('support_messages');
    }
};
