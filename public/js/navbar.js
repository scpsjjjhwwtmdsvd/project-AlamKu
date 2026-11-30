/**
 * Navbar publik AlamKu.
 *
 * Selama kartu hero masih terlihat, navbar menyatu dengan hero (transparan,
 * teks putih). Setelah hero terlewati, navbar berubah menjadi pill mengambang.
 *
 * Ambang dihitung dari tinggi hero sehingga perilakunya sama di beranda,
 * daftar program, detail program, dan halaman dampak.
 */
(() => {
    const header = document.querySelector('.site-header-float');

    if (!header) {
        return;
    }

    const hero = document.querySelector('[data-nav-hero]');

    // Sisakan sedikit ruang agar pill muncul tepat sebelum hero benar-benar
    // habis, bukan menunggu sampai piksel terakhir.
    const MARGIN = 16;

    const threshold = () => {
        if (!hero) {
            // Tanpa hero (mis. halaman galat), pill langsung aktif setelah
            // sedikit gulir.
            return 24;
        }

        return Math.max(24, hero.offsetTop + hero.offsetHeight - MARGIN);
    };

    let limit = threshold();

    const sync = () => {
        header.classList.toggle('is-scrolled', window.scrollY > limit);
    };

    const onResize = () => {
        limit = threshold();
        sync();
    };

    // Handler langsung (tanpa requestAnimationFrame) agar tetap bekerja di
    // tab latar dan saat halaman dipulihkan dari cache.
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });
    window.addEventListener('pageshow', onResize);

    sync();
})();
