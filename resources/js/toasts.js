/**
 * Toast pesan sukses/gagal: hilang otomatis (jeda saat kursor berada di atasnya).
 * Toast dari server dirender Blade; toast dari skrip dibuat lewat showToast().
 */
function dismiss(toast) {
    if (!toast || 'leaving' in toast.dataset) {
        return;
    }

    toast.dataset.leaving = '';
    toast.addEventListener('animationend', () => toast.remove(), { once: true });
}

function arm(toast) {
    let remaining = Number(toast.dataset.autohide) || 6000;
    let startedAt = Date.now();
    let timer = setTimeout(() => dismiss(toast), remaining);

    toast.style.setProperty('--toast-duration', `${remaining}ms`);

    toast.addEventListener('pointerenter', () => {
        clearTimeout(timer);
        remaining -= Date.now() - startedAt;
    });

    toast.addEventListener('pointerleave', () => {
        startedAt = Date.now();
        timer = setTimeout(() => dismiss(toast), Math.max(remaining, 1200));
    });
}

/**
 * Tampilkan toast dari JavaScript, memakai <template id="toast-template"> di layout.
 *
 * @param {string} message
 * @param {{ tone?: 'error'|'success', title?: string, duration?: number }} [options]
 */
export function showToast(message, { tone = 'error', title, duration = 5000 } = {}) {
    const template = document.getElementById('toast-template');
    const region = document.querySelector('.toast-region');

    if (!template || !region) {
        window.alert(message);

        return;
    }

    const toast = template.content.firstElementChild.cloneNode(true);
    toast.classList.add(`toast-${tone}`);
    toast.dataset.autohide = String(duration);
    toast.querySelectorAll('[data-tone]').forEach((icon) => icon.dataset.tone !== tone && icon.remove());
    toast.querySelector('[data-toast-title]').textContent = title ?? (tone === 'error' ? 'Perhatian' : 'Berhasil');
    toast.querySelector('[data-toast-message]').textContent = message;

    region.querySelectorAll('.toast').forEach((existing) => {
        if (existing.querySelector('[data-toast-message]')?.textContent === message) {
            dismiss(existing);
        }
    });

    region.append(toast);
    arm(toast);
}

document.querySelectorAll('.toast[data-autohide]').forEach(arm);

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toast-close]');

    if (button) {
        dismiss(button.closest('.toast'));
    }
});
