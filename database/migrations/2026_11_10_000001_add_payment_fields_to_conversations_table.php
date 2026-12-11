<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            // unpaid -> held (Servora holds the money) -> released (paid to provider) | refunded
            $table->string('payment_status', 20)->default('unpaid')->after('agreed_price')->index();
            $table->unsignedInteger('commission_amount')->nullable()->after('payment_status');
            $table->dateTime('paid_at')->nullable()->after('commission_amount');
            $table->dateTime('released_at')->nullable()->after('paid_at');
            $table->dateTime('refunded_at')->nullable()->after('released_at');
        });

        // Jobs that were already completed before payments existed count as paid and released.
        $rate = (float) config('servora.commission_rate', 10);
        DB::table('conversations')
            ->where('status', 'completed')
            ->whereNotNull('agreed_price')
            ->update([
                'payment_status'    => 'released',
                'commission_amount' => DB::raw('ROUND(agreed_price * ' . $rate . ' / 100)'),
                'paid_at'           => DB::raw('completed_at'),
                'released_at'       => DB::raw('completed_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status', 'commission_amount', 'paid_at', 'released_at', 'refunded_at']);
        });
    }
};
