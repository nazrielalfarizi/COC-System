/**
 * Tooltip ringan untuk elemen dengan atribut data-tooltip (hover dan fokus keyboard).
 * Label menu sidebar hanya ditampilkan sebagai tooltip saat sidebar diciutkan.
 */
let tooltip = null;
let current = null;

function tooltipElement() {
    if (!tooltip) {
        tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.setAttribute('role', 'tooltip');
        document.body.append(tooltip);
    }

    return tooltip;
}

function show(element) {
    const text = element.dataset.tooltip;
    const sidebarItem = element.closest('.sidebar');

    if (!text || (sidebarItem && document.documentElement.dataset.sidebar !== 'collapsed')) {
        return;
    }

    const tip = tooltipElement();
    tip.textContent = text;
    tip.dataset.show = '';
    current = element;

    const rect = element.getBoundingClientRect();
    const width = tip.offsetWidth;
    const height = tip.offsetHeight;
    let left;
    let top;

    if (sidebarItem) {
        left = rect.right + 10;
        top = rect.top + rect.height / 2 - height / 2;
    } else {
        left = rect.left + rect.width / 2 - width / 2;
        top = rect.top - height - 8;

        if (top < 4) {
            top = rect.bottom + 8;
        }
    }

    tip.style.left = `${Math.max(4, Math.min(left, window.innerWidth - width - 4))}px`;
    tip.style.top = `${top}px`;
}

function hide() {
    if (tooltip) {
        delete tooltip.dataset.show;
    }

    current = null;
}

document.addEventListener('pointerover', (event) => {
    const element = event.target.closest('[data-tooltip]');

    if (element && element !== current) {
        show(element);
    } else if (!element && current) {
        hide();
    }
});

document.addEventListener('pointerout', (event) => {
    if (current && !current.contains(event.relatedTarget)) {
        hide();
    }
});

document.addEventListener('focusin', (event) => {
    const element = event.target.closest('[data-tooltip]');

    if (element) {
        show(element);
    }
});

document.addEventListener('focusout', hide);
document.addEventListener('pointerdown', hide);
window.addEventListener('scroll', hide, true);
