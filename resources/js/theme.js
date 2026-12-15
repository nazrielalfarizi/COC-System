/**
 * Tema terang / gelap / sistem. Kelas awal dipasang oleh skrip kecil di <head>
 * (sebelum CSS dimuat) agar tidak ada kedipan; modul ini menangani pergantiannya.
 */
const STORAGE_KEY = 'coc-theme';
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

function storedTheme() {
    try {
        return localStorage.getItem(STORAGE_KEY) || 'system';
    } catch {
        return 'system';
    }
}

function applyTheme(theme) {
    const root = document.documentElement;
    const dark = theme === 'dark' || (theme === 'system' && prefersDark.matches);

    root.classList.toggle('dark', dark);
    root.dataset.theme = theme;

    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
    });
}

function setTheme(theme) {
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // Penyimpanan diblokir: tema tetap berlaku untuk halaman ini.
    }

    applyTheme(theme);
}

document.addEventListener('click', (event) => {
    const choice = event.target.closest('[data-theme-choice]');

    if (choice) {
        setTheme(choice.dataset.themeChoice);
    } else if (event.target.closest('[data-theme-toggle]')) {
        setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    }
});

prefersDark.addEventListener('change', () => {
    if (storedTheme() === 'system') {
        applyTheme('system');
    }
});

applyTheme(storedTheme());
