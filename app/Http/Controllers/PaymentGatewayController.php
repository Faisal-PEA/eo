<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentGatewayController extends Controller
{
    public function getSnapToken(Request $request, $pesanan_id)
    {
        $pesanan = Pesanan::with(['user', 'paket'])
            ->where('id', $pesanan_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $tipe = $request->input('tipe', 'dp') === 'pelunasan' ? 'pelunasan' : 'dp';

        $result = MidtransService::createSnapToken($pesanan, $tipe);

        if (! ($result['ok'] ?? false)) {
            return response()->json(['status' => 'error', 'message' => $result['message'] ?? 'Gagal membuat transaksi.'], 422);
        }

        Activity::record('payment.snap', 'Snap token dibuat untuk '.$pesanan->kode_pesanan.' ('.$tipe.')', $pesanan);

        return response()->json([
            'status' => 'success',
            'snap_token' => $result['snap_token'],
            'order_id' => $result['order_id'],
            'amount' => $result['amount'],
        ]);
    }

    public function finishPayment(Request $request, $pesanan_id)
    {
        $pesanan = Pesanan::where('id', $pesanan_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $orderId = (string) $request->input('order_id', '');
        $tipe = MidtransService::typeFromOrderId($orderId);

        if ($orderId !== '' && MidtransService::orderCodeFromOrderId($orderId) !== $pesanan->kode_pesanan) {
            return response()->json(['status' => 'error', 'message' => 'Order ID tidak cocok dengan pesanan.'], 422);
        }

        $status = $orderId !== '' ? MidtransService::fetchStatus($orderId) : null;

        if (! $status) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Pembayaran sedang diproses. Status akan diperbarui otomatis oleh notifikasi Midtrans.',
            ]);
        }

        $transactionStatus = strtolower((string) ($status['transaction_status'] ?? ''));

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            $fraud = strtolower((string) ($status['fraud_status'] ?? 'accept'));
            $gross = (float) ($status['gross_amount'] ?? 0);
            $expected = PaymentService::expectedAmount($pesanan, $tipe);

            if ($fraud === 'challenge' || $fraud === 'deny') {
                return response()->json(['status' => 'error', 'message' => 'Transaksi ditandai fraud oleh Midtrans.'], 422);
            }

            if ($expected > 0 && $gross + 0.5 < $expected) {
                return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran tidak sesuai tagihan.'], 422);
            }

            PaymentService::recordVerified($pesanan, [
                'nominal' => $gross,
                'tipe' => $tipe,
                'metode' => 'Midtrans ('.strtoupper((string) ($status['payment_type'] ?? 'online')).')',
                'bukti_transfer' => 'midtrans_auto',
                'order_id' => $orderId,
                'transaction_id' => $status['transaction_id'] ?? null,
                'payment_type' => $status['payment_type'] ?? null,
                'fraud_status' => $fraud,
            ]);

            return response()->json(['status' => 'success', 'message' => 'Pembayaran berhasil diverifikasi.']);
        }

        if (in_array($transactionStatus, ['cancel', 'deny', 'expire', 'failure'], true)) {
            Activity::record('payment.failed', 'Transaksi '.$orderId.' berstatus '.$transactionStatus, $pesanan);

            return response()->json(['status' => 'error', 'message' => 'Transaksi '.$transactionStatus.'. Silakan coba lagi.'], 422);
        }

        return response()->json(['status' => 'pending', 'message' => 'Pembayaran belum diselesaikan.']);
    }

    public function callback(Request $request)
    {
        $payload = $request->all();

        if (! MidtransService::signatureValid($payload)) {
            Activity::record('payment.invalid_signature', 'Callback Midtrans dengan signature tidak valid', null, [
                'order_id' => $payload['order_id'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $result = MidtransService::handleNotification($payload);

        return response()->json(
            ['message' => $result['message'] ?? 'OK'],
            ($result['ok'] ?? false) ? 200 : 422
        );
    }
}
