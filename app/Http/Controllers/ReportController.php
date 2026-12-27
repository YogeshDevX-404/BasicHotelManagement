<?php

namespace App\Http\Controllers;

use App\Exports\GenericArrayExport;
use App\Exports\OccupancyReportExport;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\Room;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public const VALID_TYPES = [
        'daily_revenue',
        'monthly_revenue',
        'sales',
        'occupancy',
        'bookings',
        'customers',
        'payments',
        'pending_payments',
    ];

    public function index(Request $request): View
    {
        [$type, $from, $to, $filters] = $this->parseFilters($request);
        $report = $this->buildReportData($type, $from, $to, $filters);

        $paymentMethods = PaymentMethod::orderBy('name')->get();

        return view('reports.index', [
            'type' => $type,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'filters' => $filters,
            'report' => $report,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function exportPdf(Request $request)
    {
        [$type, $from, $to, $filters] = $this->parseFilters($request);
        $report = $this->buildReportData($type, $from, $to, $filters);

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $report,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);

        return $pdf->download("Report-{$type}-{$from->format('Ymd')}-{$to->format('Ymd')}.pdf");
    }

    public function exportExcel(Request $request)
    {
        [$type, $from, $to, $filters] = $this->parseFilters($request);
        $report = $this->buildReportData($type, $from, $to, $filters);

        $export = $type === 'occupancy'
            ? new OccupancyReportExport($report)
            : new GenericArrayExport($report['headers'], $report['rows'], $report['title']);

        return Excel::download(
            $export,
            "Report-{$type}-{$from->format('Ymd')}-{$to->format('Ymd')}.xlsx"
        );
    }

    protected function parseFilters(Request $request): array
    {
        $request->validate([
            'type' => ['nullable', 'string'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:30'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
        ]);

        $type = $request->string('type', 'daily_revenue')->toString();
        if (! in_array($type, self::VALID_TYPES, true)) {
            $type = 'daily_revenue';
        }

        $from = $request->filled('from_date')
            ? Carbon::parse($request->string('from_date'))->startOfDay()
            : Carbon::now()->startOfMonth();

        $to = $request->filled('to_date')
            ? Carbon::parse($request->string('to_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $filters = [
            'status' => $request->filled('status') ? $request->string('status')->toString() : null,
            'payment_method_id' => $request->filled('payment_method_id') ? $request->integer('payment_method_id') : null,
            'explicit_dates' => $request->filled('from_date') || $request->filled('to_date'),
        ];

        return [$type, $from, $to, $filters];
    }

    protected function buildReportData(string $type, Carbon $from, Carbon $to, array $filters): array
    {
        return match ($type) {
            'daily_revenue' => $this->groupedRevenueReport($from, $to, 'Y-m-d', 'Daily Revenue Report', 'Date'),
            'monthly_revenue' => $this->groupedRevenueReport($from, $to, 'Y-m', 'Monthly Revenue Report', 'Month'),
            'sales' => $this->salesReport($from, $to),
            'bookings' => $this->bookingsReport($from, $to, $filters['status']),
            'occupancy' => $this->occupancyReport($from, $to),
            'customers' => $this->customerReport($from, $to),
            'payments' => $this->paymentReport($from, $to, $filters['payment_method_id'], $filters['status']),
            'pending_payments' => $this->pendingPaymentReport($from, $to, $filters['explicit_dates']),
            default => $this->groupedRevenueReport($from, $to, 'Y-m-d', 'Daily Revenue Report', 'Date'),
        };
    }

    protected function groupedRevenueReport(Carbon $from, Carbon $to, string $bucketFormat, string $title, string $periodLabel): array
    {
        // BUG-33: payments of cancelled bookings are excluded from revenue (net basis), and
        // refunds linked to those excluded payments are excluded too so they are not deducted twice.
        $payments = Payment::whereIn('status', ['completed', 'refunded'])
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->whereBetween('paid_at', [$from, $to])
            ->orderBy('paid_at')
            ->get();

        $refunds = Refund::whereBetween('refunded_at', [$from, $to])
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->get();

        $buckets = [];
        foreach ($payments as $payment) {
            $key = $payment->paid_at->format($bucketFormat);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['count' => 0, 'gross' => 0.0, 'refunds' => 0.0];
            }
            $buckets[$key]['count']++;
            $buckets[$key]['gross'] += (float) $payment->amount;
        }

        foreach ($refunds as $refund) {
            $key = $refund->refunded_at->format($bucketFormat);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['count' => 0, 'gross' => 0.0, 'refunds' => 0.0];
            }
            $buckets[$key]['refunds'] += (float) $refund->amount;
        }

        ksort($buckets);

        $rows = [];
        $totalTx = 0;
        $totalGross = 0.0;
        $totalRefunds = 0.0;

        foreach ($buckets as $period => $data) {
            $net = round($data['gross'] - $data['refunds'], 2);
            $rows[] = [
                $period,
                $data['count'],
                number_format($data['gross'], 2, '.', ''),
                number_format($data['refunds'], 2, '.', ''),
                number_format($net, 2, '.', ''),
            ];
            $totalTx += $data['count'];
            $totalGross += $data['gross'];
            $totalRefunds += $data['refunds'];
        }

        return [
            'title' => $title,
            'headers' => [$periodLabel, 'Transactions', 'Gross Collected', 'Refunds', 'Net Revenue'],
            'rows' => $rows,
            'summary' => [
                'Transactions' => $totalTx,
                'Gross Collected' => number_format($totalGross, 2),
                'Refunds' => number_format($totalRefunds, 2),
                'Net Revenue' => number_format(round($totalGross - $totalRefunds, 2), 2),
            ],
        ];
    }

    protected function salesReport(Carbon $from, Carbon $to): array
    {
        $bookings = Booking::with('customer')
            ->whereNotIn('status', ['cancelled'])
            ->whereDate('check_in_date', '>=', $from->toDateString())
            ->whereDate('check_in_date', '<=', $to->toDateString())
            ->orderBy('check_in_date')
            ->get();

        $rows = $bookings->map(fn ($b) => [
            $b->booking_number,
            $b->customer?->full_name ?? '-',
            $b->check_in_date->format('Y-m-d'),
            number_format((float) $b->subtotal, 2, '.', ''),
            number_format((float) $b->discount_amount, 2, '.', ''),
            number_format((float) $b->tax_amount, 2, '.', ''),
            number_format((float) $b->total_amount, 2, '.', ''),
            number_format((float) $b->paid_amount, 2, '.', ''),
            number_format((float) $b->balance_amount, 2, '.', ''),
        ])->all();

        return [
            'title' => 'Sales & Billing Revenue Report',
            'headers' => ['Booking #', 'Customer', 'Check-in', 'Subtotal', 'Discount', 'GST', 'Total', 'Paid', 'Balance'],
            'rows' => $rows,
            'summary' => [
                'Bookings' => $bookings->count(),
                'Total GST' => number_format((float) $bookings->sum('tax_amount'), 2),
                'Net Sales' => number_format((float) $bookings->sum('total_amount'), 2),
                'Collected' => number_format((float) $bookings->sum('paid_amount'), 2),
            ],
        ];
    }

    protected function bookingsReport(Carbon $from, Carbon $to, ?string $status = null): array
    {
        $bookings = Booking::with(['customer', 'bookingRooms.room'])
            ->whereDate('check_in_date', '>=', $from->toDateString())
            ->whereDate('check_in_date', '<=', $to->toDateString())
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('check_in_date')
            ->get();

        $rows = $bookings->map(fn ($b) => [
            $b->booking_number,
            $b->customer?->full_name ?? '-',
            $b->bookingRooms->pluck('room.room_number')->join(', '),
            $b->check_in_date->format('Y-m-d'),
            $b->check_out_date->format('Y-m-d'),
            $b->nights,
            ucfirst(str_replace('_', ' ', $b->status)),
            number_format((float) $b->total_amount, 2, '.', ''),
            number_format((float) $b->paid_amount, 2, '.', ''),
            number_format((float) $b->balance_amount, 2, '.', ''),
        ])->all();

        return [
            'title' => 'Booking & Reservation Report',
            'headers' => ['Booking #', 'Customer', 'Rooms', 'Check-in', 'Check-out', 'Nights', 'Status', 'Total', 'Paid', 'Balance'],
            'rows' => $rows,
            'summary' => [
                'Total Bookings' => $bookings->count(),
                'Total Value' => number_format((float) $bookings->sum('total_amount'), 2),
                'Collected' => number_format((float) $bookings->sum('paid_amount'), 2),
                'Pending Balance' => number_format((float) $bookings->sum('balance_amount'), 2),
            ],
        ];
    }

    protected function occupancyReport(Carbon $from, Carbon $to): array
    {
        $periodStart = $from->copy()->startOfDay();
        $periodEndExclusive = $to->copy()->startOfDay()->addDay();
        $periodDays = max(1, (int) $periodStart->diffInDays($periodEndExclusive));

        $rooms = Room::where('is_active', true)->with([
            'category',
            'bookingRooms' => fn ($q) => $q->whereHas('booking', function ($bq) use ($periodStart, $periodEndExclusive) {
                $bq->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
                    ->whereDate('check_in_date', '<', $periodEndExclusive->toDateString())
                    ->whereDate('check_out_date', '>', $periodStart->toDateString());
            })->with('booking.earlyDeparture'),
        ])->orderBy('room_number')->get();

        $totalBookedNights = 0;
        $totalRoomRevenue = 0.0;

        $rows = $rooms->map(function ($room) use ($periodStart, $periodEndExclusive, $periodDays, &$totalBookedNights, &$totalRoomRevenue) {
            $bookedNights = 0;
            $revenue = 0.0;

            foreach ($room->bookingRooms as $br) {
                if ($room->status === 'maintenance') {
                    continue;
                }

                $booking = $br->booking;
                $earlyDeparture = $booking->earlyDeparture;

                if ($earlyDeparture) {
                    $bStart = ($booking->actual_check_in_at ?? $booking->check_in_date)->copy()->startOfDay();
                    $departureDate = $earlyDeparture->departed_at->copy()->startOfDay();
                    $calendarNights = $bStart->lt($departureDate)
                        ? (int) round($bStart->diffInDays($departureDate))
                        : 0;
                    $actualNights = min((int) $booking->nights, max(1, $calendarNights));
                    $bEnd = $bStart->copy()->addDays($actualNights);
                } else {
                    $bStart = $booking->check_in_date->copy()->startOfDay();
                    $bEnd = $booking->check_out_date->copy()->startOfDay();
                }

                $overlapStart = $bStart->greaterThan($periodStart) ? $bStart : $periodStart;
                $overlapEnd = $bEnd->lessThan($periodEndExclusive) ? $bEnd : $periodEndExclusive;

                if ($overlapEnd->greaterThan($overlapStart)) {
                    $nights = (int) $overlapStart->diffInDays($overlapEnd);
                    $bookedNights += $nights;

                    if ($earlyDeparture) {
                        $revenue += min(
                            round((float) $br->line_total, 2),
                            round((float) $br->price_per_night * $nights, 2)
                        );
                    } else {
                        $revenue += $nights * (float) $br->price_per_night;
                    }
                }
            }

            $bookedNights = min($bookedNights, $periodDays);
            $occupancyPct = round(($bookedNights / $periodDays) * 100, 1);

            $totalBookedNights += $bookedNights;
            $totalRoomRevenue += $revenue;

            return [
                $room->room_number,
                $room->category?->name ?? '-',
                $room->room_type,
                number_format((float) $room->price_per_night, 2, '.', ''),
                $bookedNights.' / '.$periodDays,
                $occupancyPct.'%',
                number_format($revenue, 2, '.', ''),
                ucfirst($room->status),
            ];
        })->all();

        $sellableRoomCount = $rooms->filter(fn ($room) => $room->status !== 'maintenance')->count();
        $maintenanceRoomCount = $rooms->filter(fn ($room) => $room->status === 'maintenance')->count();
        $totalCapacityNights = max(1, $sellableRoomCount * $periodDays);
        $overallRate = $sellableRoomCount > 0 ? round(($totalBookedNights / $totalCapacityNights) * 100, 1) : 0;

        return [
            'title' => 'Room Occupancy Report',
            'headers' => ['Room #', 'Category', 'Type', 'Rate/Night', 'Booked Nights', 'Occupancy %', 'Room Revenue', 'Current Status'],
            'rows' => $rows,
            'summary' => [
                'Period Days' => $periodDays,
                'Total Rooms' => $sellableRoomCount,
                'Maintenance Rooms' => $maintenanceRoomCount,
                'Booked Room-Nights' => $totalBookedNights,
                'Overall Occupancy %' => $overallRate.'%',
                'Room Revenue' => number_format($totalRoomRevenue, 2),
            ],
        ];
    }

    protected function customerReport(Carbon $from, Carbon $to): array
    {
        $customers = Customer::with([
            'city',
            'bookings' => fn ($q) => $q->whereNotIn('status', ['cancelled'])
                ->whereDate('check_in_date', '>=', $from->toDateString())
                ->whereDate('check_in_date', '<=', $to->toDateString()),
        ])->orderBy('full_name')->get();

        $rows = [];
        $totalBookings = 0;
        $totalSpend = 0.0;
        $totalPending = 0.0;

        foreach ($customers as $c) {
            $bookingCount = $c->bookings->count();
            if ($bookingCount === 0 && ! $c->created_at->between($from, $to)) {
                continue;
            }
            $spend = (float) $c->bookings->sum('total_amount');
            $paid = (float) $c->bookings->sum('paid_amount');
            $balance = (float) $c->bookings->sum('balance_amount');

            $rows[] = [
                $c->full_name,
                $c->phone,
                $c->email ?? '-',
                $c->city?->name ?? '-',
                $bookingCount,
                number_format($spend, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($balance, 2, '.', ''),
            ];

            $totalBookings += $bookingCount;
            $totalSpend += $spend;
            $totalPending += $balance;
        }

        return [
            'title' => 'Customer Activity & Spend Report',
            'headers' => ['Customer Name', 'Phone', 'Email', 'City', 'Bookings', 'Total Spend', 'Paid', 'Pending Balance'],
            'rows' => $rows,
            'summary' => [
                'Customers' => count($rows),
                'Period Bookings' => $totalBookings,
                'Total Spend' => number_format($totalSpend, 2),
                'Pending Balance' => number_format($totalPending, 2),
            ],
        ];
    }

    protected function paymentReport(Carbon $from, Carbon $to, ?int $paymentMethodId = null, ?string $status = null): array
    {
        $payments = Payment::with(['booking', 'customer', 'paymentMethod', 'refunds'])
            ->whereBetween('paid_at', [$from, $to])
            ->when($paymentMethodId, fn ($q) => $q->where('payment_method_id', $paymentMethodId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('paid_at')
            ->get();

        $gross = 0.0;
        $refundedTotal = 0.0;

        $rows = $payments->map(function ($p) use (&$gross, &$refundedTotal) {
            $refunded = (float) $p->refunds->sum('amount');
            $gross += (float) $p->amount;
            $refundedTotal += $refunded;

            return [
                $p->paid_at->format('Y-m-d H:i'),
                $p->receipt_number,
                $p->booking?->booking_number ?? '-',
                $p->customer?->full_name ?? '-',
                $p->paymentMethod?->name ?? '-',
                ucfirst($p->payment_type),
                number_format((float) $p->amount, 2, '.', ''),
                number_format($refunded, 2, '.', ''),
                ucfirst($p->status),
            ];
        })->all();

        return [
            'title' => 'Payment Transaction Report',
            'headers' => ['Paid At', 'Receipt #', 'Booking #', 'Customer', 'Method', 'Type', 'Amount', 'Refunded', 'Status'],
            'rows' => $rows,
            'summary' => [
                'Transactions' => $payments->count(),
                'Gross Collected' => number_format($gross, 2),
                'Refunded' => number_format($refundedTotal, 2),
                'Net Collected' => number_format(round($gross - $refundedTotal, 2), 2),
            ],
        ];
    }

    protected function pendingPaymentReport(Carbon $from, Carbon $to, bool $explicitDates = false): array
    {
        $bookings = Booking::with(['customer', 'invoice'])
            ->whereNotIn('status', ['cancelled'])
            ->where('balance_amount', '>', 0)
            ->when($explicitDates, fn ($q) => $q->whereDate('check_in_date', '>=', $from->toDateString())
                ->whereDate('check_in_date', '<=', $to->toDateString()))
            ->orderByDesc('balance_amount')
            ->get();

        $rows = $bookings->map(fn ($b) => [
            $b->booking_number,
            $b->invoice?->invoice_number ?? '-',
            $b->customer?->full_name ?? '-',
            $b->customer?->phone ?? '-',
            $b->check_in_date->format('Y-m-d'),
            number_format((float) $b->total_amount, 2, '.', ''),
            number_format((float) $b->paid_amount, 2, '.', ''),
            number_format((float) $b->balance_amount, 2, '.', ''),
        ])->all();

        return [
            'title' => 'Pending Payments Report',
            'headers' => ['Booking #', 'Invoice #', 'Customer', 'Phone', 'Check-in', 'Total', 'Paid', 'Pending Balance'],
            'rows' => $rows,
            'summary' => [
                'Open Bookings' => $bookings->count(),
                'Total Pending Balance' => number_format((float) $bookings->sum('balance_amount'), 2),
            ],
        ];
    }
}
