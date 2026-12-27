<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_early_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->date('original_check_out_date');
            $table->timestamp('departed_at');
            $table->unsignedInteger('booked_nights');
            $table->unsignedInteger('actual_nights');
            $table->unsignedInteger('unused_nights');
            $table->decimal('original_subtotal', 12, 2);
            $table->decimal('original_discount_amount', 12, 2);
            $table->decimal('original_tax_amount', 12, 2);
            $table->decimal('original_total_amount', 12, 2);
            $table->decimal('used_room_amount', 12, 2);
            $table->decimal('unused_room_amount', 12, 2);
            $table->decimal('allocated_discount_amount', 12, 2);
            $table->decimal('unused_discount_amount', 12, 2);
            $table->decimal('used_nights_amount', 12, 2);
            $table->decimal('unused_nights_amount', 12, 2);
            $table->decimal('departure_fee_rate', 5, 2)->default(20.00);
            $table->decimal('departure_fee_amount', 12, 2);
            $table->decimal('final_taxable_amount', 12, 2);
            $table->decimal('final_tax_amount', 12, 2);
            $table->decimal('final_total_amount', 12, 2);
            $table->decimal('paid_amount_before', 12, 2);
            $table->decimal('refund_due_amount', 12, 2);
            $table->decimal('refunded_amount', 12, 2);
            $table->decimal('balance_due_amount', 12, 2);
            $table->string('reason', 500);
            $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
            $table->jsonb('details')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'departed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_early_departures');
    }
};
