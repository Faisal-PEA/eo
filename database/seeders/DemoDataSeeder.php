<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Paket;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@eventku.com')->first();

        $orders = [
            [
                'code' => 'EVO-DEMO-001',
                'customer' => 'customer@eventku.com',
                'paket' => 'royal-wedding-glamour',
                'date' => now()->addDays(30)->toDateString(),
                'location' => 'Grand Ballroom Hotel Mulia, Jakarta',
                'guests' => 450,
                'note' => 'Mohon dekorasi dominan putih dan gold.',
                'addons' => ['Drone Video Cinematic 4K', 'Photobooth Unlimited 3 Jam'],
                'status' => 'pending',
            ],
            [
                'code' => 'EVO-DEMO-002',
                'customer' => 'customer@eventku.com',
                'paket' => 'sweet-seventeen-celebration',
                'date' => now()->addDays(14)->toDateString(),
                'location' => 'Sky Lounge Kemang, Jakarta Selatan',
                'guests' => 120,
                'note' => 'Tema neon party, warna ungu dan biru.',
                'addons' => ['Live Band Acoustic Full Band'],
                'status' => 'dp_paid',
            ],
            [
                'code' => 'EVO-DEMO-003',
                'customer' => 'customer2@eventku.com',
                'paket' => 'corporate-seminar-gathering',
                'date' => now()->addDays(7)->toDateString(),
                'location' => 'Jakarta Convention Center',
                'guests' => 200,
                'note' => 'Registrasi peserta dimulai pukul 08.00.',
                'addons' => ['Master of Ceremony (MC) Bilingual', 'Extra Sound System 5000 Watt'],
                'status' => 'confirmed',
            ],
            [
                'code' => 'EVO-DEMO-004',
                'customer' => 'customer2@eventku.com',
                'paket' => 'intimate-garden-wedding',
                'date' => now()->subDays(20)->toDateString(),
                'location' => 'The Garden Estate, Bogor',
                'guests' => 140,
                'note' => 'Acara selesai, dokumentasi sudah diserahkan.',
                'addons' => ['Drone Video Cinematic 4K'],
                'status' => 'done',
            ],
            [
                'code' => 'EVO-DEMO-005',
                'customer' => 'customer2@eventku.com',
                'paket' => 'sweet-seventeen-celebration',
                'date' => now()->addDays(45)->toDateString(),
                'location' => 'Aston Priority Simatupang, Jakarta',
                'guests' => 90,
                'note' => 'Menunggu verifikasi bukti transfer DP.',
                'addons' => [],
                'status' => 'pending',
                'pending_dp' => true,
            ],
            [
                'code' => 'EVO-DEMO-006',
                'customer' => 'customer@eventku.com',
                'paket' => 'corporate-seminar-gathering',
                'date' => now()->subDays(10)->toDateString(),
                'location' => 'Hotel Santika Premiere, Semarang',
                'guests' => 80,
                'note' => 'Dibatalkan customer karena perubahan jadwal.',
                'addons' => [],
                'status' => 'cancelled',
            ],
        ];

        foreach ($orders as $definition) {
            $this->seedOrder($definition, $admin);
        }
    }

    private function seedOrder(array $definition, ?User $admin): void
    {
        if (Pesanan::where('kode_pesanan', $definition['code'])->exists()) {
            return;
        }

        $customer = User::where('email', $definition['customer'])->first();
        $paket = Paket::where('slug', $definition['paket'])->first();

        if (! $customer || ! $paket) {
            return;
        }

        $addons = Addon::whereIn('nama_addon', $definition['addons'])->get()->keyBy('nama_addon');
        $addonData = [];
        $total = (float) $paket->harga;

        foreach ($definition['addons'] as $name) {
            $addon = $addons->get($name);
            if (! $addon) {
                continue;
            }
            $subtotal = (float) $addon->harga;
            $total += $subtotal;
            $addonData[$addon->id] = ['qty' => 1, 'subtotal' => $subtotal];
        }

        DB::transaction(function () use ($definition, $admin, $customer, $paket, $addonData, $total) {
            $pesanan = Pesanan::create([
                'user_id' => $customer->id,
                'paket_id' => $paket->id,
                'kode_pesanan' => $definition['code'],
                'tanggal_event' => $definition['date'],
                'lokasi' => $definition['location'],
                'jumlah_tamu' => $definition['guests'],
                'catatan' => $definition['note'],
                'total_harga' => $total,
                'status' => $definition['status'],
            ]);

            if ($addonData) {
                $pesanan->addons()->sync($addonData);
            }

            $this->history($pesanan, null, 'pending', 'Pesanan dibuat customer.', $customer->id);

            $dp = (float) round($total * 0.3);
            $remaining = max(0, $total - $dp);

            if (in_array($definition['status'], ['dp_paid', 'confirmed', 'preparation', 'done'], true)) {
                $this->payment($pesanan, $dp, 'dp', $admin, $definition['code'].'-DP');
                $this->history($pesanan, 'pending', 'dp_paid', 'DP diverifikasi admin.', $admin?->id);
            }

            if (in_array($definition['status'], ['confirmed', 'preparation', 'done'], true)) {
                $this->payment($pesanan, $remaining, 'pelunasan', $admin, $definition['code'].'-FULL');
                $this->history($pesanan, 'dp_paid', 'confirmed', 'Pelunasan diverifikasi, pesanan lunas.', $admin?->id);
            }

            if ($definition['status'] === 'done') {
                $this->history($pesanan, 'confirmed', 'done', 'Acara selesai dilaksanakan.', $admin?->id);
            }

            if ($definition['status'] === 'cancelled') {
                $this->history($pesanan, 'pending', 'cancelled', 'Pesanan dibatalkan customer.', $customer->id);
            }

            if (! empty($definition['pending_dp'])) {
                Pembayaran::create([
                    'pesanan_id' => $pesanan->id,
                    'jumlah' => $dp,
                    'jenis' => 'dp',
                    'metode' => 'Transfer BCA',
                    'bukti_transfer' => 'midtrans_auto',
                    'status' => 'pending',
                    'payment_type' => 'bank_transfer',
                    'order_id' => $definition['code'].'-DP-PENDING',
                ]);
            }
        });
    }

    private function payment(Pesanan $pesanan, float $amount, string $type, ?User $admin, string $orderId): void
    {
        if ($amount <= 0) {
            return;
        }

        Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'jumlah' => $amount,
            'jenis' => $type,
            'metode' => 'Transfer Bank',
            'bukti_transfer' => 'manual_admin',
            'status' => 'verified',
            'order_id' => $orderId,
            'transaction_id' => 'DEMO-'.strtoupper($type).'-'.$pesanan->id,
            'verified_by' => $admin?->id,
            'verified_at' => now(),
            'catatan_admin' => 'Data demo terverifikasi.',
        ]);
    }

    private function history(Pesanan $pesanan, ?string $from, string $to, string $note, ?int $by): void
    {
        PesananStatusHistory::create([
            'pesanan_id' => $pesanan->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $by,
        ]);
    }
}
