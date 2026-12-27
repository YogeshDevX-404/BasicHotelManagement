<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        $totalRooms = Room::where('is_active', true)->count();
        $availableRooms = Room::where('is_active', true)->where('status', 'available')->count();
        $occupiedRooms = Room::where('is_active', true)->where('status', 'occupied')->count();
        $reservedRooms = Room::where('is_active', true)->where('status', 'reserved')->count();
        $cleaningRooms = Room::where('is_active', true)->where('status', 'cleaning')->count();
        $maintenanceRooms = Room::where('is_active', true)->where('status', 'maintenance')->count();

        $todayCheckIns = Booking::whereDate('check_in_date', $today)
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->count();

        $todayCheckOuts = Booking::whereDate('check_out_date', $today)
            ->whereIn('status', ['checked_in', 'checked_out'])
            ->count();

        $totalCustomers = Customer::count();

        // BUG-33: payments of cancelled bookings are excluded from active booking revenue (net basis).
        // BUG-11: revenue is net of executed refunds on the refund-date basis (Option B).
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $todayGrossPayments = (float) Payment::whereBetween('paid_at', [$todayStart, $todayEnd])
            ->whereIn('status', ['completed', 'refunded'])
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->sum('amount');

        $todayRefunds = (float) Refund::whereBetween('refunded_at', [$todayStart, $todayEnd])
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->sum('amount');

        $todayRevenue = round($todayGrossPayments - $todayRefunds, 2);

        $pendingPayments = (float) Booking::whereNotIn('status', ['cancelled'])
            ->where('balance_amount', '>', 0)
            ->sum('balance_amount');

        $yearMonthExpression = fn (string $column) => match (DB::connection()->getDriverName()) {
            'pgsql' => "TO_CHAR({$column}, 'YYYY-MM')",
            'sqlite' => "strftime('%Y-%m', {$column})",
            default => throw new \LogicException('Unsupported database driver for dashboard revenue aggregation.'),
        };

        $months = collect(range(5, 0))->map(fn ($i) => Carbon::now()->subMonths($i)->startOfMonth());
        $revenueWindowStart = Carbon::now()->subMonths(5)->startOfMonth();

        // BUG-11: gross payments include 'refunded' so full refunds are not removed from gross and deducted again.
        $grossRevenueMap = Payment::selectRaw($yearMonthExpression('paid_at').' as ym, SUM(amount) as total')
            ->whereIn('status', ['completed', 'refunded'])
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->where('paid_at', '>=', $revenueWindowStart)
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $refundRevenueMap = Refund::selectRaw($yearMonthExpression('refunded_at').' as ym, SUM(amount) as total')
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->where('refunded_at', '>=', $revenueWindowStart)
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $revenueLabels = $months->map(fn ($m) => $m->format('M Y'))->all();
        $revenueSeries = $months->map(function ($m) use ($grossRevenueMap, $refundRevenueMap) {
            $key = $m->format('Y-m');

            return round((float) ($grossRevenueMap[$key] ?? 0) - (float) ($refundRevenueMap[$key] ?? 0), 2);
        })->all();

        $occupancyData = [
            'Available' => $availableRooms,
            'Occupied' => $occupiedRooms,
            'Reserved' => $reservedRooms,
            'Cleaning' => $cleaningRooms,
            'Maintenance' => $maintenanceRooms,
        ];

        $recentBookings = Booking::with(['customer', 'bookingRooms.room'])
            ->latest()
            ->limit(6)
            ->get();

        $recentTransactions = Payment::with(['customer', 'booking', 'paymentMethod'])
            ->latest('paid_at')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'reservedRooms',
            'todayCheckIns',
            'todayCheckOuts',
            'totalCustomers',
            'todayRevenue',
            'pendingPayments',
            'revenueLabels',
            'revenueSeries',
            'occupancyData',
            'recentBookings',
            'recentTransactions'
        ));
    }
}
