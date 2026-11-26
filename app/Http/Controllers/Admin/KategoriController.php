<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Paket;
use App\Support\Activity;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index()
    {
        $kategoris = Kategori::ordered()
            ->withCount(['pakets as paket_count' => fn ($q) => $q->withTrashed()])
            ->get();

        return view('admin.kategori', compact('kategoris'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100|unique:kategoris,nama',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $kategori = Kategori::create([
            'nama' => $data['nama'],
            'urutan' => (int) ($data['urutan'] ?? 0),
        ]);

        Activity::record('category.created', 'Kategori dibuat: '.$kategori->nama, $kategori);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);

        $data = $request->validate([
            'nama' => 'required|string|max:100|unique:kategoris,nama,'.$kategori->id,
            'urutan' => 'nullable|integer|min:0',
        ]);

        $old = $kategori->nama;
        $kategori->update([
            'nama' => $data['nama'],
            'urutan' => (int) ($data['urutan'] ?? 0),
        ]);

        if ($old !== $data['nama']) {
            Paket::withTrashed()->where('kategori', $old)->update(['kategori' => $data['nama']]);
        }

        Activity::record('category.updated', 'Kategori diperbarui: '.$kategori->nama, $kategori);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy($id)
    {
        $kategori = Kategori::findOrFail($id);

        if (Paket::withTrashed()->where('kategori', $kategori->nama)->exists()) {
            return back()->with('error', 'Kategori masih dipakai paket. Pindahkan paket terlebih dahulu.');
        }

        $kategori->delete();
        Activity::record('category.deleted', 'Kategori dihapus: '.$kategori->nama);

        return back()->with('success', 'Kategori dihapus.');
    }
}
