<?php

namespace App\Http\Controllers;

use App\Models\LaporanLapangan;
use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $stats = [
            ['value' => Proyek::query()->whereIn('status', ['aktif', 'penuh'])->count(), 'label' => 'Program konservasi'],
            ['value' => Pohon::count(), 'label' => 'Pohon terdaftar'],
            // Hanya pesanan yang benar-benar terkonfirmasi, bukan keranjang
            // menunggu bayar atau pesanan batal.
            ['value' => PesananAdopsi::query()->where('status', 'terkonfirmasi')->count(), 'label' => 'Adopsi pohon'],
            // Laporan draf milik mitra tidak boleh dihitung di beranda publik.
            ['value' => LaporanLapangan::query()
                ->where('status', 'terverifikasi')
                ->whereHas('proyek', fn ($query) => $query->whereIn('status', ['aktif', 'penuh', 'selesai']))
                ->count(), 'label' => 'Laporan terverifikasi'],
        ];

        $projects = Proyek::query()
            ->with(['lokasiHutan', 'jenisPohon'])
            ->whereIn('status', ['aktif', 'penuh'])
            ->where('tipe_program', '!=', 'karhutla')
            ->latest('id')
            ->take(3)
            ->get();

        $karhutlaProjects = Proyek::query()
            ->with(['lokasiHutan', 'jenisPohon'])
            ->whereIn('status', ['aktif', 'penuh'])
            ->where('tipe_program', 'karhutla')
            ->latest('id')
            ->get();

        $totalKuota = (int) Proyek::query()->whereIn('status', ['aktif', 'penuh'])->sum('kuota_bibit');
        $totalAdopsi = (int) Proyek::query()->whereIn('status', ['aktif', 'penuh'])->sum('bibit_dipesan');
        $activeProjects = Proyek::query()->where('status', 'aktif')->count();

        return view('home', compact('stats', 'projects', 'karhutlaProjects', 'totalKuota', 'totalAdopsi', 'activeProjects'));
    }
}
