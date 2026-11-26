<?php

namespace App\Support;

use App\Mail\PesananUpdateMail;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Mail;

class Notifier
{
    public static function statusChanged(Pesanan $pesanan, ?string $old, string $new, ?string $note = null): void
    {
        if (! setting('notify_email', true)) {
            return;
        }

        try {
            $email = $pesanan->user?->email;
            if (! $email) {
                return;
            }

            Mail::to($email)->send(new PesananUpdateMail(
                $pesanan,
                'Status pesanan diperbarui',
                'Status pesanan '.$pesanan->kode_pesanan.' berubah dari '.self::label($old).' menjadi '.self::label($new).'.',
                $note,
            ));
        } catch (\Throwable) {
            // Notification failure must not break the booking flow.
        }
    }

    public static function paymentVerified(Pesanan $pesanan, float $amount, string $method): void
    {
        if (! setting('notify_email', true)) {
            return;
        }

        try {
            Mail::to($pesanan->user?->email)->send(new PesananUpdateMail(
                $pesanan,
                'Pembayaran diterima',
                'Kami telah menerima pembayaran sebesar '.rupiah($amount).' melalui '.$method.'.',
            ));
        } catch (\Throwable) {
            // Swallow.
        }
    }

    public static function reminder(Pesanan $pesanan, string $headline, string $body): void
    {
        if (! setting('notify_email', true)) {
            return;
        }

        try {
            $email = $pesanan->user?->email;
            if (! $email) {
                return;
            }

            Mail::to($email)->send(new PesananUpdateMail(
                $pesanan,
                $headline,
                $body,
                'Pengingat otomatis dari '.setting('company_name', config('eventku.company_name')),
            ));
        } catch (\Throwable) {
        }
    }

    private static function label(?string $status): string
    {
        return Pesanan::STATUSES[$status] ?? ucfirst((string) $status);
    }
}
