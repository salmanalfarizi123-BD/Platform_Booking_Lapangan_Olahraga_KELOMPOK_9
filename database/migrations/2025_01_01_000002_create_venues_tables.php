<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city')->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone', 30)->nullable();
            $table->time('open_time')->default('08:00:00');
            $table->time('close_time')->default('23:00:00');
            $table->string('cover_image')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('rejection_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('facility_venue', function (Blueprint $table) {
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->primary(['facility_id', 'venue_id']);
        });

        Schema::create('venue_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sport', 20)->index();
            $table->string('surface')->nullable();
            $table->unsignedInteger('price_regular');
            $table->unsignedInteger('price_weekend')->nullable();
            $table->unsignedInteger('price_prime')->nullable();
            $table->time('prime_start')->nullable();
            $table->time('prime_end')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('blocked_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['court_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_slots');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('venue_photos');
        Schema::dropIfExists('facility_venue');
        Schema::dropIfExists('venues');
        Schema::dropIfExists('facilities');
    }
};
