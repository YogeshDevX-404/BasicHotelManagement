<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 40)->unique();
            $table->string('tax_type', 20)->index(); // cgst, sgst, igst, other
            $table->decimal('rate', 5, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->decimal('base_price', 12, 2);
            $table->unsignedSmallInteger('max_adults')->default(2);
            $table->unsignedSmallInteger('max_children')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('icon', 60)->default('bi-check-circle');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_category_id')->constrained('room_categories')->restrictOnDelete();
            $table->string('room_number', 30)->unique();
            $table->string('floor', 30)->nullable();
            $table->string('room_type', 60)->default('Standard');
            $table->decimal('price_per_night', 12, 2);
            $table->string('status', 30)->default('available')->index(); // available, occupied, reserved, cleaning, maintenance
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('amenity_room', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('room_amenity_id')->constrained('room_amenities')->cascadeOnDelete();
            $table->primary(['room_id', 'room_amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenity_room');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_amenities');
        Schema::dropIfExists('room_categories');
        Schema::dropIfExists('taxes');
    }
};
