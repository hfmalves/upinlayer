(() => {
    const config = JSON.parse(document.getElementById('shell-config').textContent);
    const locale = document.querySelector('[data-server-locale]');
    const flag = document.querySelector('[data-server-flag]');
    if (locale) locale.textContent = locale.dataset.serverLocale;
    if (flag) flag.src = flag.dataset.serverFlag;
    const sync = () => {
        const theme = document.querySelector('[data-theme-toggle]');
        theme?.setAttribute(
            'aria-label',
            document.documentElement.dataset.bsTheme === 'dark' ? config.light : config.dark,
        );
        const full = document.querySelector('[data-fullscreen]');
        full?.setAttribute('aria-label', document.fullscreenElement ? config.exit : config.enter);
        const language = document.querySelector('[aria-controls="header-languages"]');
        language?.setAttribute('aria-label', config.language);
    };
    document.addEventListener('ah:appearance', sync);
    document.addEventListener('fullscreenchange', sync);
    sync();
    const sidebar = document.getElementById('site-menu');
    const directLink = sidebar?.querySelector('[data-direct-navigation]');
    const desktop = matchMedia('(min-width: 992px)');
    if (sidebar && directLink) {
        const label = directLink.querySelector('.ah-menu-link-label');
        const updateDirectNavigation = () => {
            const collapsed =
                desktop.matches &&
                document.documentElement.dataset.layout === 'compact' &&
                !sidebar.matches(':hover') &&
                !sidebar.contains(document.activeElement);
            label.hidden = collapsed;
            directLink.classList.toggle('justify-content-center', collapsed);
            directLink.title = collapsed ? label.textContent.trim() : '';
            directLink.setAttribute('aria-label', label.textContent.trim());
        };
        sidebar.addEventListener('mouseenter', updateDirectNavigation);
        sidebar.addEventListener('mouseleave', updateDirectNavigation);
        sidebar.addEventListener('focusin', updateDirectNavigation);
        sidebar.addEventListener('focusout', () => requestAnimationFrame(updateDirectNavigation));
        document.addEventListener('ah:appearance', updateDirectNavigation);
        desktop.addEventListener('change', updateDirectNavigation);
        updateDirectNavigation();
    }
})();
