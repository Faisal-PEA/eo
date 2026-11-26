<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Support\Activity;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    public static function serverKey(): ?string
    {
        return config('services.midtrans.server_key');
    }

    public static function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public static function snapUrl(): string
    {
        return self::isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public static function apiBase(): string
    {
        return self::isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    protected static function client()
    {
        $request = Http::withBasicAuth((string) self::serverKey(), '')
            ->acceptJson()
            ->asJson();

        if (config('services.midtrans.insecure_ssl', false)) {
            $request = $request->withoutVerifying();
        }

        return $request;
    }

    public static function orderCodeFromOrderId(string $orderId): string
    {
        return preg_replace('/-(DP|LUNAS)-\d+$/i', '', $orderId) ?: $orderId;
    }

    public static function typeFromOrderId(string $orderId): string
    {
        return str_contains(strtoupper($orderId), '-LUNAS-') ? 'pelunasan' : 'dp';
    }

    public static function createSnapToken(Pesanan $pesanan, string $tipe): array
    {
        if (! self::serverKey()) {
            return ['ok' => false, 'message' => 'MIDTRANS_SERVER_KEY belum diisi di .env.'];
        }

        if (in_array($pesanan->status, ['cancelled', 'done'], true)) {
            return ['ok' => false, 'message' => 'Pesanan tidak dapat dibayar lagi.'];
        }

        if ($tipe === 'dp' && $pesanan->paid_total > 0) {
            return ['ok' => false, 'message' => 'DP sudah dibayar. Silakan gunakan pelunasan.'];
        }

        $amount = PaymentService::expectedAmount($pesanan, $tipe);

        if ($amount <= 0) {
            return ['ok' => false, 'message' => 'Pesanan ini sudah lunas atau nominal tagihan tidak valid.'];
        }

        $orderId = $pesanan->kode_pesanan.'-'.($tipe === 'dp' ? 'DP' : 'LUNAS').'-'.time();

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round($amount),
            ],
            'customer_details' => [
                'first_name' => $pesanan->user?->name ?? 'Customer',
                'email' => $pesanan->user?->email ?? 'customer@example.com',
                'phone' => $pesanan->user?->phone ?? '081234567890',
            ],
            'item_details' => [[
                'id' => (string) ($pesanan->paket?->id ?? '1'),
                'price' => (int) round($amount),
                'quantity' => 1,
                'name' => ($tipe === 'dp' ? 'DP: ' : 'Pelunasan: ').substr($pesanan->paket?->nama_paket ?? 'Paket Acara', 0, 30),
            ]],
        ];

        $response = self::client()->post(self::snapUrl(), $payload);

        if (! $response->successful()) {
            return [
                'ok' => false,
                'message' => $response->json('error_messages.0') ?? 'Gagal menghubungi Midtrans.',
            ];
        }

        $token = $response->json('token');
        $pesanan->update(['snap_token' => $token]);

        return ['ok' => true, 'snap_token' => $token, 'order_id' => $orderId, 'amount' => $amount];
    }

    public static function fetchStatus(string $orderId): ?array
    {
        if (! self::serverKey()) {
            return null;
        }

        try {
            $response = self::client()->get(self::apiBase().'/'.rawurlencode($orderId).'/status');

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function signatureValid(array $payload): bool
    {
        $serverKey = self::serverKey();

        if (! $serverKey || empty($payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    public static function handleNotification(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $code = self::orderCodeFromOrderId($orderId);
        $pesanan = Pesanan::where('kode_pesanan', $code)->first();

        if (! $pesanan) {
            return ['ok' => false, 'message' => 'Pesanan tidak ditemukan untuk order_id '.$orderId];
        }

        $status = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraud = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $tipe = self::typeFromOrderId($orderId);
        $gross = (float) ($payload['gross_amount'] ?? 0);
        $expected = PaymentService::expectedAmount($pesanan, $tipe);

        if (! in_array($status, ['capture', 'settlement'], true)) {
            return ['ok' => true, 'message' => 'Status '.$status.' diabaikan.'];
        }

        if ($fraud === 'challenge' || $fraud === 'deny') {
            Activity::record('payment.fraud', 'Transaksi '.$orderId.' berstatus fraud '.$fraud, $pesanan);

            return ['ok' => true, 'message' => 'Transaksi ditandai fraud, tidak diverifikasi.'];
        }

        if ($expected > 0 && $gross + 0.5 < $expected) {
            Activity::record('payment.amount_mismatch', 'Nominal Midtrans '.$gross.' < tagihan '.$expected.' untuk '.$orderId, $pesanan);

            return ['ok' => false, 'message' => 'Nominal pembayaran kurang dari tagihan.'];
        }

        PaymentService::recordVerified($pesanan, [
            'nominal' => $gross,
            'tipe' => $tipe,
            'metode' => 'Midtrans ('.strtoupper((string) ($payload['payment_type'] ?? 'online')).')',
            'bukti_transfer' => 'midtrans_auto',
            'order_id' => $orderId,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_type' => $payload['payment_type'] ?? null,
            'fraud_status' => $fraud,
        ]);

        return ['ok' => true, 'message' => 'Pembayaran '.$orderId.' tercatat.'];
    }
}
