<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Galeri;
use App\Models\Kategori;
use App\Models\Lead;
use App\Models\Paket;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananStatusHistory;
use App\Models\Testimoni;
use App\Models\User;
use App\Support\Activity;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalPesanan = Pesanan::count();
        $totalCustomer = User::where('role', 'customer')->count();
        $totalPaket = Paket::count();
        $leadBaru = Lead::where('status', 'baru')->count();
        $pesananPending = Pesanan::whereIn('status', ['pending', 'dp_paid'])->count();

        $totalPendapatan = (float) DB::table('pembayarans')->where('status', 'verified')->sum('jumlah');
        $piutang = (float) Pesanan::whereNotIn('status', ['cancelled', 'done'])->sum('total_harga') - $totalPendapatan;

        $pembayaranPending = Pembayaran::with(['pesanan.user'])
            ->where('status', 'pending')
            ->latest()
            ->take(6)
            ->get();

        $pesananTerbaru = Pesanan::with(['user', 'paket'])->latest()->take(6)->get();
        $upcoming = Pesanan::with(['user', 'paket'])
            ->notCancelled()
            ->upcoming()
            ->orderBy('tanggal_event')
            ->take(5)
            ->get();

        $tahunIni = (int) date('Y');
        $grafikPesanan = [];
        $grafikPendapatan = [];
        for ($m = 1; $m <= 12; $m++) {
            $grafikPesanan[] = Pesanan::whereMonth('created_at', $m)->whereYear('created_at', $tahunIni)->count();
            $grafikPendapatan[] = (float) DB::table('pembayarans')
                ->where('status', 'verified')
                ->whereMonth('created_at', $m)
                ->whereYear('created_at', $tahunIni)
                ->sum('jumlah');
        }

        $statusCounts = [];
        foreach (array_keys(Pesanan::STATUSES) as $status) {
            $statusCounts[$status] = Pesanan::where('status', $status)->count();
        }

        return view('admin.dashboard', compact(
            'totalPesanan', 'totalCustomer', 'totalPaket', 'leadBaru', 'totalPendapatan', 'piutang',
            'pesananPending', 'pembayaranPending', 'pesananTerbaru', 'grafikPesanan',
            'grafikPendapatan', 'statusCounts', 'upcoming'
        ));
    }

    public function pesananIndex(Request $request)
    {
        $query = Pesanan::with(['user', 'paket', 'pembayarans', 'addons'])
            ->withCount('pembayarans');

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('kode_pesanan', 'like', "%{$q}%")
                    ->orWhere('lokasi', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('paket_id')) {
            $query->where('paket_id', $request->paket_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('tanggal_event', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('tanggal_event', '<=', $request->date_to);
        }

        if ($request->filled('payment') && $request->payment !== 'all') {
            $payment = $request->payment;
            $query->where(function ($qb) use ($payment) {
                if ($payment === 'lunas') {
                    $qb->whereRaw('(select coalesce(sum(pembayarans.jumlah),0) from pembayarans where pembayarans.pesanan_id = pesanans.id and pembayarans.status = ?) >= pesanans.total_harga', ['verified']);
                } elseif ($payment === 'sebagian') {
                    $qb->whereRaw('(select coalesce(sum(pembayarans.jumlah),0) from pembayarans where pembayarans.pesanan_id = pesanans.id and pembayarans.status = ?) > 0 and (select coalesce(sum(pembayarans.jumlah),0) from pembayarans where pembayarans.pesanan_id = pesanans.id and pembayarans.status = ?) < pesanans.total_harga', ['verified', 'verified']);
                } else {
                    $qb->whereRaw('(select coalesce(sum(pembayarans.jumlah),0) from pembayarans where pembayarans.pesanan_id = pesanans.id and pembayarans.status = ?) = 0', ['verified']);
                }
            });
        }

        $sort = $request->get('sort', 'latest');
        match ($sort) {
            'event' => $query->orderBy('tanggal_event'),
            'oldest' => $query->orderBy('created_at'),
            default => $query->latest(),
        };

        $pesanans = $query->paginate(15)->appends($request->all());
        $pakets = Paket::orderBy('nama_paket')->get();

        return view('admin.pesanan', compact('pesanans', 'pakets'));
    }

    public function pesananDetail($id)
    {
        $pesanan = Pesanan::with(['user', 'paket', 'addons', 'pembayarans.verifiedBy', 'histories.changedBy'])
            ->findOrFail($id);

        $totalBiaya = (float) $pesanan->total_harga;
        $sudahDibayar = $pesanan->paid_total;
        $sisaTagihan = $pesanan->remaining;

        return view('admin.pesanan_detail', compact('pesanan', 'totalBiaya', 'sudahDibayar', 'sisaTagihan'));
    }

    public function pesananEdit($id)
    {
        $pesanan = Pesanan::with('addons')->findOrFail($id);
        $addons = Addon::active()->orderBy('nama_addon')->get();

        return view('admin.pesanan_edit', compact('pesanan', 'addons'));
    }

    public function pesananUpdate(Request $request, $id)
    {
        $pesanan = Pesanan::findOrFail($id);

        $data = $request->validate([
            'tanggal_event' => 'required|date',
            'lokasi' => 'required|string|max:255',
            'jumlah_tamu' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:2000',
            'admin_note' => 'nullable|string|max:2000',
            'addons' => 'nullable|array',
            'addons.*' => 'exists:addons,id',
        ]);

        $base = (float) $pesanan->total_harga - (float) $pesanan->addons->sum(fn ($addon) => $addon->pivot->subtotal);
        $total = max(0, $base);
        $addonData = [];
        foreach ((array) $request->addons as $addonId) {
            $addon = Addon::find($addonId);
            if ($addon) {
                $subtotal = (float) $addon->harga;
                $total += $subtotal;
                $addonData[$addonId] = ['qty' => 1, 'subtotal' => $subtotal];
            }
        }

        $pesanan->update([
            'tanggal_event' => $data['tanggal_event'],
            'lokasi' => $data['lokasi'],
            'jumlah_tamu' => $data['jumlah_tamu'],
            'catatan' => $data['catatan'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
            'total_harga' => $total,
        ]);

        $pesanan->addons()->sync($addonData);
        Activity::record('order.updated', 'Admin memperbarui pesanan '.$pesanan->kode_pesanan, $pesanan);

        return redirect()->route('admin.pesanan.detail', $pesanan->id)->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function updateStatusPesanan(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Pesanan::STATUSES)),
            'note' => 'nullable|string|max:1000',
        ]);

        $pesanan = Pesanan::findOrFail($id);
        $old = $pesanan->status;

        if (! Pesanan::canTransitionTo($old, $request->status)) {
            return back()->with('error', 'Alur status tidak valid. Status saat ini: '.$pesanan->status_label.'.');
        }

        if ($old !== $request->status) {
            $pesanan->update(['status' => $request->status]);

            PesananStatusHistory::create([
                'pesanan_id' => $pesanan->id,
                'from_status' => $old,
                'to_status' => $request->status,
                'note' => $request->note,
                'changed_by' => auth()->id(),
            ]);

            Activity::record('order.status', 'Status pesanan '.$pesanan->kode_pesanan.' menjadi '.$request->status, $pesanan, ['from' => $old, 'to' => $request->status]);
            Notifier::statusChanged($pesanan, $old, $request->status, $request->note);
        }

        return back()->with('success', 'Status pesanan diperbarui.');
    }

    public function bulkStatus(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:pesanans,id',
            'status' => 'required|in:'.implode(',', array_keys(Pesanan::STATUSES)),
            'note' => 'nullable|string|max:1000',
        ]);

        $count = 0;
        foreach (Pesanan::whereIn('id', $request->ids)->get() as $pesanan) {
            if ($pesanan->status === $request->status) {
                continue;
            }

            if (! Pesanan::canTransitionTo($pesanan->status, $request->status)) {
                continue;
            }
            $old = $pesanan->status;
            $pesanan->update(['status' => $request->status]);
            PesananStatusHistory::create([
                'pesanan_id' => $pesanan->id,
                'from_status' => $old,
                'to_status' => $request->status,
                'note' => $request->note,
                'changed_by' => auth()->id(),
            ]);
            Notifier::statusChanged($pesanan, $old, $request->status, $request->note);
            $count++;
        }

        Activity::record('order.bulk_status', $count.' pesanan diubah ke '.$request->status, null, ['ids' => $request->ids]);

        return back()->with('success', $count.' pesanan diperbarui.');
    }

    public function pesananInvoice($id)
    {
        $pesanan = Pesanan::with(['user', 'paket', 'addons', 'pembayarans'])->findOrFail($id);

        return view('admin.invoice', compact('pesanan'));
    }

    public function pesananExport(Request $request): StreamedResponse
    {
        $query = Pesanan::with(['user', 'paket', 'pembayarans'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $filename = 'pesanan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal Acara', 'Customer', 'Email', 'Paket', 'Lokasi', 'Tamu', 'Total', 'Terbayar', 'Sisa', 'Status']);
            foreach ($query->cursor() as $row) {
                fputcsv($out, [
                    $row->kode_pesanan,
                    $row->tanggal_event?->format('Y-m-d'),
                    $row->user?->name,
                    $row->user?->email,
                    $row->paket?->nama_paket,
                    $row->lokasi,
                    $row->jumlah_tamu,
                    (float) $row->total_harga,
                    $row->paid_total,
                    $row->remaining,
                    $row->status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function paketIndex(Request $request)
    {
        $query = Paket::query();

        if ($request->filled('search')) {
            $query->where('nama_paket', 'like', '%'.$request->search.'%');
        }

        $pakets = $query->ordered()->paginate(12)->appends($request->all());

        return view('admin.paket', compact('pakets'));
    }

    public function paketStore(Request $request)
    {
        $request->validate([
            'nama_paket' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'required|string',
            'slug' => 'nullable|string|max:255|unique:pakets,slug',
            'urutan' => 'nullable|integer|min:0',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $file = $request->file('gambar') ?? $request->file('foto');
        $name = $file ? $this->storeImage($file, 'paket') : null;

        $paket = Paket::create([
            'nama_paket' => $request->nama_paket,
            'kategori' => $request->kategori,
            'harga' => $request->harga,
            'deskripsi' => $request->deskripsi,
            'slug' => $request->filled('slug') ? Str::slug($request->slug) : null,
            'gambar' => $name,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        Activity::record('package.created', 'Paket dibuat: '.$paket->nama_paket, $paket);

        return back()->with('success', 'Paket acara berhasil ditambahkan.');
    }

    public function paketUpdate(Request $request, $id)
    {
        $paket = Paket::findOrFail($id);

        $request->validate([
            'nama_paket' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'required|string',
            'slug' => 'nullable|string|max:255|unique:pakets,slug,'.$paket->id,
            'urutan' => 'nullable|integer|min:0',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = [
            'nama_paket' => $request->nama_paket,
            'kategori' => $request->kategori,
            'harga' => $request->harga,
            'deskripsi' => $request->deskripsi,
            'slug' => $request->filled('slug') ? Str::slug($request->slug) : $paket->slug,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ];

        $file = $request->file('gambar') ?? $request->file('foto');
        if ($file) {
            $old = $paket->getRawOriginal('gambar');
            if ($old && ! str_starts_with($old, 'http')) {
                File::delete(public_path('uploads/paket/'.$old));
            }
            $data['gambar'] = $this->storeImage($file, 'paket');
        }

        $paket->update($data);
        Activity::record('package.updated', 'Paket diperbarui: '.$paket->nama_paket, $paket);

        return back()->with('success', 'Paket acara berhasil diperbarui.');
    }

    public function paketDestroy($id)
    {
        $paket = Paket::findOrFail($id);
        $paket->delete();
        Activity::record('package.deleted', 'Paket dihapus: '.$paket->nama_paket, $paket);

        return back()->with('success', 'Paket dipindahkan ke sampah.');
    }

    public function galeriIndex(Request $request)
    {
        $query = Galeri::query();

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%'.$request->search.'%');
        }

        $galeris = $query->ordered()->paginate(12)->appends($request->all());

        return view('admin.galeri', compact('galeris'));
    }

    public function galeriStore(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'gambar' => 'required_without:foto|nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'foto' => 'required_without:gambar|nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'alt' => 'nullable|string|max:255',
            'urutan' => 'nullable|integer|min:0',
        ], [
            'gambar.required_without' => 'File foto wajib diunggah.',
            'foto.required_without' => 'File foto wajib diunggah.',
        ]);

        $file = $request->file('gambar') ?? $request->file('foto');

        $galeri = Galeri::create([
            'judul' => $request->judul,
            'kategori' => $request->kategori,
            'gambar' => $this->storeImage($file, 'galeri'),
            'alt' => $request->alt,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        Activity::record('gallery.created', 'Foto galeri ditambahkan: '.$galeri->judul, $galeri);

        return back()->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function galeriUpdate(Request $request, $id)
    {
        $galeri = Galeri::findOrFail($id);

        $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'alt' => 'nullable|string|max:255',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $data = [
            'judul' => $request->judul,
            'kategori' => $request->kategori,
            'alt' => $request->alt,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ];

        $file = $request->file('gambar') ?? $request->file('foto');
        if ($file) {
            File::delete(public_path('uploads/galeri/'.$galeri->gambar));
            $data['gambar'] = $this->storeImage($file, 'galeri');
        }

        $galeri->update($data);
        Activity::record('gallery.updated', 'Foto galeri diperbarui: '.$galeri->judul, $galeri);

        return back()->with('success', 'Data galeri diperbarui.');
    }

    public function galeriDestroy($id)
    {
        $galeri = Galeri::findOrFail($id);
        $galeri->delete();
        Activity::record('gallery.deleted', 'Foto galeri dihapus: '.$galeri->judul, $galeri);

        return back()->with('success', 'Foto galeri dipindahkan ke sampah.');
    }

    public function testimoniIndex(Request $request)
    {
        $query = Testimoni::query();

        if ($request->filled('search')) {
            $query->where('nama', 'like', '%'.$request->search.'%');
        }

        $testimonis = $query->ordered()->paginate(12)->appends($request->all());

        return view('admin.testimoni', compact('testimonis'));
    }

    public function testimoniStore(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'peran' => 'nullable|string|max:150',
            'isi' => 'required|string|max:1000',
            'rating' => 'required|integer|min:1|max:5',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $testimoni = Testimoni::create([
            'nama' => $request->nama,
            'peran' => $request->peran,
            'isi' => $request->isi,
            'rating' => (int) $request->rating,
            'gambar' => $request->hasFile('gambar') ? $this->storeImage($request->file('gambar'), 'testimoni') : null,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        Activity::record('testimoni.created', 'Testimoni ditambahkan: '.$testimoni->nama, $testimoni);

        return back()->with('success', 'Testimoni berhasil ditambahkan.');
    }

    public function testimoniUpdate(Request $request, $id)
    {
        $testimoni = Testimoni::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'peran' => 'nullable|string|max:150',
            'isi' => 'required|string|max:1000',
            'rating' => 'required|integer|min:1|max:5',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $data = [
            'nama' => $request->nama,
            'peran' => $request->peran,
            'isi' => $request->isi,
            'rating' => (int) $request->rating,
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) $request->input('urutan', 0),
        ];

        if ($request->hasFile('gambar')) {
            File::delete(public_path('uploads/testimoni/'.$testimoni->gambar));
            $data['gambar'] = $this->storeImage($request->file('gambar'), 'testimoni');
        }

        $testimoni->update($data);
        Activity::record('testimoni.updated', 'Testimoni diperbarui: '.$testimoni->nama, $testimoni);

        return back()->with('success', 'Testimoni diperbarui.');
    }

    public function testimoniDestroy($id)
    {
        $testimoni = Testimoni::findOrFail($id);
        $testimoni->delete();
        Activity::record('testimoni.deleted', 'Testimoni dihapus: '.$testimoni->nama, $testimoni);

        return back()->with('success', 'Testimoni dipindahkan ke sampah.');
    }

    public function leadIndex(Request $request)
    {
        $query = Lead::query();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $search)
                ->orWhere('email', 'like', $search)
                ->orWhere('telepon', 'like', $search));
        }

        $leads = $query->latest()->paginate(15)->appends($request->all());

        return view('admin.leads', compact('leads'));
    }

    public function leadUpdate(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Lead::STATUSES)),
        ]);

        $lead->update($data);
        Activity::record('lead.updated', 'Status lead diperbarui: '.$lead->nama.' → '.$lead->status_label, $lead);

        return back()->with('success', 'Status lead diperbarui.');
    }

    public function leadDestroy($id)
    {
        $lead = Lead::findOrFail($id);
        $lead->delete();
        Activity::record('lead.deleted', 'Lead dihapus: '.$lead->nama, $lead);

        return back()->with('success', 'Lead dipindahkan ke sampah.');
    }

    public function addonIndex(Request $request)
    {
        $query = Addon::query();

        if ($request->filled('search')) {
            $query->where('nama_addon', 'like', '%'.$request->search.'%');
        }

        $addons = $query->latest()->paginate(12)->appends($request->all());

        return view('admin.addon', compact('addons'));
    }

    public function addonStore(Request $request)
    {
        $request->validate([
            'nama_addon' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string|max:1000',
        ]);

        $addon = Addon::create([
            'nama_addon' => $request->nama_addon,
            'kategori' => $request->kategori,
            'harga' => $request->harga,
            'deskripsi' => $request->deskripsi,
            'is_active' => $request->boolean('is_active'),
        ]);

        Activity::record('addon.created', 'Add-on dibuat: '.$addon->nama_addon, $addon);

        return back()->with('success', 'Add-on berhasil ditambahkan.');
    }

    public function addonUpdate(Request $request, $id)
    {
        $addon = Addon::findOrFail($id);

        $request->validate([
            'nama_addon' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string|max:1000',
        ]);

        $addon->update([
            'nama_addon' => $request->nama_addon,
            'kategori' => $request->kategori,
            'harga' => $request->harga,
            'deskripsi' => $request->deskripsi,
            'is_active' => $request->boolean('is_active'),
        ]);

        Activity::record('addon.updated', 'Add-on diperbarui: '.$addon->nama_addon, $addon);

        return back()->with('success', 'Add-on diperbarui.');
    }

    public function addonDestroy($id)
    {
        $addon = Addon::findOrFail($id);
        $addon->delete();
        Activity::record('addon.deleted', 'Add-on dihapus: '.$addon->nama_addon, $addon);

        return back()->with('success', 'Add-on dipindahkan ke sampah.');
    }

    public function usersIndex(Request $request)
    {
        $query = User::withCount('pesanans');

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(fn ($qb) => $qb->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $users = $query->latest()->paginate(15)->appends($request->all());

        return view('admin.users', compact('users'));
    }

    public function usersShow($id)
    {
        $user = User::with(['pesanans' => fn ($q) => $q->latest(), 'pesanans.paket'])->findOrFail($id);

        $totalBelanja = (float) $user->pesanans->sum('total_harga');
        $totalBayar = (float) DB::table('pembayarans')
            ->join('pesanans', 'pesanans.id', '=', 'pembayarans.pesanan_id')
            ->where('pesanans.user_id', $user->id)
            ->where('pembayarans.status', 'verified')
            ->sum('pembayarans.jumlah');

        return view('admin.user_detail', compact('user', 'totalBelanja', 'totalBayar'));
    }

    public function usersUpdateRole(Request $request, $id)
    {
        $request->validate(['role' => 'required|in:admin,staff,finance,customer']);
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa mengubah peran akun sendiri.');
        }

        if ($user->role === 'admin' && $request->role !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu admin aktif.');
        }

        $old = $user->role;
        $user->update(['role' => $request->role]);
        Activity::record('user.role', 'Peran '.$user->name.' diubah dari '.$old.' ke '.$request->role, $user);

        return back()->with('success', 'Peran pengguna diperbarui.');
    }

    public function usersUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'telepon' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:500',
            'status' => 'required|in:active,suspended',
        ]);

        if ($user->id === auth()->id() && $data['status'] === 'suspended') {
            return back()->with('error', 'Anda tidak bisa menangguhkan akun sendiri.');
        }

        $user->update($data);
        Activity::record('user.updated', 'Data pengguna diperbarui: '.$user->name, $user);

        return back()->with('success', 'Data pengguna diperbarui.');
    }

    public function usersDestroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Tidak bisa menghapus admin terakhir.');
        }

        $user->delete();
        Activity::record('user.deleted', 'Pengguna dihapus: '.$user->name, $user);

        return back()->with('success', 'Pengguna dipindahkan ke sampah.');
    }

    public function kalender(Request $request)
    {
        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);
        $month = max(1, min(12, $month));

        $start = now()->setDate($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $pesanans = Pesanan::with(['user', 'paket'])
            ->notCancelled()
            ->whereBetween('tanggal_event', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tanggal_event')
            ->get()
            ->groupBy(fn ($p) => $p->tanggal_event->toDateString());

        $conflicts = $pesanans->filter(fn ($group) => $group->count() > 1);

        return view('admin.kalender', compact('pesanans', 'conflicts', 'month', 'year', 'start'));
    }

    public function media(Request $request)
    {
        $referenced = collect();
        $referenced = $referenced
            ->merge(Paket::withTrashed()->pluck('gambar'))
            ->merge(Galeri::withTrashed()->pluck('gambar'))
            ->merge(Pembayaran::pluck('bukti_transfer'))
            ->filter()
            ->flip();

        $files = collect();
        foreach (['paket', 'galeri', 'bukti'] as $folder) {
            $dir = public_path('uploads/'.$folder);
            if (File::isDirectory($dir)) {
                foreach (File::files($dir) as $file) {
                    if (! $referenced->has($file->getFilename())) {
                        $files->push([
                            'folder' => $folder,
                            'name' => $file->getFilename(),
                            'size' => $file->getSize(),
                            'modified' => $file->getMTime(),
                        ]);
                    }
                }
            }
        }

        return view('admin.media', compact('files'));
    }

    public function mediaDestroy(Request $request)
    {
        $request->validate([
            'folder' => 'required|in:paket,galeri,bukti',
            'name' => 'required|string',
        ]);

        $path = public_path('uploads/'.$request->folder.'/'.basename($request->name));
        if (File::exists($path)) {
            File::delete($path);
            Activity::record('media.deleted', 'File yatim dihapus: '.$request->folder.'/'.$request->name);
        }

        return back()->with('success', 'File dihapus.');
    }

    public function importForm()
    {
        return view('admin.import');
    }

    public function importStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
            'type' => 'nullable|in:paket,addon,kategori',
        ]);

        $type = $request->input('type', 'paket');

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'File tidak bisa dibaca.');
        }

        $header = fgetcsv($handle);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header ?: []);
        $created = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $row = array_combine(array_slice($header, 0, count($row)), $row);
            if (! $row) {
                continue;
            }

            if ($type === 'paket') {
                if (empty($row['nama_paket'])) {
                    continue;
                }

                Paket::create([
                    'nama_paket' => $row['nama_paket'],
                    'kategori' => $row['kategori'] ?? 'Umum',
                    'harga' => (float) ($row['harga'] ?? 0),
                    'deskripsi' => $row['deskripsi'] ?? '',
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $created++;
            } elseif ($type === 'addon') {
                if (empty($row['nama_addon'])) {
                    continue;
                }

                Addon::create([
                    'nama_addon' => $row['nama_addon'],
                    'kategori' => $row['kategori'] ?? 'Umum',
                    'harga' => (float) ($row['harga'] ?? 0),
                    'deskripsi' => $row['deskripsi'] ?? '',
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $created++;
            } elseif ($type === 'kategori') {
                if (empty($row['nama'])) {
                    continue;
                }

                Kategori::create([
                    'nama' => $row['nama'],
                    'urutan' => (int) ($row['urutan'] ?? 0),
                ]);
                $created++;
            }
        }
        fclose($handle);

        Activity::record('import.'.$type, $created.' data '.$type.' diimpor dari CSV');

        return back()->with('success', $created.' data '.$type.' berhasil diimpor.');
    }

    public function backup()
    {
        $path = database_path('database.sqlite');
        abort_unless(File::exists($path), 404, 'Basis data SQLite tidak ditemukan.');

        Activity::record('database.backup', 'Unduh backup basis data');

        return response()->download($path, 'aktivaeo-backup-'.now()->format('Ymd-His').'.sqlite');
    }

    private function storeImage($file, string $folder): string
    {
        $dest = public_path('uploads/'.$folder);
        if (! File::isDirectory($dest)) {
            File::makeDirectory($dest, 0755, true, true);
        }

        $name = time().'_'.Str::random(12).'.'.strtolower($file->getClientOriginalExtension());
        $file->move($dest, $name);

        return $name;
    }
}
