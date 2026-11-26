<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananStatusHistory;
use App\Models\Setting;
use App\Models\User;
use App\Support\Activity;
use App\Support\Notifier;

class PaymentService
{
    public static function expectedAmount(Pesanan $pesanan, string $tipe): float
    {
        $tipe = strtolower($tipe);

        if (in_array($tipe, ['dp', 'uang muka'], true)) {
            return (float) $pesanan->dp_amount;
        }

        return (float) $pesanan->remaining;
    }

    public static function recordVerified(Pesanan $pesanan, array $data, ?User $verifier = null): Pembayaran
    {
        $transactionId = $data['transaction_id'] ?? null;
        $orderId = $data['order_id'] ?? null;

        $existing = ($transactionId || $orderId)
            ? Pembayaran::query()
                ->where('pesanan_id', $pesanan->id)
                ->when($transactionId, fn ($q) => $q->where('transaction_id', $transactionId))
                ->when(! $transactionId && $orderId, fn ($q) => $q->where('order_id', $orderId))
                ->first()
            : null;

        if ($existing) {
            return $existing;
        }

        $pembayaran = Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'jumlah' => (float) ($data['nominal'] ?? 0),
            'jenis' => $data['tipe'] ?? 'dp',
            'metode' => $data['metode'] ?? 'Transfer Bank',
            'bukti_transfer' => $data['bukti_transfer'] ?? 'midtrans_auto',
            'status' => 'verified',
            'order_id' => $orderId,
            'transaction_id' => $transactionId,
            'payment_type' => $data['payment_type'] ?? null,
            'fraud_status' => $data['fraud_status'] ?? null,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);

        self::recalculateStatus($pesanan->fresh(), 'Pembayaran '.strtoupper((string) $pembayaran->jenis).' terverifikasi.');

        Activity::record('payment.verified', 'Pembayaran '.rupiah($pembayaran->nominal).' diverifikasi untuk '.$pesanan->kode_pesanan, $pesanan, [
            'payment_id' => $pembayaran->id,
            'method' => $pembayaran->metode,
        ]);

        return $pembayaran;
    }

    public static function recalculateStatus(Pesanan $pesanan, ?string $note = null): void
    {
        $paid = (float) $pesanan->pembayarans()->where('status', 'verified')->sum('jumlah');
        $total = (float) $pesanan->total_harga;
        $old = $pesanan->status;
        $new = $old;

        if (in_array($old, ['cancelled', 'done'], true)) {
            return;
        }

        if ($paid >= $total) {
            $new = 'confirmed';
        } elseif ($paid > 0 && in_array($old, ['pending', 'dp_paid'], true)) {
            $new = 'dp_paid';
        }

        if ($new !== $old) {
            if (! Pesanan::canTransitionTo($old, $new)) {
                return;
            }

            $pesanan->update(['status' => $new]);

            PesananStatusHistory::create([
                'pesanan_id' => $pesanan->id,
                'from_status' => $old,
                'to_status' => $new,
                'note' => $note,
                'changed_by' => auth()->id(),
            ]);

            Notifier::statusChanged($pesanan, $old, $new, $note);
        }
    }

    public static function markRejected(Pembayaran $pembayaran, ?string $note = null): void
    {
        $pembayaran->update([
            'status' => 'rejected',
            'catatan_admin' => $note,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Activity::record('payment.rejected', 'Pembayaran ditolak untuk '.$pembayaran->pesanan?->kode_pesanan, $pembayaran->pesanan, [
            'payment_id' => $pembayaran->id,
            'note' => $note,
        ]);
    }

    public static function dpPercent(): float
    {
        return Setting::dpPercent();
    }
}
