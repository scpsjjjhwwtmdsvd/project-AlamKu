/**
 * Navbar publik AlamKu.
 *
 * Saat halaman berada di paling atas, navbar menyatu dengan kartu hero.
 * Begitu halaman digulir sedikit saja, navbar langsung berubah menjadi pill
 * mengambang.
 */
(() => {
    const header = document.querySelector('.site-header-float');

    if (!header) {
        return;
    }

    // Ambang kecil: cukup 5px gulir agar pill muncul. Nilai ini sengaja
    // rendah supaya perubahan terasa langsung, bukan menunggu hero habis.
    const THRESHOLD = 5;

    const sync = () => {
        // Portal (donatur, mitra, admin) memakai pill tetap, jadi tidak perlu
        // dihitung ulang.
        if (header.classList.contains('is-portal')) {
            return;
        }

        header.classList.toggle('is-scrolled', window.scrollY >= THRESHOLD);
    };

    // Handler langsung (tanpa requestAnimationFrame) agar tetap bekerja di
    // tab latar dan saat halaman dipulihkan dari cache.
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync, { passive: true });
    window.addEventListener('pageshow', sync);

    sync();
})();
