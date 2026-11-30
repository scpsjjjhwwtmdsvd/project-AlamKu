<?php

namespace App\Http\Controllers;

use App\Models\LaporanLapangan;
use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Support\AdoptionPackage;
use Illuminate\View\View;

class ImpactController extends Controller
{
    public function index(): View
    {
        $statuses = ['aktif', 'penuh', 'selesai'];

        $projects = Proyek::query()
            ->with([
                'lokasiHutan',
                'kelompokTani',
                'jenisPohon',
                'laporanLapangan' => fn ($query) => $query->where('status', 'terverifikasi'),
            ])
            ->whereIn('status', $statuses)
            ->orderBy('judul')
            ->get();

        foreach ($projects as $project) {
            $project->setAttribute('adopted', (int) $project->bibit_dipesan);
            $project->setAttribute('percent', $project->kuota_bibit > 0
                ? min(100, (int) round($project->bibit_dipesan / $project->kuota_bibit * 100))
                : 0);
            $project->setAttribute('received', (int) PesananAdopsi::query()
                ->where('proyek_id', $project->id)
                ->where('status', 'terkonfirmasi')
                ->sum('total_bayar'));
            $project->setAttribute('is_success', in_array($project->status, ['penuh', 'selesai'], true) && $project->bibit_dipesan > 0);
        }

        $reports = LaporanLapangan::query()
            ->with(['proyek', 'pohon', 'fotoGeotag'])
            ->where('status', 'terverifikasi')
            ->orderByDesc('tanggal_laporan')
            ->get();

        $stats = [
            'donatur' => PesananAdopsi::query()->where('status', 'terkonfirmasi')->distinct('donatur_id')->count('donatur_id'),
            'donasi' => (int) PesananAdopsi::query()->where('status', 'terkonfirmasi')->sum('total_bayar'),
            'bibit' => (int) PesananAdopsi::query()->where('status', 'terkonfirmasi')->sum('jumlah_bibit'),
            'pohon' => Pohon::query()->count(),
            'laporan' => $reports->count(),
            'proyek' => $projects->count(),
        ];

        $allocation = AdoptionPackage::allocation($stats['donasi']);

        return view('impact', compact('projects', 'reports', 'stats', 'allocation'));
    }
}
