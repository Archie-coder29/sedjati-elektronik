{
    const button = document.getElementById('store-menu-toggle');
    const close = document.getElementById('store-menu-close');
    const backdrop = document.getElementById('store-menu-backdrop');
    const sidebar = document.getElementById('store-sidebar');
    const main = document.getElementById('store-main');
    const mobile = matchMedia('(max-width: 760px)');

    if (button && close && backdrop && sidebar && main) {
        function showMenu(open) {
            const visible = mobile.matches && open;
            document.body.classList.toggle('store-menu-open', visible);
            button.setAttribute('aria-expanded', String(visible));
            sidebar.inert = mobile.matches && !visible;
            main.inert = visible;
            backdrop.hidden = !visible;
        }

        function closeMenu() {
            showMenu(false);
            button.focus();
        }

        document.body.classList.add('mobile-menu-ready');
        button.hidden = false;
        close.hidden = false;
        showMenu(false);

        button.addEventListener('click', () => {
            showMenu(true);
            (sidebar.querySelector('[aria-current="page"]') ?? close).focus();
        });
        close.addEventListener('click', closeMenu);
        backdrop.addEventListener('click', closeMenu);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                closeMenu();
            }
        });
        mobile.addEventListener('change', () => showMenu(false));
        window.addEventListener('pageshow', () => showMenu(false));
    }
}
