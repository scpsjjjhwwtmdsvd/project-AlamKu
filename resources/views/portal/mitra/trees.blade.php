@extends('layouts.portal', ['role' => 'mitra'])

@section('title', 'Pohon Tani')

@section('content')
    <section class="portal-hero portal-hero-slim" data-role="mitra">
        <div class="portal-hero-copy">
            <h1>Pohon di program Anda.</h1>
            <p>Pantau kode pohon, jenis, status kesehatan, dan koordinat penanaman.</p>
        </div>
        <div class="hero-side-actions">
            <a class="btn btn-light" href="{{ route('mitra.reports.create') }}">Buat laporan</a>
        </div>
    </section>

    <p class="section-label">Daftar pohon</p>

    <div class="panel" style="margin-bottom:18px">
        <h2 style="font-size:20px">Apa itu penyulaman?</h2>
        <p>
            <strong>Penyulaman</strong> adalah menanam ulang bibit yang mati atau rusak
            agar jumlah pohon sesuai target. Status <em>Perlu Penyulaman</em> berarti
            lubang tanam harus diisi bibit baru. Perbarui status, tanggal tanam, dan
            koordinat pohon langsung pada tabel di bawah.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert error" style="margin-bottom:18px">{{ $errors->first() }}</div>
    @endif

    <div class="data-card">
        @if ($trees->isEmpty())
            <div class="empty-state">
                <strong>Belum ada pohon terdaftar.</strong>
                <span>Pohon akan muncul setelah admin mencatat penanaman pada proyek kelompok Anda.</span>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Proyek</th>
                            <th>Jenis</th>
                            <th>Lokasi &amp; Koordinat Hutan</th>
                            <th>Status</th>
                            <th>Tanggal Tanam</th>
                            <th>Koordinat Pohon</th>
                            <th>Perbarui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($trees as $tree)
                            @php
                                $lokasi = $tree->proyek?->lokasiHutan;
                                $forestCoord = $lokasi?->latitude && $lokasi?->longitude
                                    ? $lokasi->latitude.', '.$lokasi->longitude
                                    : null;
                                $isPlanted = $tree->status_kesehatan !== 'belum_ditanam';
                            @endphp
                            <tr data-tree-row="{{ $tree->id }}">
                                <td data-label="Kode"><span class="tree-code">{{ $tree->kode_pohon }}</span></td>
                                <td data-label="Proyek">
                                    <a href="{{ route('mitra.projects.show', $tree->proyek) }}">{{ $tree->proyek?->judul ?? '-' }}</a>
                                </td>
                                <td data-label="Jenis">{{ $tree->jenisPohon?->nama_lokal ?? '-' }}</td>
                                <td data-label="Lokasi & Koordinat Hutan">
                                    <div class="tree-location-cell">
                                        <strong>{{ $lokasi?->nama_area_konservasi ?? '-' }}</strong>
                                        <small>{{ $forestCoord ?? 'Koordinat hutan belum diisi' }}</small>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge status-{{ $tree->status_kesehatan }}">{{ \Illuminate\Support\Str::headline($tree->status_kesehatan) }}</span>
                                </td>
                                <td data-label="Tanggal Tanam">
                                    <input
                                        class="inline-date-input"
                                        type="date"
                                        name="tanggal_tanam"
                                        value="{{ $tree->tanggal_tanam?->format('Y-m-d') }}"
                                        form="tree-form-{{ $tree->id }}"
                                        aria-label="Tanggal tanam {{ $tree->kode_pohon }}"
                                    >
                                </td>
                                <td data-label="Koordinat Pohon">
                                    <div class="inline-coord-group" data-tree-coord-fields @unless ($isPlanted) hidden @endunless>
                                        <input
                                            class="inline-coord-input"
                                            type="number"
                                            step="0.0000001"
                                            min="-90"
                                            max="90"
                                            name="latitude"
                                            value="{{ $tree->latitude }}"
                                            placeholder="Latitude"
                                            form="tree-form-{{ $tree->id }}"
                                            aria-label="Latitude pohon {{ $tree->kode_pohon }}"
                                            @unless ($isPlanted) disabled @endunless
                                        >
                                        <input
                                            class="inline-coord-input"
                                            type="number"
                                            step="0.0000001"
                                            min="-180"
                                            max="180"
                                            name="longitude"
                                            value="{{ $tree->longitude }}"
                                            placeholder="Longitude"
                                            form="tree-form-{{ $tree->id }}"
                                            aria-label="Longitude pohon {{ $tree->kode_pohon }}"
                                            @unless ($isPlanted) disabled @endunless
                                        >
                                    </div>
                                    <span class="tree-coord-empty" data-tree-coord-empty @if ($isPlanted) hidden @endif>Belum ditanam</span>
                                </td>
                                <td data-label="Perbarui">
                                    <form id="tree-form-{{ $tree->id }}" class="inline-status-form" method="POST" action="{{ route('mitra.trees.status', $tree) }}">
                                        @csrf
                                        @method('PUT')
                                        <select name="status_kesehatan" data-tree-status-select aria-label="Status kesehatan {{ $tree->kode_pohon }}">
                                            @foreach (['belum_ditanam' => 'Belum Ditanam', 'tumbuh_baik' => 'Tumbuh Baik', 'perlu_penyulaman' => 'Perlu Penyulaman', 'mati' => 'Mati'] as $value => $label)
                                                <option value="{{ $value }}" @selected($tree->status_kesehatan === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm" type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="pagination">
        {{ $trees->links() }}
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-tree-row]').forEach((row) => {
                const select = row.querySelector('[data-tree-status-select]');
                const fields = row.querySelector('[data-tree-coord-fields]');
                const emptyNote = row.querySelector('[data-tree-coord-empty]');

                if (!select || !fields || !emptyNote) {
                    return;
                }

                const sync = () => {
                    const planted = select.value !== 'belum_ditanam';

                    fields.hidden = !planted;
                    emptyNote.hidden = planted;
                    fields.querySelectorAll('input').forEach((input) => {
                        input.disabled = !planted;
                    });
                };

                select.addEventListener('change', sync);
                sync();
            });
        })();
    </script>
@endpush
