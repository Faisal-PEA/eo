<?php

namespace App\Http\Controllers;

use App\Models\Galeri;
use Illuminate\Http\Request;

class GaleriController extends Controller
{
    public function index(Request $request)
    {
        $query = Galeri::active()->ordered();

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $galeris = $query->get();
        $kategoris = Galeri::active()->distinct()->orderBy('kategori')->pluck('kategori');

        return view('galeri.index', compact('galeris', 'kategoris'));
    }
}
