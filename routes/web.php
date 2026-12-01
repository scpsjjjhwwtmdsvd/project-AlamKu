<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlokasiDanaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonaturController;
use App\Http\Controllers\FotoGeotagController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\JenisPohonController;
use App\Http\Controllers\KelompokTaniController;
use App\Http\Controllers\LaporanLapanganController;
use App\Http\Controllers\LogPerubahanController;
use App\Http\Controllers\LokasiHutanController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PesananAdopsiController;
use App\Http\Controllers\PohonController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProyekController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
Route::get('/program/{proyek}', [ProgramController::class, 'show'])->name('program.show');
Route::get('/dampak', [ImpactController::class, 'index'])->name('impact');

// Halaman masuk/daftar menangani redirect sendiri lewat controller
// (pengguna yang sudah login diarahkan ke dasbornya, bukan ke beranda).
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');

// Rate limit mencegah brute force kata sandi dan spam pendaftaran.
Route::post('/masuk', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.attempt');

Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');

Route::post('/daftar', [AuthController::class, 'register'])
    ->middleware('throttle:3,1')
    ->name('register.store');

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:donatur'])->group(function (): void {
    Route::prefix('akun')->name('akun.')->group(function (): void {
        Route::get('/', [DonaturController::class, 'dashboard'])->name('dashboard');
        Route::get('/adopsi', [DonaturController::class, 'adoptions'])->name('adoptions');
        Route::get('/adopsi/{id}', [DonaturController::class, 'showAdoption'])->whereNumber('id')->name('adoptions.show');
        Route::get('/profil', [DonaturController::class, 'profile'])->name('profile');
        Route::put('/profil', [DonaturController::class, 'updateProfile'])->name('profile.update');
    });

    Route::post('/program/{proyek}/adopsi', [DonaturController::class, 'storeAdoption'])->name('program.adopt');
});

Route::middleware(['auth', 'role:mitra'])->prefix('mitra')->name('mitra.')->group(function (): void {
    Route::get('/', [MitraController::class, 'dashboard'])->name('dashboard');
    Route::get('/proyek', [MitraController::class, 'projects'])->name('projects');
    Route::get('/proyek/baru', [MitraController::class, 'createProject'])->name('projects.create');
    Route::post('/proyek', [MitraController::class, 'storeProject'])->name('projects.store');
    Route::get('/proyek/{proyek}', [MitraController::class, 'showProject'])->whereNumber('proyek')->name('projects.show');
    Route::put('/proyek/{proyek}/status', [MitraController::class, 'updateProjectStatus'])->whereNumber('proyek')->name('projects.status');
    Route::get('/pohon', [MitraController::class, 'trees'])->name('trees');
    Route::put('/pohon/{pohon}/status', [MitraController::class, 'updateTreeStatus'])->whereNumber('pohon')->name('trees.status');
    Route::get('/laporan', [MitraController::class, 'reports'])->name('reports');
    Route::get('/laporan/baru', [MitraController::class, 'createReport'])->name('reports.create');
    Route::post('/laporan', [MitraController::class, 'storeReport'])->name('reports.store');
    Route::get('/laporan/{laporan}/edit', [MitraController::class, 'editReport'])->whereNumber('laporan')->name('reports.edit');
    Route::put('/laporan/{laporan}', [MitraController::class, 'updateReport'])->whereNumber('laporan')->name('reports.update');
    Route::get('/profil', [MitraController::class, 'profile'])->name('profile');
    Route::put('/profil', [MitraController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');

    Route::resource('kelompok-tani', KelompokTaniController::class);
    Route::resource('lokasi-hutan', LokasiHutanController::class);
    Route::resource('jenis-pohon', JenisPohonController::class);
    Route::resource('proyek', ProyekController::class);
    Route::resource('alokasi-dana', AlokasiDanaController::class);
    Route::resource('pesanan-adopsi', PesananAdopsiController::class);
    Route::resource('pohon', PohonController::class);
    Route::resource('pembayaran', PembayaranController::class);
    Route::resource('laporan-lapangan', LaporanLapanganController::class);
    Route::resource('foto-geotag', FotoGeotagController::class);
    Route::resource('log-perubahan', LogPerubahanController::class);
});
