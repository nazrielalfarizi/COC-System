/**
 * Sidebar: diciutkan/dibuka di desktop (disimpan di localStorage),
 * dan menjadi drawer di layar kecil.
 */
const root = document.documentElement;
const desktop = window.matchMedia('(min-width: 64rem)');
const STORAGE_KEY = 'coc-sidebar';

function syncToggles() {
    const expanded = desktop.matches ? root.dataset.sidebar !== 'collapsed' : 'sidebarOpen' in root.dataset;

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.setAttribute('aria-expanded', String(expanded));
    });
}

function closeDrawer() {
    delete root.dataset.sidebarOpen;
    syncToggles();
}

function toggleSidebar() {
    if (desktop.matches) {
        const collapse = root.dataset.sidebar !== 'collapsed';

        if (collapse) {
            root.dataset.sidebar = 'collapsed';
        } else {
            delete root.dataset.sidebar;
        }

        try {
            localStorage.setItem(STORAGE_KEY, collapse ? 'collapsed' : 'expanded');
        } catch {
            // Abaikan bila penyimpanan diblokir.
        }
    } else if ('sidebarOpen' in root.dataset) {
        closeDrawer();
    } else {
        root.dataset.sidebarOpen = '';
        document.querySelector('.sidebar a')?.focus({ preventScroll: true });
    }

    syncToggles();
}

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-sidebar-toggle]')) {
        toggleSidebar();
    } else if (event.target.closest('[data-sidebar-close]')) {
        closeDrawer();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && 'sidebarOpen' in root.dataset) {
        closeDrawer();
    }
});

desktop.addEventListener('change', closeDrawer);
syncToggles();
