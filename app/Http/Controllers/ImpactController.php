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
            ->orderBy('id')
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
            // Laporan milik proyek draf/nonaktif tidak boleh bocor ke publik.
            ->whereHas('proyek', fn ($query) => $query->whereIn('status', $statuses))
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

        $allocation = $this->allocationSummary();

        return view('impact', compact('projects', 'reports', 'stats', 'allocation'));
    }

    /**
     * Gabungkan alokasi dana konservasi dan karhutla. Sebelumnya seluruh donasi
     * dihitung dengan aturan konservasi, sehingga donasi karhutla tampil
     * seolah tidak memiliki pos operasional relawan.
     *
     * @return array<int, array{label: string, percent: int, amount: int}>
     */
    private function allocationSummary(): array
    {
        $byType = PesananAdopsi::query()
            ->where('pesanan_adopsi.status', 'terkonfirmasi')
            ->join('proyek', 'proyek.id', '=', 'pesanan_adopsi.proyek_id')
            ->selectRaw("coalesce(proyek.tipe_program, 'konservasi') as tipe, sum(pesanan_adopsi.total_bayar) as total")
            ->groupBy('tipe')
            ->pluck('total', 'tipe');

        $merged = [];

        foreach ($byType as $type => $total) {
            foreach (AdoptionPackage::allocation((int) $total, $type === 'karhutla' ? 'karhutla' : null) as $item) {
                $merged[$item['label']] ??= ['label' => $item['label'], 'percent' => $item['percent'], 'amount' => 0];
                $merged[$item['label']]['amount'] += $item['amount'];
            }
        }

        if ($merged === []) {
            return AdoptionPackage::allocation(0);
        }

        $total = array_sum(array_column($merged, 'amount'));

        // Urutkan pos terbesar lebih dulu agar panel alokasi mudah dibaca,
        // bukan mengikuti urutan penggabungan tipe program.
        $allocation = array_values($merged);
        usort($allocation, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        foreach ($allocation as $index => $item) {
            $allocation[$index]['percent'] = $total > 0 ? (int) round($item['amount'] / $total * 100) : 0;
        }

        // Selisih pembulatan dimasukkan ke pos terbesar agar total tetap 100%.
        if ($total > 0 && $allocation !== []) {
            $largest = 0;

            foreach ($allocation as $index => $item) {
                if ($item['amount'] > $allocation[$largest]['amount']) {
                    $largest = $index;
                }
            }

            $diff = 100 - array_sum(array_column($allocation, 'percent'));
            $allocation[$largest]['percent'] += $diff;
        }

        return $allocation;
    }
}
