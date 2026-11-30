/**
 * Navbar publik AlamKu.
 *
 * Saat halaman berada di paling atas, navbar menyatu dengan kartu hero.
 * Begitu halaman digulir sedikit, navbar berubah menjadi pill mengambang.
 */
(() => {
    const header = document.querySelector('.site-header-float');

    if (!header) {
        return;
    }

    // Ambang kecil supaya perubahan tidak berkedip saat scroll halus.
    const THRESHOLD = 24;

    const sync = () => {
        header.classList.toggle('is-scrolled', window.scrollY > THRESHOLD);
    };

    // Handler dipanggil langsung (tanpa requestAnimationFrame) agar tetap
    // bekerja di tab yang tidak aktif dan saat halaman dipulihkan dari cache.
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('pageshow', sync);
    window.addEventListener('resize', sync, { passive: true });

    sync();
})();
