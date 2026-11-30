@extends('layouts.site')

@section('title', 'Dampak & Dokumentasi')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/pages/impact.css') }}">
@endpush

@section('content')
    <section class="impact-hero">
        <div class="impact-hero-inner">
            <span class="section-label">Transparansi &amp; hasil nyata</span>
            <h1 class="display">Dampak yang bisa <em>dilacak</em> dan diuji.</h1>
            <p class="lead">
                Setiap rupiah donasi tercatat, setiap bibit terpetakan ke kode pohon, dan setiap
                laporan lapangan diverifikasi oleh admin AlamKu.
            </p>
            <div class="impact-stats">
                <div class="impact-stat"><strong>{{ number_format($stats['donatur'], 0, ',', '.') }}</strong><span>donatur</span></div>
                <div class="impact-stat"><strong>Rp {{ number_format($stats['donasi'], 0, ',', '.') }}</strong><span>dana terkumpul</span></div>
                <div class="impact-stat"><strong>{{ number_format($stats['bibit'], 0, ',', '.') }}</strong><span>bibit diadopsi</span></div>
                <div class="impact-stat"><strong>{{ number_format($stats['pohon'], 0, ',', '.') }}</strong><span>pohon terdaftar</span></div>
                <div class="impact-stat"><strong>{{ number_format($stats['laporan'], 0, ',', '.') }}</strong><span>laporan terverifikasi</span></div>
                <div class="impact-stat"><strong>{{ number_format($stats['proyek'], 0, ',', '.') }}</strong><span>program aktif</span></div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <span class="section-label">Program &amp; hasilnya</span>
            <h2 class="display">Proyek konservasi AlamKu</h2>
        </div>
        <div class="project-grid">
            @forelse ($projects as $project)
                <a class="project-card" href="{{ route('program.show', $project) }}">
                    <div class="project-body">
                        <span class="pill {{ $project->is_success ? 'pill-success' : '' }}">
                            {{ $project->is_success ? 'Berhasil' : ucfirst($project->status) }}
                        </span>
                        <h3>{{ $project->judul }}</h3>
                        <p>{{ $project->lokasiHutan?->nama_area_konservasi ?? '-' }} &middot; {{ $project->jenisPohon?->nama_lokal ?? '-' }}</p>
                        <div class="progress" aria-hidden="true">
                            <span style="width: {{ $project->percent }}%;"></span>
                        </div>
                        <small>{{ number_format($project->adopted, 0, ',', '.') }} / {{ number_format($project->kuota_bibit, 0, ',', '.') }} bibit diadopsi &middot; Dana Rp {{ number_format($project->received, 0, ',', '.') }}</small>
                        <dl class="project-facts">
                            <div><dt>Lokasi</dt><dd>{{ $project->lokasiHutan?->kabupaten ?? '-' }}, {{ $project->lokasiHutan?->provinsi ?? '-' }}</dd></div>
                            <div><dt>Kelompok</dt><dd>{{ $project->kelompokTani?->nama_kelompok ?? '-' }}</dd></div>
                            <div><dt>Laporan terverifikasi</dt><dd>{{ $project->laporanLapangan->count() }}</dd></div>
                        </dl>
                    </div>
                </a>
            @empty
                <p>Belum ada program.</p>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <span class="section-label">Kabar dari lapangan</span>
            <h2 class="display">Laporan lapangan terverifikasi</h2>
        </div>
        <div class="impact-reports">
            @forelse ($reports as $report)
                @php $photo = $report->fotoGeotag->first(); @endphp
                <article class="impact-report">
                    @if ($photo && str_starts_with((string) $photo->path, 'http'))
                        <img src="{{ $photo->path }}" alt="Dokumentasi {{ $report->judul }}" loading="lazy">
                    @endif
                    <div class="impact-report-body">
                        <span class="section-label">{{ $report->proyek?->judul ?? 'Proyek AlamKu' }}</span>
                        <h3>{{ $report->judul }}</h3>
                        <p>{{ $report->deskripsi }}</p>
                        <div class="impact-report-meta">
                            <span>{{ $report->pohon?->kode_pohon ? 'Pohon: '.$report->pohon->kode_pohon : 'Area proyek' }}</span>
                            <span>Kondisi: {{ \Illuminate\Support\Str::headline($report->kondisi) }}</span>
                            <span>{{ $report->tanggal_laporan?->translatedFormat('d M Y') ?? '-' }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <p>Belum ada laporan lapangan yang terverifikasi.</p>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <span class="section-label">Ke mana dana mengalir</span>
            <h2 class="display">Transparansi distribusi dana</h2>
        </div>
        <ul class="impact-alloc">
            @foreach ($allocation as $item)
                <li>
                    <span>{{ $item['label'] }}</span>
                    <strong>{{ $item['percent'] }}%</strong>
                    <em>Rp {{ number_format($item['amount'], 0, ',', '.') }}</em>
                </li>
            @endforeach
        </ul>
        <p class="impact-note">
            Distribusi mengikuti kebijakan transparansi AlamKu. Detail per proyek tersedia di halaman program.
        </p>
    </section>
@endsection