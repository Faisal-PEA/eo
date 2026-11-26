<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PembayaranAdminController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KalenderPublikController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/paket', [PaketController::class, 'index'])->middleware('customer')->name('paket.index');
Route::get('/paket/{id}', [PaketController::class, 'show'])->middleware('customer')->name('paket.show')->whereNumber('id');
Route::get('/galeri', [GaleriController::class, 'index'])->name('galeri.index');
Route::get('/kalender', [KalenderPublikController::class, 'index'])->name('kalender.index');
Route::get('/kontak', [KontakController::class, 'index'])->name('kontak');
Route::post('/kontak', [KontakController::class, 'store'])->name('kontak.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::post('/midtrans/callback', [PaymentGatewayController::class, 'callback'])->name('midtrans.callback');

Route::middleware(['auth', 'role', 'customer'])->group(function () {
    Route::get('/dashboard', [PesananController::class, 'index'])->name('dashboard');

    Route::get('/pesanan/buat/{paket_id}', [PesananController::class, 'create'])->name('pesanan.create')->whereNumber('paket_id');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    Route::get('/pesanan/{id}/invoice', [PesananController::class, 'invoice'])->name('pesanan.invoice')->whereNumber('id');
    Route::get('/pesanan/{id}', [PesananController::class, 'show'])->name('pesanan.show')->whereNumber('id');
    Route::get('/pesanan/{id}/edit', [PesananController::class, 'edit'])->name('pesanan.edit')->whereNumber('id');
    Route::put('/pesanan/{id}', [PesananController::class, 'update'])->name('pesanan.update')->whereNumber('id');
    Route::delete('/pesanan/{id}', [PesananController::class, 'destroy'])->name('pesanan.destroy')->whereNumber('id');

    Route::post('/pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
    Route::post('/midtrans/token/{pesanan_id}', [PaymentGatewayController::class, 'getSnapToken'])->name('midtrans.token')->whereNumber('pesanan_id');
    Route::post('/midtrans/finish/{pesanan_id}', [PaymentGatewayController::class, 'finishPayment'])->name('midtrans.finish')->whereNumber('pesanan_id');
});

Route::middleware(['auth', 'role:admin,staff,finance'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/pesanan', [AdminController::class, 'pesananIndex'])->name('pesanan.index');
    Route::get('/pesanan/export', [AdminController::class, 'pesananExport'])->name('pesanan.export');
    Route::get('/pesanan/{id}', [AdminController::class, 'pesananDetail'])->name('pesanan.detail')->whereNumber('id');
    Route::get('/pesanan/{id}/invoice', [AdminController::class, 'pesananInvoice'])->name('pesanan.invoice')->whereNumber('id');
    Route::put('/pesanan/{id}/status', [AdminController::class, 'updateStatusPesanan'])->name('pesanan.updateStatus')->whereNumber('id');
    Route::get('/kalender', [AdminController::class, 'kalender'])->name('kalender');

    Route::middleware('role:admin,finance')->group(function () {
        Route::get('/pembayaran', [PembayaranAdminController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/export', [PembayaranAdminController::class, 'export'])->name('pembayaran.export');
        Route::post('/pembayaran/manual', [PembayaranAdminController::class, 'storeManual'])->name('pembayaran.manual');
        Route::post('/pembayaran/{id}/verifikasi', [PembayaranAdminController::class, 'verify'])->name('pembayaran.verifikasi')->whereNumber('id');
        Route::post('/pembayaran/{id}/void', [PembayaranAdminController::class, 'void'])->name('pembayaran.void')->whereNumber('id');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');
        Route::get('/laporan/pembayaran/export', [LaporanController::class, 'exportPembayaran'])->name('laporan.pembayaran.export');
        Route::get('/laporan/pembayaran/export/pdf', [LaporanController::class, 'exportPembayaranPdf'])->name('laporan.pembayaran.export.pdf');
    });

    Route::middleware('role:admin,staff')->group(function () {
        Route::get('/pesanan/{id}/edit', [AdminController::class, 'pesananEdit'])->name('pesanan.edit')->whereNumber('id');
        Route::put('/pesanan/{id}', [AdminController::class, 'pesananUpdate'])->name('pesanan.update')->whereNumber('id');
        Route::post('/pesanan/bulk-status', [AdminController::class, 'bulkStatus'])->name('pesanan.bulkStatus');

        Route::get('/paket', [AdminController::class, 'paketIndex'])->name('paket.index');
        Route::post('/paket', [AdminController::class, 'paketStore'])->name('paket.store');
        Route::put('/paket/{id}', [AdminController::class, 'paketUpdate'])->name('paket.update')->whereNumber('id');
        Route::delete('/paket/{id}', [AdminController::class, 'paketDestroy'])->name('paket.destroy')->whereNumber('id');

        Route::get('/galeri', [AdminController::class, 'galeriIndex'])->name('galeri.index');
        Route::post('/galeri', [AdminController::class, 'galeriStore'])->name('galeri.store');
        Route::put('/galeri/{id}', [AdminController::class, 'galeriUpdate'])->name('galeri.update')->whereNumber('id');
        Route::delete('/galeri/{id}', [AdminController::class, 'galeriDestroy'])->name('galeri.destroy')->whereNumber('id');

        Route::get('/testimoni', [AdminController::class, 'testimoniIndex'])->name('testimoni.index');
        Route::post('/testimoni', [AdminController::class, 'testimoniStore'])->name('testimoni.store');
        Route::put('/testimoni/{id}', [AdminController::class, 'testimoniUpdate'])->name('testimoni.update')->whereNumber('id');
        Route::delete('/testimoni/{id}', [AdminController::class, 'testimoniDestroy'])->name('testimoni.destroy')->whereNumber('id');

        Route::get('/leads', [AdminController::class, 'leadIndex'])->name('leads.index');
        Route::put('/leads/{id}', [AdminController::class, 'leadUpdate'])->name('leads.update')->whereNumber('id');
        Route::delete('/leads/{id}', [AdminController::class, 'leadDestroy'])->name('leads.destroy')->whereNumber('id');

        Route::get('/addon', [AdminController::class, 'addonIndex'])->name('addon.index');
        Route::post('/addon', [AdminController::class, 'addonStore'])->name('addon.store');
        Route::put('/addon/{id}', [AdminController::class, 'addonUpdate'])->name('addon.update')->whereNumber('id');
        Route::delete('/addon/{id}', [AdminController::class, 'addonDestroy'])->name('addon.destroy')->whereNumber('id');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [AdminController::class, 'usersIndex'])->name('users.index');
        Route::get('/users/{id}', [AdminController::class, 'usersShow'])->name('users.show')->whereNumber('id');
        Route::put('/users/{id}', [AdminController::class, 'usersUpdate'])->name('users.update')->whereNumber('id');
        Route::put('/users/{id}/role', [AdminController::class, 'usersUpdateRole'])->name('users.updateRole')->whereNumber('id');
        Route::delete('/users/{id}', [AdminController::class, 'usersDestroy'])->name('users.destroy')->whereNumber('id');

        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{id}', [KategoriController::class, 'update'])->name('kategori.update')->whereNumber('id');
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy'])->name('kategori.destroy')->whereNumber('id');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');

        Route::get('/trash', [TrashController::class, 'index'])->name('trash');
        Route::post('/trash/restore', [TrashController::class, 'restore'])->name('trash.restore');
        Route::delete('/trash', [TrashController::class, 'destroy'])->name('trash.destroy');

        Route::get('/import', [AdminController::class, 'importForm'])->name('import');
        Route::post('/import', [AdminController::class, 'importStore'])->name('import.store');

        Route::get('/media', [AdminController::class, 'media'])->name('media');
        Route::delete('/media', [AdminController::class, 'mediaDestroy'])->name('media.destroy');

        Route::get('/backup', [AdminController::class, 'backup'])->name('backup');
    });
});
