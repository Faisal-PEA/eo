<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Kategori;
use App\Models\Paket;
use Illuminate\Http\Request;

class PaketController extends Controller
{
    public function index(Request $request)
    {
        $query = Paket::active()->ordered();

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $pakets = $query->get();
        $kategoris = Kategori::ordered()->pluck('nama');

        if ($kategoris->isEmpty()) {
            $kategoris = Paket::active()->distinct()->orderBy('kategori')->pluck('kategori');
        }

        return view('paket.index', compact('pakets', 'kategoris'));
    }

    public function show($id)
    {
        $paket = Paket::active()->findOrFail($id);
        $addons = Addon::active()->orderBy('nama_addon')->get();

        return view('paket.show', compact('paket', 'addons'));
    }
}
