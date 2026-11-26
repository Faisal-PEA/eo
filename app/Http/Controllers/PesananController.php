<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\PesananStatusHistory;
use App\Models\Setting;
use App\Support\Activity;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::with(['paket', 'pembayarans'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('kode_pesanan', 'like', '%'.$request->search.'%');
        }

        $pesanans = $query->paginate(10)->appends($request->all());

        return view('pesanan.index', compact('pesanans'));
    }

    public function create(Request $request, $paket_id = null)
    {
        $paket = Paket::active()->find($paket_id ?? $request->query('paket_id'));

        if (! $paket) {
            return redirect()->route('paket.index')->with('error', 'Paket tidak tersedia. Silakan pilih paket lain.');
        }

        $addons = Addon::active()->orderBy('nama_addon')->get();
        $dpPercent = Setting::dpPercent();

        return view('pesanan.create', compact('paket', 'addons', 'dpPercent'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'paket_id' => 'required|exists:pakets,id',
            'tanggal_event' => 'required|date|after:today',
            'lokasi' => 'required|string|max:255',
            'jumlah_tamu' => 'required|integer|min:1|max:100000',
            'catatan' => 'nullable|string|max:1000',
            'addons' => 'nullable|array',
            'addons.*' => 'exists:addons,id',
        ], [
            'tanggal_event.after' => 'Tanggal acara harus setelah hari ini.',
            'tanggal_event.required' => 'Tanggal acara wajib diisi.',
            'lokasi.required' => 'Lokasi acara wajib diisi.',
            'jumlah_tamu.required' => 'Jumlah tamu wajib diisi.',
        ]);

        $paket = Paket::active()->findOrFail($data['paket_id']);

        $pesanan = DB::transaction(function () use ($data, $paket) {
            $total = (float) $paket->harga;
            $addonData = [];

            foreach ((array) ($data['addons'] ?? []) as $addonId) {
                $addon = Addon::active()->find($addonId);
                if ($addon) {
                    $subtotal = (float) $addon->harga;
                    $total += $subtotal;
                    $addonData[$addon->id] = ['qty' => 1, 'subtotal' => $subtotal];
                }
            }

            $kode = 'EVO-'.strtoupper(Str::random(6)).'-'.date('dmY');

            $pesanan = Pesanan::create([
                'user_id' => Auth::id(),
                'paket_id' => $paket->id,
                'kode_pesanan' => $kode,
                'tanggal_event' => $data['tanggal_event'],
                'lokasi' => $data['lokasi'],
                'jumlah_tamu' => $data['jumlah_tamu'],
                'catatan' => $data['catatan'] ?? null,
                'total_harga' => $total,
                'status' => 'pending',
            ]);

            if ($addonData) {
                $pesanan->addons()->sync($addonData);
            }

            PesananStatusHistory::create([
                'pesanan_id' => $pesanan->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Pesanan dibuat customer.',
                'changed_by' => Auth::id(),
            ]);

            return $pesanan;
        });

        Activity::record('order.created', 'Pesanan baru '.$pesanan->kode_pesanan, $pesanan);

        return redirect()->route('pesanan.show', $pesanan->id)
            ->with('success', 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran DP.');
    }

    public function show($id)
    {
        $pesanan = Pesanan::with(['user', 'paket', 'addons', 'pembayarans', 'histories.changedBy'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('pesanan.show', compact('pesanan'));
    }

    public function invoice($id)
    {
        $pesanan = Pesanan::with(['user', 'paket', 'addons', 'pembayarans'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('pesanan.invoice', compact('pesanan'));
    }

    public function edit($id)
    {
        $pesanan = Pesanan::with('addons')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        $addons = Addon::active()->orderBy('nama_addon')->get();

        return view('pesanan.edit', compact('pesanan', 'addons'));
    }

    public function update(Request $request, $id)
    {
        $pesanan = Pesanan::with('addons')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        $data = $request->validate([
            'tanggal_event' => 'required|date|after:today',
            'lokasi' => 'required|string|max:255',
            'jumlah_tamu' => 'required|integer|min:1|max:100000',
            'catatan' => 'nullable|string|max:1000',
            'addons' => 'nullable|array',
            'addons.*' => 'exists:addons,id',
        ]);

        $base = (float) $pesanan->total_harga - (float) $pesanan->addons->sum(fn ($addon) => $addon->pivot->subtotal);
        $total = max(0, $base);
        $addonData = [];
        foreach ((array) $request->addons as $addonId) {
            $addon = Addon::active()->find($addonId);
            if ($addon) {
                $subtotal = (float) $addon->harga;
                $total += $subtotal;
                $addonData[$addon->id] = ['qty' => 1, 'subtotal' => $subtotal];
            }
        }

        $pesanan->update([
            'tanggal_event' => $data['tanggal_event'],
            'lokasi' => $data['lokasi'],
            'jumlah_tamu' => $data['jumlah_tamu'],
            'catatan' => $data['catatan'] ?? null,
            'total_harga' => $total,
        ]);
        $pesanan->addons()->sync($addonData);

        Activity::record('order.updated', 'Customer memperbarui pesanan '.$pesanan->kode_pesanan, $pesanan);

        return redirect()->route('pesanan.show', $pesanan->id)->with('success', 'Pesanan diperbarui.');
    }

    public function destroy($id)
    {
        $pesanan = Pesanan::with('pembayarans')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! in_array($pesanan->status, ['pending', 'dp_paid'], true)) {
            return back()->with('error', 'Pesanan tidak bisa dibatalkan pada tahap ini.');
        }

        if ($pesanan->paid_total > 0) {
            return back()->with('error', 'Pesanan sudah memiliki pembayaran. Hubungi admin untuk pembatalan.');
        }

        $old = $pesanan->status;
        $pesanan->update(['status' => 'cancelled']);
        PesananStatusHistory::create([
            'pesanan_id' => $pesanan->id,
            'from_status' => $old,
            'to_status' => 'cancelled',
            'note' => 'Dibatalkan oleh customer.',
            'changed_by' => Auth::id(),
        ]);
        Activity::record('order.cancelled', 'Pesanan dibatalkan customer: '.$pesanan->kode_pesanan, $pesanan);
        Notifier::statusChanged($pesanan, $old, 'cancelled', 'Dibatalkan oleh customer.');

        return redirect()->route('dashboard')->with('success', 'Pesanan dibatalkan.');
    }
}
