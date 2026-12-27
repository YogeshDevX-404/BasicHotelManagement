<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BUG-33 — cancellation settlement (manual refund proposal + accountant approval).
 *
 * Financial convention introduced here:
 *  - Cancelling a confirmed booking never executes a refund automatically.
 *  - A settlement records the net paid amount, the manually proposed refund and the
 *    retained (forfeited) amount. status = pending -> approved | rejected.
 *  - Only an approved settlement (by a user holding the separate `payments.refund`
 *    permission, never the requester) creates Refund rows, linked back through
 *    refunds.booking_cancellation_settlement_id.
 *  - Retained (forfeited) amounts exist only on the settlement and are never written
 *    to `refunds`; historical `payments` rows are never modified/deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cancellation_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->decimal('net_paid_amount', 12, 2)->default(0.00);
            $table->decimal('proposed_refund_amount', 12, 2)->default(0.00);
            $table->decimal('retained_amount', 12, 2)->default(0.00);
            $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected
            $table->string('cancellation_reason', 500);
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('requested_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->decimal('refunded_amount', 12, 2)->default(0.00);
            $table->foreignId('previous_settlement_id')->nullable()->constrained('booking_cancellation_settlements')->restrictOnDelete();
            $table->jsonb('details')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->foreignId('booking_cancellation_settlement_id')
                ->nullable()
                ->after('booking_id')
                ->constrained('booking_cancellation_settlements')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('booking_cancellation_settlement_id');
        });

        Schema::dropIfExists('booking_cancellation_settlements');
    }
};
