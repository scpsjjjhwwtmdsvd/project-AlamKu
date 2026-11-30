/* Tutup menu pengguna saat tombol Escape ditekan atau klik di luar menu. */
(() => {
    const closeMenus = (except) => {
        document.querySelectorAll('.user-menu[open]').forEach((menu) => {
            if (menu !== except) {
                menu.removeAttribute('open');
            }
        });
    };

    document.addEventListener(
        'click',
        (event) => {
            if (!(event.target instanceof Element)) return;
            const openMenu = event.target.closest('.user-menu');
            closeMenus(openMenu);
        },
        { passive: true },
    );

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenus(null);
        }
    });
})();
