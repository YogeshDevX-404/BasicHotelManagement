<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_room_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('from_room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('to_room_id')->constrained('rooms')->restrictOnDelete();
            $table->decimal('from_price_per_night', 12, 2);
            $table->decimal('to_price_per_night', 12, 2);
            $table->boolean('rate_preserved')->default(true);
            $table->string('reason', 500);
            $table->foreignId('transferred_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('transferred_at');
            $table->timestamps();

            $table->index(['booking_id', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_room_transfers');
    }
};
