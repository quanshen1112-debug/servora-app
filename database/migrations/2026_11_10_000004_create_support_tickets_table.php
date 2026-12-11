<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customer service messages. Anyone can send one without logging in (suspended users cannot log in).
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                       // reference code the sender uses to read the reply
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('email', 150)->index();
            $table->string('subject', 80);
            $table->text('message');
            $table->string('status', 20)->default('open')->index();     // open | answered | closed
            $table->text('reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('replied_at')->nullable();
            $table->timestamps();
        });

        // Why an account was suspended (shown to admins, so they can explain it to the user).
        Schema::table('users', function (Blueprint $table) {
            $table->string('suspension_reason', 255)->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('suspension_reason');
        });
        Schema::dropIfExists('support_tickets');
    }
};
