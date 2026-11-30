@extends('layouts.site')

@section('title', 'Dampak & Dokumentasi')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/pages/impact.css') }}">
@endpush

@section('content')
    @php
        $projectImages = [
            'https://images.unsplash.com/photo-1448375240586-882707db888b?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1511497584788-876760111969?auto=format&fit=crop&w=1200&q=80',
        ];
    @endphp

    <section class="impact-hero" data-nav-hero>
        <img
            class="impact-hero-bg"
            src="https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=2200&q=80"
            alt="Hutan hijau dengan cahaya pagi"
            fetchpriority="high"
        >
        <div class="impact-hero-inner">
            <span class="impact-eyebrow">Transparansi &amp; hasil nyata</span>
            <h1 class="display">Dampak yang bisa <em>dilacak</em> dan diuji.</h1>
            <p>
                Setiap rupiah donasi tercatat, setiap bibit terpetakan ke kode pohon, dan setiap
                laporan lapangan diverifikasi oleh admin AlamKu.
            </p>
        </div>
    </section>

    <section class="stats-strip impact-stats" aria-label="Ringkasan dampak">
        <div class="stat">
            <strong>Rp {{ number_format($stats['donasi'], 0, ',', '.') }}</strong>
            <span>Dana terkumpul</span>
        </div>
        <div class="stat">
            <strong>{{ number_format($stats['bibit'], 0, ',', '.') }}</strong>
            <span>Bibit diadopsi</span>
        </div>
        <div class="stat">
            <strong>{{ number_format($stats['pohon'], 0, ',', '.') }}</strong>
            <span>Pohon ber-kode</span>
        </div>
        <div class="stat">
            <strong>{{ number_format($stats['donatur'], 0, ',', '.') }}</strong>
            <span>Donatur</span>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <span class="section-label">Program &amp; hasilnya</span>
                <h2 class="display">Proyek yang <em>berjalan</em>.</h2>
            </div>
            <p>
                {{ number_format($stats['proyek'], 0, ',', '.') }} program konservasi dan pemulihan hutan.
                Status berhasil diberikan hanya bila kuota bibit terpenuhi.
            </p>
        </div>

        <div class="project-grid">
            @forelse ($projects as $project)
                <a class="project-card" href="{{ route('program.show', $project) }}">
                    <div class="project-media">
                        <img
                            src="{{ $projectImages[$loop->index % count($projectImages)] }}"
                            alt=""
                            loading="lazy"
                        >
                    </div>
                    <div class="project-body">
                        <span class="pill {{ $project->is_success ? 'pill-success' : '' }}">
                            {{ $project->is_success ? 'Berhasil' : ucfirst($project->status) }}
                        </span>
                        <h3>{{ $project->judul }}</h3>
                        <p>
                            {{ $project->lokasiHutan?->nama_area_konservasi ?? 'Lokasi belum diisi' }}
                            &middot; {{ $project->jenisPohon?->nama_lokal ?? 'Jenis pohon belum diisi' }}
                            &middot; {{ $project->kelompokTani?->nama_kelompok ?? 'Kelompok tani belum diisi' }}
                        </p>
                        <div class="progress" aria-hidden="true">
                            <span @style(['width: ' . $project->percent . '%'])></span>
                        </div>
                        <small>
                            {{ number_format($project->adopted, 0, ',', '.') }} / {{ number_format($project->kuota_bibit, 0, ',', '.') }} bibit diadopsi
                            &middot; dana Rp {{ number_format($project->received, 0, ',', '.') }}
                            &middot; {{ $project->laporanLapangan->count() }} laporan
                        </small>
                    </div>
                </a>
            @empty
                <div class="panel empty-state">
                    <strong>Belum ada program yang tayang.</strong>
                    <span>Program akan muncul di sini setelah aktif.</span>
                </div>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <span class="section-label">Kabar dari lapangan</span>
                <h2 class="display">Laporan yang sudah <em>diverifikasi</em>.</h2>
            </div>
            <p>
                {{ number_format($stats['laporan'], 0, ',', '.') }} laporan lolos pemeriksaan admin.
                Laporan draf tidak ditampilkan sampai buktinya lengkap.
            </p>
        </div>

        <div class="report-grid">
            @forelse ($reports as $report)
                @php
                    $photo = $report->fotoGeotag->first();
                    // Foto hasil unggahan admin disimpan sebagai path relatif
                    // (uploads/...), bukan URL absolut. Sebelumnya foto seperti
                    // ini tidak pernah tampil di halaman publik.
                    $photoUrl = $photo?->path
                        ? (\Illuminate\Support\Str::startsWith($photo->path, ['http://', 'https://', '//'])
                            ? $photo->path
                            : asset($photo->path))
                        : null;
                @endphp
                <article class="report-card">
                    @if ($photoUrl)
                        <div class="report-media">
                            <img src="{{ $photoUrl }}" alt="Dokumentasi {{ $report->judul }}" loading="lazy">
                        </div>
                    @endif
                    <div class="report-body">
                        <span class="section-label">{{ $report->proyek?->judul ?? 'Proyek AlamKu' }}</span>
                        <h3>{{ $report->judul }}</h3>
                        <p>{{ $report->deskripsi }}</p>
                        <div class="report-meta">
                            <span>{{ $report->pohon?->kode_pohon ? 'Pohon: '.$report->pohon->kode_pohon : 'Area proyek' }}</span>
                            <span>Kondisi: {{ \Illuminate\Support\Str::headline($report->kondisi) }}</span>
                            <span>{{ $report->tanggal_laporan?->translatedFormat('d M Y') ?? '-' }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="panel empty-state">
                    <strong>Belum ada laporan terverifikasi.</strong>
                    <span>Laporan lapangan akan tampil setelah mitra mengirim dan admin memverifikasi.</span>
                </div>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <span class="section-label">Ke mana dana mengalir</span>
                <h2 class="display">Transparansi <em>distribusi dana</em>.</h2>
            </div>
            <p>
                Persentase di bawah dihitung dari total donasi terkonfirmasi, sehingga terlihat
                langsung nilai rupiah tiap pos.
            </p>
        </div>

        <div class="alloc-panel">
            <ul class="impact-alloc">
                @foreach ($allocation as $item)
                    <li>
                        <span>{{ $item['label'] }}</span>
                        <strong>{{ $item['percent'] }}%</strong>
                        <em>Rp {{ number_format($item['amount'], 0, ',', '.') }}</em>
                    </li>
                @endforeach
            </ul>
            <aside class="alloc-aside">
                <strong>Catatan</strong>
                <p>
                    Program karhutla memakai profil alokasi berbeda karena mencakup pos
                    operasional relawan: konsumsi, air, tenaga kerja, dan transportasi.
                    Rinciannya tampil di halaman program dan kuitansi donasi.
                </p>
                <a class="btn btn-ghost" href="{{ route('program.index') }}">Lihat program</a>
            </aside>
        </div>
    </section>

    <section class="cta-band">
        <div>
            <h2 class="display">Ikuti jejak <em>setiap pohon</em>.</h2>
        </div>
        <a class="btn btn-light btn-lg" href="{{ route('program.index') }}">Jelajahi program</a>
    </section>
@endsection
