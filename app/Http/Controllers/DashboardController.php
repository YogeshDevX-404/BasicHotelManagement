<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Payment;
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

        $todayRevenue = (float) Payment::whereDate('paid_at', $today)
            ->where('status', 'completed')
            ->sum('amount');

        $pendingPayments = (float) Booking::whereNotIn('status', ['cancelled'])
            ->where('balance_amount', '>', 0)
            ->sum('balance_amount');

        $yearMonthExpression = match (DB::connection()->getDriverName()) {
            'pgsql' => "TO_CHAR(paid_at, 'YYYY-MM')",
            'sqlite' => "strftime('%Y-%m', paid_at)",
            default => throw new \LogicException('Unsupported database driver for dashboard revenue aggregation.'),
        };

        $months = collect(range(5, 0))->map(fn ($i) => Carbon::now()->subMonths($i)->startOfMonth());
        $revenueMap = Payment::selectRaw($yearMonthExpression.' as ym, SUM(amount) as total')
            ->where('status', 'completed')
            ->where('paid_at', '>=', Carbon::now()->subMonths(5)->startOfMonth())
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $revenueLabels = $months->map(fn ($m) => $m->format('M Y'))->all();
        $revenueSeries = $months->map(fn ($m) => round((float) ($revenueMap[$m->format('Y-m')] ?? 0), 2))->all();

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

        $lowStockItems = InventoryItem::whereColumn('current_stock', '<=', 'minimum_stock_level')
            ->where('is_active', true)
            ->limit(5)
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
            'recentTransactions',
            'lowStockItems'
        ));
    }
}
