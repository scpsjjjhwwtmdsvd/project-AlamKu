/**
 * Navbar publik AlamKu.
 *
 * Saat halaman berada di paling atas, navbar melebar mengikuti kartu hero.
 * Begitu halaman digulir, navbar menyusut menjadi pill mengambang.
 */
(() => {
    const header = document.querySelector('.site-header-float');

    if (!header) {
        return;
    }

    const inner = header.querySelector('.header-inner');

    // Portal (donatur, mitra, admin) memakai pill tetap, jadi tidak perlu
    // dihitung ulang.
    if (!inner || header.classList.contains('is-portal')) {
        return;
    }

    // Histeresis: perlu 12px untuk masuk keadaan pill, dan harus kembali di
    // bawah 4px untuk melebar lagi. Jarak ini mencegah kedipan saat pengguna
    // berhenti tepat di ambang batas.
    const ENTER = 12;
    const EXIT = 4;

    let scrolled = false;
    let pillWidth = null;
    let lastWindowWidth = window.innerWidth;

    /**
     * Ukur lebar pill secara alami, lalu tulis ke CSS variable.
     * Ini perlu karena CSS tidak bisa menganimasikan width: fit-content.
     */
    const measurePill = () => {
        // Netralkan pembatas dan paksa selebar isinya supaya lebar alami
        // terukur (kalau width: 100%, scrollWidth ikut selebar hero).
        const prevMaxWidth = inner.style.maxWidth;
        const prevWidth = inner.style.width;

        inner.style.maxWidth = 'none';
        inner.style.width = 'fit-content';

        const natural = Math.ceil(inner.getBoundingClientRect().width);

        inner.style.maxWidth = prevMaxWidth;
        inner.style.width = prevWidth;

        // Setelah tombol diganti avatar, pill bisa terlihat terlalu sempit.
        // Beri lebar minimal supaya proporsinya tetap enak dilihat.
        const minPill = Math.min(720, window.innerWidth - 32);

        pillWidth = Math.min(Math.max(natural + 1, minPill), window.innerWidth - 32);

        inner.style.setProperty('--nav-pill', pillWidth + 'px');
        inner.style.setProperty('--nav-wide', window.innerWidth - 32 + 'px');
    };

    const sync = () => {
        const y = window.scrollY;

        if (!scrolled && y >= ENTER) {
            scrolled = true;
            header.classList.add('is-scrolled');
        } else if (scrolled && y <= EXIT) {
            scrolled = false;
            header.classList.remove('is-scrolled');
        }
    };

    const refresh = () => {
        if (window.innerWidth !== lastWindowWidth || pillWidth === null) {
            lastWindowWidth = window.innerWidth;
            measurePill();
        }

        sync();
    };

    // Handler langsung (tanpa requestAnimationFrame) agar tetap bekerja di
    // tab latar dan saat halaman dipulihkan dari cache.
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', refresh, { passive: true });
    window.addEventListener('pageshow', refresh);

    // Font web bisa mengubah lebar teks setelah dimuat.
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => {
            pillWidth = null;
            refresh();
        });
    }

    refresh();
})();
