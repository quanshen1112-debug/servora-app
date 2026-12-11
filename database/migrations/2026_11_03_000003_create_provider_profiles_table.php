<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->string('state', 40)->nullable()->index();
            $table->string('city', 80)->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->string('photo_path')->nullable();

            // Licence is optional. Files live on the private disk; admin verifies them.
            $table->string('license_path')->nullable();
            $table->string('license_number', 60)->nullable();
            $table->boolean('license_verified')->default(false);

            // Working time (used by the "specific work time" filter).
            $table->json('work_days')->nullable();
            $table->time('work_from')->default('09:00:00');
            $table->time('work_to')->default('18:00:00');

            $table->boolean('is_published')->default(true);

            // Running average of how fast the provider answers a customer message.
            $table->unsignedInteger('response_avg_minutes')->nullable();
            $table->unsignedInteger('response_samples')->default(0);

            $table->timestamps();
        });

        Schema::create('provider_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price');                 // starting price in RM
            $table->string('level', 20)->default('expert');   // expert | experienced | learning
            $table->timestamps();

            $table->unique(['provider_profile_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_skills');
        Schema::dropIfExists('provider_profiles');
    }
};
