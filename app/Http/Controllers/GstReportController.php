<?php

namespace App\Http\Controllers;

use App\Exports\GenericArrayExport;
use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class GstReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $gstType, $bookings, $totals] = $this->queryGstData($request);

        return view('reports.gst', compact('from', 'to', 'gstType', 'bookings', 'totals'));
    }

    public function exportPdf(Request $request)
    {
        [$from, $to, $gstType, $bookings, $totals] = $this->queryGstData($request);
        $pdf = Pdf::loadView('reports.gst_pdf', compact('from', 'to', 'gstType', 'bookings', 'totals'));

        return $pdf->download("GST-Summary-{$from}-to-{$to}.pdf");
    }

    public function exportExcel(Request $request)
    {
        [$from, $to, $gstType, $bookings] = $this->queryGstData($request);

        $headers = ['Invoice Date', 'Booking #', 'Invoice #', 'Customer', 'GST Mode', 'Taxable Amount', 'CGST', 'SGST', 'IGST', 'Total Tax', 'Grand Total'];
        $rows = $bookings->map(function ($b) {
            $cgst = $b->taxes->where('tax_type', 'cgst')->sum('tax_amount');
            $sgst = $b->taxes->where('tax_type', 'sgst')->sum('tax_amount');
            $igst = $b->taxes->where('tax_type', 'igst')->sum('tax_amount');

            return [
                $b->invoice?->issued_at?->format('Y-m-d') ?? '-',
                $b->booking_number,
                $b->invoice?->invoice_number ?? '-',
                $b->customer?->full_name ?? '-',
                strtoupper(str_replace('_', '-', $b->gst_type)),
                number_format((float) $b->taxable_amount, 2, '.', ''),
                number_format((float) $cgst, 2, '.', ''),
                number_format((float) $sgst, 2, '.', ''),
                number_format((float) $igst, 2, '.', ''),
                number_format((float) $b->tax_amount, 2, '.', ''),
                number_format((float) $b->total_amount, 2, '.', ''),
            ];
        })->all();

        return Excel::download(
            new GenericArrayExport($headers, $rows, 'GST Summary Report'),
            "GST-Report-{$from}-to-{$to}.xlsx"
        );
    }

    protected function queryGstData(Request $request): array
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'gst_type' => ['nullable', 'in:intra_state,inter_state'],
        ]);

        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->string('from_date'))->startOfDay()
            : Carbon::now()->startOfMonth();
        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->string('to_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        if ($fromDate->greaterThan($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $from = $fromDate->toDateString();
        $to = $toDate->toDateString();
        $gstType = $request->filled('gst_type') ? $request->string('gst_type')->toString() : null;

        $bookings = Booking::with(['customer', 'taxes', 'invoice'])
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->whereHas('invoice', function ($query) use ($from, $to) {
                $query->whereIn('status', ['unpaid', 'partial', 'paid'])
                    ->whereDate('issued_at', '>=', $from)
                    ->whereDate('issued_at', '<=', $to);
            })
            ->when($gstType, fn ($q) => $q->where('gst_type', $gstType))
            ->orderBy(
                Invoice::select('issued_at')
                    ->whereColumn('invoices.booking_id', 'bookings.id')
                    ->limit(1)
            )
            ->orderBy('bookings.id')
            ->get();

        $totals = [
            'taxable' => (float) $bookings->sum('taxable_amount'),
            'cgst' => (float) $bookings->sum(fn ($b) => $b->taxes->where('tax_type', 'cgst')->sum('tax_amount')),
            'sgst' => (float) $bookings->sum(fn ($b) => $b->taxes->where('tax_type', 'sgst')->sum('tax_amount')),
            'igst' => (float) $bookings->sum(fn ($b) => $b->taxes->where('tax_type', 'igst')->sum('tax_amount')),
            'total_tax' => (float) $bookings->sum('tax_amount'),
            'grand_total' => (float) $bookings->sum('total_amount'),
        ];

        return [$from, $to, $gstType, $bookings, $totals];
    }
}
