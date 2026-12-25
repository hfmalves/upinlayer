import { primaryColors, workspaceColors } from '../data/palettes.mjs';
import { layoutVariants } from '../data/navigation-layouts.mjs';

(() => {
    const key = 'ah-admin:appearance';
    const root = document.documentElement;
    const system = matchMedia('(prefers-color-scheme: dark)');
    const values = {
        layout: layoutVariants.map(([key]) => key),
        theme: ['light','dark','system'],
        dir: ['ltr','rtl'],
        palette: workspaceColors,
        accent: primaryColors,
        primary: ['auto',...primaryColors],
        finish: ['gradient','flat'],
        railLabels: ['show','hide'],
        railTooltips: ['show','hide']
    };
    const defaults = Object.fromEntries(Object.entries(values).map(([setting, options]) => [setting, options[0]]));
    let stored = {};
    try { stored = JSON.parse(localStorage.getItem(key)) || {}; } catch { /* optional browser storage */ }
    const preferences = { ...defaults };
    for (const field of Object.keys(values)) {
        if (values[field].includes(stored[field])) preferences[field] = stored[field];
    }
    if (root.dataset.previewLayout) preferences.layout = root.dataset.previewLayout;
    if (root.lang === 'ar') preferences.dir = 'rtl';

    function apply() {
        const theme = preferences.theme === 'system' ? (system.matches ? 'dark' : 'light') : preferences.theme;
        root.dataset.bsTheme = theme;
        for (const field of ['layout','palette','accent','finish','railLabels','railTooltips']) root.dataset[field] = preferences[field];
        root.dataset.primary = preferences.primary === 'auto'
            ? (preferences.palette === 'white' ? preferences.accent : preferences.palette) : preferences.primary;
        root.dir = preferences.dir;
        const css = document.getElementById('bootstrap-theme');
        const requestedHref = 'vendor/bootstrap/dist/css/bootstrap' + (root.dir === 'rtl' ? '.rtl' : '') + '.min.css';
        if (css.getAttribute('href') !== requestedHref) css.setAttribute('href', requestedHref);
        document.dispatchEvent(new CustomEvent('ah:appearance', { detail: { ...preferences, resolvedTheme: theme } }));
    }

    function save() {
        try { localStorage.setItem(key, JSON.stringify(preferences)); } catch { /* keep in-page settings */ }
        apply();
    }

    window.ahAppearance = {
        get: () => ({ ...preferences }),
        set: (field, value) => {
            if (values[field]?.includes(value)) {
                preferences[field] = value;
                if (field === 'palette' || (field === 'accent' && preferences.palette === 'white')) preferences.primary = 'auto';
                save();
            }
        },
        reset: () => {
            Object.assign(preferences, defaults);
            if (root.lang === 'ar') preferences.dir = 'rtl';
            save();
        }
    };
    system.addEventListener('change', () => { if (preferences.theme === 'system') apply(); });
    apply();
})();
