<?php

namespace App\Console\Commands;

use App\Models\Pengingat;
use App\Models\Pesanan;
use App\Support\Notifier;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'eo:reminders {--dry-run : Hitung pengingat tanpa mengirim atau menyimpan}';

    protected $description = 'Kirim pengingat otomatis acara dan pembayaran';

    public function handle(): int
    {
        $sent = 0;
        $dryRun = (bool) $this->option('dry-run');

        Pesanan::notCancelled()
            ->whereNotIn('status', ['done'])
            ->whereNotNull('tanggal_event')
            ->chunkById(100, function ($orders) use (&$sent, $dryRun) {
                foreach ($orders as $pesanan) {
                    if (! $pesanan->user?->email) {
                        continue;
                    }

                    $days = now()->startOfDay()->diffInDays($pesanan->tanggal_event->copy()->startOfDay(), false);

                    $reminder = match ($days) {
                        7 => [
                            Pengingat::H7,
                            'Pengingat acara H-7',
                            'Acara '.$pesanan->kode_pesanan.' akan berlangsung 7 hari lagi pada '.$pesanan->tanggal_event->translatedFormat('d F Y').'. Pastikan detail tamu, lokasi, dan kebutuhan khusus sudah kami terima.',
                        ],
                        1 => [
                            Pengingat::H1,
                            'Pengingat acara besok',
                            'Acara '.$pesanan->kode_pesanan.' akan berlangsung besok, '.$pesanan->tanggal_event->translatedFormat('l, d F Y').'. Tim kami siap di lokasi sesuai jadwal yang disepakati.',
                        ],
                        default => [null, null, null],
                    };

                    if ($reminder[0] && $this->sendOnce($pesanan, $reminder[0], $reminder[1], $reminder[2], $dryRun)) {
                        $sent++;
                    }
                }
            });

        Pesanan::whereIn('status', ['pending', 'dp_paid'])
            ->where('created_at', '<=', now()->subDays(3))
            ->whereDoesntHave('verifiedPayments')
            ->chunkById(100, function ($orders) use (&$sent, $dryRun) {
                foreach ($orders as $pesanan) {
                    if (! $pesanan->user?->email) {
                        continue;
                    }

                    if ($this->sendOnce(
                        $pesanan,
                        Pengingat::DP_3H,
                        'Tindak lanjut pembayaran',
                        'Pesanan '.$pesanan->kode_pesanan.' masih menunggu pembayaran. Sisa tagihan saat ini '.rupiah($pesanan->remaining).'. Silakan cek detail pesanan untuk memilih metode pembayaran.',
                        $dryRun,
                    )) {
                        $sent++;
                    }
                }
            });

        $this->info(($dryRun ? 'Pengingat terhitung' : 'Pengingat terkirim').': '.$sent);

        return self::SUCCESS;
    }

    private function sendOnce(Pesanan $pesanan, string $jenis, string $headline, string $body, bool $dryRun = false): bool
    {
        if (Pengingat::where('pesanan_id', $pesanan->id)->where('jenis', $jenis)->exists()) {
            return false;
        }

        if ($dryRun) {
            return true;
        }

        Notifier::reminder($pesanan, $headline, $body);

        Pengingat::create([
            'pesanan_id' => $pesanan->id,
            'jenis' => $jenis,
            'sent_at' => now(),
        ]);

        return true;
    }
}
