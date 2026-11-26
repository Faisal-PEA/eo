<?php

namespace App\Http\Controllers;

use App\Models\Galeri;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\Testimoni;

class HomeController extends Controller
{
    public function index()
    {
        $pakets = Paket::active()->ordered()->take(4)->get();
        $galeris = Galeri::active()->ordered()->take(6)->get();
        $testimonis = Testimoni::active()->ordered()->take(3)->get();

        $done = Pesanan::where('status', 'done');
        $stats = [
            'events' => (clone $done)->count(),
            'guests' => (int) (clone $done)->sum('jumlah_tamu'),
            'clients' => (clone $done)->distinct()->count('user_id'),
        ];

        return view('home', compact('pakets', 'galeris', 'testimonis', 'stats'));
    }
}
