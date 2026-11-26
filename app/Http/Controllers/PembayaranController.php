<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'pesanan_id' => 'required|exists:pesanans,id',
            'tipe_pembayaran' => 'required|in:dp,pelunasan',
            'metode' => 'required|string|max:50',
            'bukti_transfer' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'bukti_transfer.required' => 'Wajib memilih file foto struk/bukti transfer.',
            'bukti_transfer.image' => 'File yang diunggah harus berupa gambar (JPG, PNG, atau WEBP).',
            'bukti_transfer.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $pesanan = Pesanan::with('pembayarans')
            ->where('id', $request->pesanan_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (in_array($pesanan->status, ['cancelled', 'done'], true)) {
            return back()->with('error', 'Pesanan ini tidak dapat menerima pembayaran.');
        }

        $tipe = $request->tipe_pembayaran;

        if ($tipe === 'dp' && $pesanan->paid_total > 0) {
            return back()->with('error', 'DP sudah dibayar. Silakan unggah bukti pelunasan.');
        }

        $expected = PaymentService::expectedAmount($pesanan, $tipe);

        if ($expected <= 0) {
            return back()->with('error', 'Pesanan ini sudah lunas.');
        }

        $alreadyPending = $pesanan->pembayarans
            ->where('status', 'pending')
            ->where('jenis', $tipe)
            ->isNotEmpty();

        if ($alreadyPending) {
            return back()->with('error', 'Sudah ada bukti pembayaran '.strtoupper($tipe).' yang menunggu verifikasi.');
        }

        $dest = public_path('uploads/bukti');
        if (! File::isDirectory($dest)) {
            File::makeDirectory($dest, 0755, true, true);
        }

        $file = $request->file('bukti_transfer');
        $fileName = 'bukti_'.time().'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension());
        $file->move($dest, $fileName);

        $pembayaran = Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'jumlah' => $expected,
            'jenis' => $tipe,
            'metode' => $request->metode,
            'bukti_transfer' => $fileName,
            'status' => 'pending',
        ]);

        $pesanan->touch();
        Activity::record('payment.uploaded', 'Bukti '.strtoupper($tipe).' diunggah untuk '.$pesanan->kode_pesanan, $pesanan, [
            'payment_id' => $pembayaran->id,
            'amount' => $expected,
        ]);

        return redirect()->route('pesanan.show', $pesanan->id)
            ->with('success', 'Bukti transfer berhasil diunggah. Mohon tunggu verifikasi admin.');
    }
}
