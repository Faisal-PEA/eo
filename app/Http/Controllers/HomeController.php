<?php

namespace App\Http\Controllers;

use App\Models\Galeri;
use App\Models\Paket;

class HomeController extends Controller
{
    public function index()
    {
        $pakets = Paket::active()->ordered()->take(4)->get();
        $galeris = Galeri::active()->ordered()->take(6)->get();

        return view('home', compact('pakets', 'galeris'));
    }
}
