<?php

namespace App\Http\Controllers;

use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Support\AdoptionPackage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $projects = Proyek::query()
            ->with(['lokasiHutan', 'kelompokTani', 'jenisPohon'])
            ->whereIn('status', ['aktif', 'penuh'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    // Kolom yang dijanjikan placeholder pencarian: nama program,
                    // jenis pohon, dan lokasi. Sebelumnya hanya judul/deskripsi
                    // yang dicari, sehingga "mahoni" atau "Bandung" nihil hasil.
                    $like = '%'.$search.'%';

                    $query->where('judul', 'like', $like)
                        ->orWhere('deskripsi', 'like', $like)
                        ->orWhere('target_ekologi', 'like', $like)
                        ->orWhereHas('jenisPohon', fn ($query) => $query
                            ->where('nama_lokal', 'like', $like)
                            ->orWhere('nama_ilmiah', 'like', $like))
                        ->orWhereHas('lokasiHutan', fn ($query) => $query
                            ->where('nama_area_konservasi', 'like', $like)
                            ->orWhere('kabupaten', 'like', $like)
                            ->orWhere('provinsi', 'like', $like))
                        ->orWhereHas('kelompokTani', fn ($query) => $query->where('nama_kelompok', 'like', $like));
                });
            })
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        $stats = [
            'projects' => Proyek::query()->whereIn('status', ['aktif', 'penuh'])->count(),
            'kuota' => (int) Proyek::query()->whereIn('status', ['aktif', 'penuh'])->sum('kuota_bibit'),
            'adopsi' => (int) Proyek::query()->whereIn('status', ['aktif', 'penuh'])->sum('bibit_dipesan'),
            'donatur' => PesananAdopsi::query()->where('status', 'terkonfirmasi')->count(),
        ];

        return view('program.index', compact('projects', 'stats', 'search'));
    }

    public function show(Request $request, Proyek $proyek): View
    {
        // Proyek selesai tetap boleh dilihat sebagai bukti hasil, tetapi
        // draf/nonaktif tidak boleh tampil di halaman publik.
        abort_unless(in_array($proyek->status, ['aktif', 'penuh', 'selesai'], true), 404);

        $proyek->load(['lokasiHutan', 'kelompokTani', 'jenisPohon']);

        $remaining = max(0, (int) $proyek->kuota_bibit - (int) $proyek->bibit_dipesan);
        $percent = (int) $proyek->kuota_bibit > 0
            ? min(100, (int) round(($proyek->bibit_dipesan / $proyek->kuota_bibit) * 100))
            : 0;

        $trees = Pohon::query()->where('proyek_id', $proyek->id)->count();

        // Halaman publik hanya boleh menghitung laporan yang sudah diverifikasi,
        // bukan draf milik mitra.
        $reports = $proyek->laporanLapangan()->where('status', 'terverifikasi')->count();

        $myOrder = null;

        if ($request->user()?->role === 'donatur') {
            $myOrder = PesananAdopsi::query()
                ->where('donatur_id', $request->user()->id)
                ->where('proyek_id', $proyek->id)
                ->latest('id')
                ->first();
        }

        $related = Proyek::query()
            ->with(['lokasiHutan', 'jenisPohon'])
            ->whereIn('status', ['aktif', 'penuh'])
            ->whereKeyNot($proyek->id)
            ->latest('id')
            ->take(3)
            ->get();

        $packages = AdoptionPackage::allForProject($proyek);

        $isKarhutla = $proyek->tipe_program === 'karhutla';
        $allocType = $isKarhutla ? 'karhutla' : null;

        foreach ($packages as $key => $package) {
            $packages[$key]['available'] = $package['trees'] <= $remaining;
        }

        $availablePackages = array_filter($packages, static fn (array $package): bool => $package['available']);
        // Proyek selesai tetap tayang sebagai bukti hasil, tetapi tidak lagi
        // menerima adopsi.
        $isClosed = $proyek->status === 'selesai';
        // Konservasi hanya bisa diadopsi saat aktif. Kampanye karhutla tetap
        // menerima donasi operasional meski kuota bibitnya sudah penuh.
        $canAdopt = ! $isClosed
            && in_array($proyek->status, ['aktif', 'penuh'], true)
            && ($isKarhutla || $availablePackages !== []);
        $defaultPackage = $availablePackages === []
            ? $packages['starter']
            : reset($availablePackages);

        $selectedPackage = (string) old('paket', $defaultPackage['key']);

        if (! isset($packages[$selectedPackage]) || ! $packages[$selectedPackage]['available']) {
            $selectedPackage = $defaultPackage['key'];
        }

        $adoptData = [
            'packages' => array_values($packages),
            'allocations' => AdoptionPackage::allocationRules($allocType),
            'default' => $defaultPackage['key'],
            'remaining' => $remaining,
            'max_quantity' => 10,
            'min_transaction' => AdoptionPackage::MINIMUM_TRANSACTION,
            'type' => $allocType,
            'karhutla' => $isKarhutla,
        ];

        return view('program.show', compact(
            'proyek',
            'remaining',
            'percent',
            'trees',
            'reports',
            'myOrder',
            'related',
            'packages',
            'isKarhutla',
            'allocType',
            'canAdopt',
            'isClosed',
            'selectedPackage',
            'adoptData',
        ));
    }
}
