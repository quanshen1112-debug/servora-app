<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Already created if servora_v13_upgrade.sql was run.
        if (Schema::hasTable('topup_requests')) {
            return;
        }

        // E-wallet top ups: the user transfers by QR code, uploads the payment proof, an admin confirms.
        Schema::create('topup_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method', 20)->default('ewallet');
            $table->string('proof_path');
            $table->string('proof_name', 150);
            $table->string('status', 20)->default('pending')->index();   // pending | approved | rejected
            $table->string('admin_note', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_requests');
    }
};
