<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wallet balance (whole RM) and saved bank details live on the user.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('wallet_balance')->default(0)->after('is_active');
            $table->string('bank_name', 60)->nullable()->after('wallet_balance');
            $table->string('bank_account_name', 100)->nullable()->after('bank_name');
            $table->text('bank_account_number')->nullable()->after('bank_account_name'); // encrypted by the model
        });

        // A withdrawal request keeps a snapshot of the bank details used at that moment.
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('bank_name', 60);
            $table->string('account_holder', 100);
            $table->text('account_number');                      // encrypted by the model
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | cancelled
            $table->string('admin_note', 255)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });

        // Ledger: one row per money movement. amount is + for money in, - for money out.
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->integer('amount');
            $table->unsignedInteger('balance_after');
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('withdrawal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 255);
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });

        // Jobs that were already released before wallets existed: pay the provider's wallet now.
        $released = DB::table('conversations')
            ->where('payment_status', 'released')
            ->whereNotNull('agreed_price')
            ->get(['id', 'provider_id', 'agreed_price', 'commission_amount', 'completed_at']);

        foreach ($released as $job) {
            $payout = max(0, (int) $job->agreed_price - (int) $job->commission_amount);
            if ($payout < 1) {
                continue;
            }

            $balance = (int) DB::table('users')->where('id', $job->provider_id)->value('wallet_balance') + $payout;
            DB::table('users')->where('id', $job->provider_id)->update(['wallet_balance' => $balance]);

            DB::table('wallet_transactions')->insert([
                'user_id'         => $job->provider_id,
                'type'            => 'earning',
                'amount'          => $payout,
                'balance_after'   => $balance,
                'conversation_id' => $job->id,
                'description'     => 'Earning from a completed job (added when wallets were introduced)',
                'created_at'      => $job->completed_at ?? now(),
                'updated_at'      => $job->completed_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('withdrawals');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['wallet_balance', 'bank_name', 'bank_account_name', 'bank_account_number']);
        });
    }
};
