const STORAGE_KEY = 'pathway.theme';
const THEME_COLORS = {
    light: '#f7f7f4',
    dark: '#12110e',
};

const currentTheme = () => (document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');

const applyTheme = (theme, persist = false) => {
    const next = theme === 'dark' ? 'dark' : 'light';
    const isDark = next === 'dark';
    const label = isDark ? 'Switch to light theme' : 'Switch to dark theme';

    document.documentElement.dataset.theme = next;

    const themeColor = document.querySelector('meta[name="theme-color"]');

    if (themeColor) {
        themeColor.setAttribute('content', THEME_COLORS[next]);
    }

    const toggle = document.querySelector('[data-theme-toggle]');

    if (toggle) {
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
    }

    if (!persist) {
        return;
    }

    try {
        window.localStorage.setItem(STORAGE_KEY, next);
    } catch (error) {
        // Storage may be unavailable; the visual theme still applies for this visit.
    }
};

export function initTheme() {
    applyTheme(currentTheme());

    const toggle = document.querySelector('[data-theme-toggle]');

    toggle?.addEventListener('click', () => {
        applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== STORAGE_KEY) {
            return;
        }

        applyTheme(event.newValue === 'light' || event.newValue === 'dark' ? event.newValue : 'light');
    });
}
