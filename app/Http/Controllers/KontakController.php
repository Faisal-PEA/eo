<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;

class KontakController extends Controller
{
    public function index()
    {
        return view('kontak.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'email' => 'required|email|max:255',
            'telepon' => 'required|string|max:30',
            'jenis_acara' => 'nullable|string|max:100',
            'tanggal_acara' => 'nullable|date|after_or_equal:today',
            'anggaran' => 'nullable|string|max:100',
            'pesan' => 'required|string|max:2000',
        ]);

        Lead::create(array_merge($data, [
            'status' => 'baru',
            'sumber' => 'form_kontak',
        ]));

        return back()->with('success', 'Pertanyaan Anda terkirim. Tim kami akan segera menghubungi Anda.');
    }
}
