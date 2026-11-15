const STORAGE_KEY = 'pathway.theme';
const THEME_COLORS = {
    light: '#ffffff',
    dark: '#121317',
};

const currentTheme = () => (document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');

const storedTheme = () => {
    try {
        const theme = window.localStorage.getItem(STORAGE_KEY);

        return theme === 'light' || theme === 'dark' ? theme : null;
    } catch (error) {
        return null;
    }
};

const systemTheme = () => (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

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

    const media = window.matchMedia('(prefers-color-scheme: dark)');

    media.addEventListener?.('change', (event) => {
        if (storedTheme() === null) {
            applyTheme(event.matches ? 'dark' : 'light');
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== STORAGE_KEY) {
            return;
        }

        applyTheme(event.newValue === 'light' || event.newValue === 'dark' ? event.newValue : systemTheme());
    });
}
