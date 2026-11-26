<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Galeri;
use App\Models\Lead;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TrashController extends Controller
{
    public function index()
    {
        $data = [
            'pesanans' => Pesanan::onlyTrashed()->with('user')->latest('deleted_at')->get(),
            'pakets' => Paket::onlyTrashed()->latest('deleted_at')->get(),
            'galeris' => Galeri::onlyTrashed()->latest('deleted_at')->get(),
            'addons' => Addon::onlyTrashed()->latest('deleted_at')->get(),
            'leads' => Lead::onlyTrashed()->latest('deleted_at')->get(),
            'users' => User::onlyTrashed()->latest('deleted_at')->get(),
        ];

        return view('admin.trash', $data);
    }

    public function restore(Request $request)
    {
        $request->validate([
            'type' => 'required|in:pesanan,paket,galeri,addon,lead,user',
            'id' => 'required|integer',
        ]);

        $model = $this->model($request->type)::onlyTrashed()->findOrFail($request->id);
        $model->restore();

        Activity::record('trash.restore', 'Memulihkan '.$request->type.' #'.$request->id);

        return back()->with('success', 'Data dipulihkan.');
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'type' => 'required|in:pesanan,paket,galeri,addon,lead,user',
            'id' => 'required|integer',
        ]);

        $model = $this->model($request->type)::onlyTrashed()->findOrFail($request->id);

        if ($request->type === 'paket') {
            if (Pesanan::withTrashed()->where('paket_id', $model->id)->exists()) {
                return back()->with('error', 'Paket masih dipakai pesanan (termasuk yang di sampah). Pulihkan pesanan dulu.');
            }
            File::delete(public_path('uploads/paket/'.$model->getRawOriginal('gambar')));
        }

        if ($request->type === 'galeri') {
            File::delete(public_path('uploads/galeri/'.$model->gambar));
        }

        if ($request->type === 'user') {
            if (Pesanan::withTrashed()->where('user_id', $model->id)->exists()) {
                return back()->with('error', 'Pengguna masih memiliki pesanan. Hapus permanen pesanan dulu.');
            }
        }

        if ($request->type === 'addon') {
            $used = DB::table('pesanan_addons')->where('addon_id', $model->id)->exists();
            if ($used) {
                return back()->with('error', 'Add-on masih terhubung ke pesanan.');
            }
        }

        if ($request->type === 'pesanan') {
            $model->pembayarans()->get()->each(function ($pembayaran) {
                File::delete(public_path('uploads/bukti/'.$pembayaran->bukti_transfer));
            });
        }

        $model->forceDelete();
        Activity::record('trash.deleted', 'Hapus permanen '.$request->type.' #'.$request->id);

        return back()->with('success', 'Data dihapus permanen.');
    }

    private function model(string $type): string
    {
        return match ($type) {
            'pesanan' => Pesanan::class,
            'paket' => Paket::class,
            'galeri' => Galeri::class,
            'addon' => Addon::class,
            'lead' => Lead::class,
            'user' => User::class,
        };
    }
}
