<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A customer who wants their held money back must give a reason; an admin approves or rejects it.
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('refund_status', 20)->nullable()->after('refunded_at')->index();   // requested | approved | rejected
            $table->string('refund_reason', 500)->nullable()->after('refund_status');
            $table->dateTime('refund_requested_at')->nullable()->after('refund_reason');
            $table->foreignId('refund_reviewed_by')->nullable()->after('refund_requested_at')->constrained('users')->nullOnDelete();
            $table->dateTime('refund_reviewed_at')->nullable()->after('refund_reviewed_by');
            $table->string('refund_admin_note', 500)->nullable()->after('refund_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_reviewed_by');
            $table->dropIndex(['refund_status']);
            $table->dropColumn(['refund_status', 'refund_reason', 'refund_requested_at', 'refund_reviewed_at', 'refund_admin_note']);
        });
    }
};
