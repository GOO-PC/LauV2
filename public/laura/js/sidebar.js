(() => {
    const sidebar = document.getElementById('app-sidebar');
    const toggle = document.querySelector('.sidebar-toggle');
    if (!sidebar || !toggle) return;

    const backdrop = document.querySelector('.sidebar-backdrop');
    const main = document.querySelector('.app-main');
    const mobile = window.matchMedia('(max-width: 960px)');
    let desktopOpen = true;
    let open = false;

    try {
        desktopOpen = localStorage.getItem('laura.sidebar.open') !== 'false';
    } catch (_) {}

    const setOpen = (value, returnFocus = false) => {
        open = value;
        document.body.classList.toggle('sidebar-open', mobile.matches && open);
        document.body.classList.toggle('sidebar-collapsed', !mobile.matches && !open);
        sidebar.inert = !open;
        main.inert = mobile.matches && open;
        backdrop.hidden = !mobile.matches || !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Ocultar menú lateral' : 'Mostrar menú lateral');

        if (mobile.matches && open) {
            sidebar.querySelector('[data-sidebar-close]').focus();
        } else if (returnFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(!open);
        if (!mobile.matches) {
            desktopOpen = open;
            try {
                localStorage.setItem('laura.sidebar.open', String(open));
            } catch (_) {}
        }
    });

    document.querySelectorAll('[data-sidebar-close]').forEach(button => {
        button.addEventListener('click', () => setOpen(false, true));
    });

    document.addEventListener('keydown', event => {
        if (!mobile.matches || !open) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
        }
        if (event.key === 'Tab') {
            const items = sidebar.querySelectorAll('a[href], button:not([disabled])');
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    mobile.addEventListener('change', () => {
        const focusInside = sidebar.contains(document.activeElement);
        setOpen(mobile.matches ? false : desktopOpen, focusInside);
    });
    setOpen(mobile.matches ? false : desktopOpen);
})();
