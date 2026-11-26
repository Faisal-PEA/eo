<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $payments = Pembayaran::where('status', 'verified')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $totalMasuk = (float) (clone $payments)->sum('jumlah');

        $orders = Pesanan::with(['user', 'paket', 'pembayarans'])
            ->whereBetween('tanggal_event', [$from->toDateString(), $to->toDateString()]);

        $totalNilai = (float) (clone $orders)->sum('total_harga');
        $totalPesanan = (clone $orders)->count();

        $byMethod = (clone $payments)
            ->select('metode', DB::raw('sum(jumlah) as total'), DB::raw('count(*) as jumlah_transaksi'))
            ->groupBy('metode')
            ->orderByDesc('total')
            ->get();

        $byStatus = (clone $orders)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $topPaket = (clone $orders)
            ->select('paket_id', DB::raw('count(*) as jumlah'), DB::raw('sum(total_harga) as nilai'))
            ->with('paket')
            ->groupBy('paket_id')
            ->orderByDesc('nilai')
            ->take(5)
            ->get();

        $piutang = (float) (clone $orders)->whereNotIn('status', ['cancelled', 'done'])->sum('total_harga') - $totalMasuk;
        $piutang = max(0, $piutang);

        $rows = (clone $orders)->orderBy('tanggal_event')->paginate(20)->appends($request->all());

        return view('admin.laporan', compact(
            'from', 'to', 'totalMasuk', 'totalNilai', 'totalPesanan',
            'byMethod', 'byStatus', 'topPaket', 'piutang', 'rows'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $orders = Pesanan::with(['user', 'paket', 'pembayarans'])
            ->whereBetween('tanggal_event', [$from->toDateString(), $to->toDateString()])
            ->orderBy('tanggal_event');

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal Event', 'Customer', 'Paket', 'Status', 'Total', 'Terbayar', 'Sisa']);
            foreach ($orders->cursor() as $o) {
                fputcsv($out, [
                    $o->kode_pesanan,
                    $o->tanggal_event?->format('Y-m-d'),
                    $o->user?->name,
                    $o->paket?->nama_paket,
                    $o->status,
                    (float) $o->total_harga,
                    $o->paid_total,
                    $o->remaining,
                ]);
            }
            fclose($out);
        }, 'laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        [$from, $to] = $this->range($request);

        $orders = Pesanan::with(['user', 'paket'])
            ->whereBetween('tanggal_event', [$from->toDateString(), $to->toDateString()])
            ->orderBy('tanggal_event')
            ->get();

        $payments = Pembayaran::where('status', 'verified')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $totalMasuk = (float) (clone $payments)->sum('jumlah');
        $totalNilai = (float) $orders->sum('total_harga');
        $totalDibayar = (float) $orders->sum(fn ($o) => $o->paid_total);

        $pdf = Pdf::loadView('admin.laporan_pdf', [
            'orders' => $orders,
            'from' => $from,
            'to' => $to,
            'totalMasuk' => $totalMasuk,
            'totalNilai' => $totalNilai,
            'totalDibayar' => $totalDibayar,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->download('laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }

    public function exportPembayaranPdf(Request $request)
    {
        [$from, $to] = $this->range($request);

        $payments = Pembayaran::with(['pesanan.user', 'pesanan.paket'])
            ->where('status', 'verified')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('created_at')
            ->get();

        $pdf = Pdf::loadView('admin.pembayaran_pdf', [
            'payments' => $payments,
            'from' => $from,
            'to' => $to,
            'total' => (float) $payments->sum('jumlah'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->download('pembayaran-verifikasi-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }

    public function exportPembayaran(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $payments = Pembayaran::with(['pesanan.user', 'pesanan.paket'])
            ->where('status', 'verified')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('created_at');

        $filename = 'pembayaran-verifikasi-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Kode Pesanan', 'Customer', 'Paket', 'Jenis', 'Metode', 'Nominal', 'Bukti', 'Order ID']);
            foreach ($payments->cursor() as $p) {
                fputcsv($out, [
                    $p->created_at?->format('Y-m-d H:i'),
                    $p->pesanan?->kode_pesanan,
                    $p->pesanan?->user?->name,
                    $p->pesanan?->paket?->nama_paket,
                    $p->jenis,
                    $p->metode,
                    (float) $p->nominal,
                    $p->bukti_transfer,
                    $p->order_id,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->from) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : now()->endOfMonth();

        return [$from, $to];
    }
}
