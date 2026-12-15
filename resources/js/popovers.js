/**
 * Menu memakai Popover API (top layer: tidak terpotong tabel yang bisa digulir).
 * Posisi ditangani CSS Anchor Positioning; untuk browser yang belum mendukungnya,
 * posisi dihitung di sini dari tombol pemicunya.
 */
const supportsAnchor = CSS.supports('position-area: block-end') && CSS.supports('anchor-name: --a');

function invokerOf(popover) {
    return document.querySelector(`[popovertarget="${CSS.escape(popover.id)}"]`);
}

function place(popover, invoker) {
    const rect = invoker.getBoundingClientRect();
    const width = popover.offsetWidth;
    const height = popover.offsetHeight;
    const gap = 6;
    const above = popover.dataset.placement === 'top-start';

    let top = above ? rect.top - height - gap : rect.bottom + gap;
    if (!above && top + height > window.innerHeight - 8 && rect.top - height - gap > 8) {
        top = rect.top - height - gap;
    }
    if (above && top < 8) {
        top = rect.bottom + gap;
    }

    const alignStart = above || popover.dataset.placement === 'bottom-start';
    const preferred = alignStart ? rect.left : rect.right - width;
    const left = Math.max(8, Math.min(preferred, window.innerWidth - width - 8));

    popover.style.top = `${Math.max(8, top)}px`;
    popover.style.left = `${left}px`;
}

if (!supportsAnchor) {
    document.addEventListener(
        'toggle',
        (event) => {
            const popover = event.target;

            if (popover instanceof HTMLElement && popover.matches('.menu') && event.newState === 'open') {
                const invoker = invokerOf(popover);

                if (invoker) {
                    place(popover, invoker);
                }
            }
        },
        true,
    );

    const closeAll = (event) => {
        document.querySelectorAll('.menu:popover-open').forEach((popover) => {
            if (!event || !popover.contains(event.target)) {
                popover.hidePopover();
            }
        });
    };

    window.addEventListener('resize', () => closeAll());
    window.addEventListener('scroll', closeAll, true);
}
