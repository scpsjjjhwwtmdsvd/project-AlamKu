<?php

namespace App\Support;

use App\Models\Proyek;

/**
 * Pemilihan gambar kartu proyek.
 *
 * Kampanye karhutla memakai foto khusus kebakaran hutan. Proyek konservasi
 * memakai foto hutan biasa. Semua halaman memakai kelas ini agar gambarnya
 * konsisten dan tidak perlu menyalin daftar URL di setiap Blade.
 */
final class ProjectImage
{
    /**
     * Foto khusus kampanye karhutla (4 berkas di public/images/karhutla).
     *
     * @var array<int, string>
     */
    private const KARHUTLA = [
        'images/karhutla/karhutla-1.jpg',
        'images/karhutla/karhutla-2.jpg',
        'images/karhutla/karhutla-3.jpg',
        'images/karhutla/karhutla-4.jpg',
    ];

    /**
     * Foto karhutla yang cukup tajam untuk dipakai selebar layar.
     *
     * Dua foto lain hanya 234x123 dan 235x132 piksel, jadi dipakai di kartu
     * berukuran kecil saja agar tidak terlihat pecah saat diperbesar.
     *
     * @var array<int, string>
     */
    private const KARHUTLA_HERO = [
        'images/karhutla/karhutla-1.jpg',
        'images/karhutla/karhutla-2.jpg',
    ];

    /**
     * Foto proyek konservasi (URL publik Unsplash).
     *
     * @var array<int, string>
     */
    private const KONSERVASI = [
        'https://images.unsplash.com/photo-1448375240586-882707db888b?auto=format&fit=crop&w=1200&q=80',
        'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=1200&q=80',
        'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=80',
        'https://images.unsplash.com/photo-1511497584788-876760111969?auto=format&fit=crop&w=1200&q=80',
    ];

    /**
     * Gambar kartu proyek.
     *
     * @param  int  $index  Posisi di daftar, dipakai agar gambar bergiliran.
     */
    public static function for(Proyek $proyek, int $index = 0): string
    {
        $list = self::isKarhutla($proyek) ? self::KARHUTLA : self::KONSERVASI;

        return self::resolve($list, $index);
    }

    /**
     * Gambar hero proyek.
     *
     * Karhutla hanya memakai foto beresolusi besar supaya tidak pecah saat
     * ditampilkan lebar.
     */
    public static function hero(Proyek $proyek, int $index = 0): string
    {
        $list = self::isKarhutla($proyek) ? self::KARHUTLA_HERO : self::KONSERVASI;

        return self::resolve($list, $index);
    }

    /**
     * Apakah proyek memakai foto kebakaran.
     */
    public static function isKarhutla(?Proyek $proyek): bool
    {
        return $proyek?->tipe_program === 'karhutla';
    }

    /**
     * Ambil satu gambar dari daftar secara bergiliran.
     *
     * @param  array<int, string>  $list
     */
    private static function resolve(array $list, int $index): string
    {
        $path = $list[abs($index) % count($list)];

        return str_starts_with($path, 'http') ? $path : asset($path);
    }
}
