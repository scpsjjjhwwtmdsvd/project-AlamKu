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

    if (!inner || header.classList.contains('is-portal')) {
        return;
    }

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
        const prevMaxWidth = inner.style.maxWidth;
        const prevWidth = inner.style.width;

        inner.style.maxWidth = 'none';
        inner.style.width = 'fit-content';

        const natural = Math.ceil(inner.getBoundingClientRect().width);

        inner.style.maxWidth = prevMaxWidth;
        inner.style.width = prevWidth;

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

    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', refresh, { passive: true });
    window.addEventListener('pageshow', refresh);

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => {
            pillWidth = null;
            refresh();
        });
    }

    refresh();
})();
