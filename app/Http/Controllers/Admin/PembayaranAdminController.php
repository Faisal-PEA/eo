<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\PaymentService;
use App\Support\Activity;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Pembayaran::with(['pesanan.user', 'pesanan.paket', 'verifiedBy'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('metode', 'like', "%{$q}%")
                    ->orWhere('order_id', 'like', "%{$q}%")
                    ->orWhereHas('pesanan', fn ($p) => $p->where('kode_pesanan', 'like', "%{$q}%"))
                    ->orWhereHas('pesanan.user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $pembayarans = $query->paginate(15)->appends($request->all());

        $totals = [
            'pending' => Pembayaran::where('status', 'pending')->sum('jumlah'),
            'verified' => Pembayaran::where('status', 'verified')->sum('jumlah'),
            'rejected' => Pembayaran::where('status', 'rejected')->sum('jumlah'),
        ];

        return view('admin.pembayaran', compact('pembayarans', 'totals'));
    }

    public function verify(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $pembayaran = Pembayaran::with('pesanan')->findOrFail($id);

        if ($pembayaran->status !== 'pending') {
            return back()->with('error', 'Pembayaran ini sudah diproses sebelumnya.');
        }

        $pesanan = $pembayaran->pesanan;

        if ($request->status === 'rejected') {
            PaymentService::markRejected($pembayaran, $request->catatan_admin);

            return back()->with('success', 'Pembayaran ditolak.');
        }

        $expected = PaymentService::expectedAmount($pesanan, $pembayaran->jenis);

        if ($expected <= 0) {
            return back()->with('error', 'Pesanan ini sudah lunas; tidak ada sisa tagihan yang perlu diverifikasi.');
        }

        if ($pembayaran->nominal + 0.5 < $expected) {
            return back()->with('error', 'Nominal pembayaran ('.rupiah($pembayaran->nominal).') kurang dari tagihan ('.rupiah($expected).').');
        }

        DB::transaction(function () use ($pembayaran, $request) {
            $pembayaran->update([
                'status' => 'verified',
                'catatan_admin' => $request->catatan_admin,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
        });

        PaymentService::recalculateStatus($pesanan->fresh(), 'Pembayaran '.strtoupper($pembayaran->jenis).' diverifikasi admin.');

        Activity::record('payment.verified', 'Pembayaran '.rupiah($pembayaran->nominal).' diverifikasi', $pesanan, [
            'payment_id' => $pembayaran->id,
        ]);
        Notifier::paymentVerified($pesanan, $pembayaran->nominal, $pembayaran->metode);

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function storeManual(Request $request)
    {
        $data = $request->validate([
            'pesanan_id' => 'required|exists:pesanans,id',
            'jenis' => 'required|in:dp,pelunasan',
            'jumlah' => 'required|numeric|min:1',
            'metode' => 'required|string|max:50',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $pesanan = Pesanan::findOrFail($data['pesanan_id']);

        if ($data['jumlah'] > $pesanan->remaining + 0.5) {
            return back()->with('error', 'Nominal melebihi sisa tagihan ('.rupiah($pesanan->remaining).').');
        }

        $pembayaran = PaymentService::recordVerified($pesanan, [
            'nominal' => $data['jumlah'],
            'tipe' => $data['jenis'],
            'metode' => $data['metode'],
            'bukti_transfer' => 'manual_admin',
            'order_id' => 'MANUAL-'.$pesanan->kode_pesanan.'-'.time(),
        ], auth()->user());

        $pembayaran->update(['catatan_admin' => $data['catatan_admin']]);

        return back()->with('success', 'Pembayaran manual '.rupiah($data['jumlah']).' dicatat.');
    }

    public function void(Request $request, $id)
    {
        $request->validate(['catatan_admin' => 'required|string|max:1000']);

        $pembayaran = Pembayaran::with('pesanan')->findOrFail($id);

        if ($pembayaran->status !== 'verified') {
            return back()->with('error', 'Hanya pembayaran terverifikasi yang bisa dibatalkan.');
        }

        PaymentService::markRejected($pembayaran, 'VOID: '.$request->catatan_admin);

        return back()->with('success', 'Pembayaran dibatalkan. Status pesanan perlu disesuaikan manual jika sudah berubah.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = Pembayaran::with(['pesanan.user', 'pesanan.paket'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Kode Pesanan', 'Customer', 'Paket', 'Jenis', 'Metode', 'Nominal', 'Status', 'Order ID', 'Catatan']);
            foreach ($query->cursor() as $p) {
                fputcsv($out, [
                    $p->created_at?->format('Y-m-d H:i'),
                    $p->pesanan?->kode_pesanan,
                    $p->pesanan?->user?->name,
                    $p->pesanan?->paket?->nama_paket,
                    $p->jenis,
                    $p->metode,
                    (float) $p->jumlah,
                    $p->status,
                    $p->order_id,
                    $p->catatan_admin,
                ]);
            }
            fclose($out);
        }, 'pembayaran-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
