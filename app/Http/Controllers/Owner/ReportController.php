<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$dateFrom, $dateTo, $start, $end] = $this->resolvePeriod($request);

        $transactions = $this->periodQuery($start, $end)
            ->with(['user:id,name,username', 'service:id,name,type'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $dailySummary = $this->summaryFor(now()->startOfDay(), now()->endOfDay());
        $weeklySummary = $this->summaryFor(now()->startOfWeek(), now()->endOfDay());
        $monthlySummary = $this->summaryFor(now()->startOfMonth(), now()->endOfDay());
        $periodSummary = $this->summaryFor($start, $end);

        return view('owner.reports.index', compact(
            'transactions',
            'dateFrom',
            'dateTo',
            'dailySummary',
            'weeklySummary',
            'monthlySummary',
            'periodSummary'
        ));
    }

    /** Export CSV UTF-8 yang dapat dibuka langsung melalui Microsoft Excel. */
    public function excel(Request $request): StreamedResponse
    {
        [$dateFrom, $dateTo, $start, $end] = $this->resolvePeriod($request);
        $transactions = $this->periodQuery($start, $end)
            ->with(['user:id,name,username', 'service:id,name,type'])
            ->orderBy('created_at')
            ->get();

        $filename = 'laporan-transaksi-' . $dateFrom . '-sampai-' . $dateTo . '.csv';

        return response()->streamDownload(function () use ($transactions) {
            $output = fopen('php://output', 'w');
            // BOM agar karakter Indonesia terbaca dengan benar oleh Excel.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Kode Transaksi', 'Pelanggan', 'Username', 'Layanan', 'Jenis Layanan',
                'Tanggal Transaksi', 'Status Transaksi', 'Status Pembayaran',
                'Metode Pembayaran', 'Total (Rp)',
            ], ';');

            foreach ($transactions as $transaction) {
                fputcsv($output, [
                    $transaction->transaction_code,
                    $transaction->user?->name ?? '-',
                    $transaction->user?->username ?? '-',
                    $transaction->service?->name ?? '-',
                    $transaction->service?->type === 'coin' ? 'Koin' : 'Reguler',
                    optional($transaction->created_at)->format('d-m-Y H:i'),
                    $transaction->status,
                    $transaction->payment_status,
                    $transaction->payment_method ?? '-',
                    (float) $transaction->total_amount,
                ], ';');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** Halaman cetak yang dapat disimpan sebagai PDF melalui dialog Print browser. */
    public function pdf(Request $request)
    {
        [$dateFrom, $dateTo, $start, $end] = $this->resolvePeriod($request);
        $transactions = $this->periodQuery($start, $end)
            ->with(['user:id,name,username', 'service:id,name,type'])
            ->orderBy('created_at')
            ->get();

        $summary = $this->summaryFor($start, $end);

        return view('owner.reports.print', compact(
            'transactions',
            'dateFrom',
            'dateTo',
            'summary'
        ));
    }

    private function resolvePeriod(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $dateFrom = $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();

        $start = Carbon::parse($dateFrom)->startOfDay();
        $end = Carbon::parse($dateTo)->endOfDay();

        return [$dateFrom, $dateTo, $start, $end];
    }

    private function periodQuery(Carbon $start, Carbon $end)
    {
        return Transaction::query()
            ->whereBetween('created_at', [$start, $end]);
    }

    private function summaryFor(Carbon $start, Carbon $end): array
    {
        $query = $this->periodQuery($start, $end);

        return [
            'total' => (clone $query)->count(),
            'completed' => (clone $query)
                ->where(function ($q) {
                    $q->whereNotNull('completed_at')
                        ->orWhereIn('status', ['completed', 'complete', 'selesai']);
                })->count(),
            'paid' => (clone $query)->where('payment_status', 'paid')->count(),
            'revenue' => (clone $query)->where('payment_status', 'paid')->sum('total_amount'),
        ];
    }
}
