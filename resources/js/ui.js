import { icon } from './icons';
import { gsap, prefersReducedMotion } from './motion';

const TOAST_EXIT = 0.19;
const DIALOG_EXIT = 0.19;
const toastTimers = new WeakMap();
const toastDurations = new WeakMap();
const dialogTweens = new WeakMap();

let toastRegion;

function ensureToastRegion() {
    if (!toastRegion) {
        toastRegion = document.getElementById('toast-region');
    }

    return toastRegion;
}

function clearToastTimer(toast) {
    const timer = toastTimers.get(toast);

    if (timer) {
        window.clearTimeout(timer);
        toastTimers.delete(toast);
    }
}

function startToastTimer(toast) {
    const duration = toastDurations.get(toast) ?? 0;

    clearToastTimer(toast);

    if (duration > 0) {
        toastTimers.set(toast, window.setTimeout(() => dismissToast(toast), duration));
    }
}

function dismissToast(toast) {
    if (!toast || toast.dataset.dismissing === 'true') {
        return;
    }

    toast.dataset.dismissing = 'true';
    clearToastTimer(toast);
    toast.classList.remove('is-paused');
    gsap.killTweensOf(toast);

    const remove = () => {
        if (toast.isConnected) {
            toast.remove();
        }
    };

    if (prefersReducedMotion()) {
        remove();

        return;
    }

    gsap.to(toast, {
        autoAlpha: 0,
        x: 6,
        y: 4,
        scale: 0.97,
        duration: TOAST_EXIT,
        ease: 'power2.in',
        onComplete: remove,
    });
}

export function toast({ title, message = '', tone = 'default', duration = 4800 }) {
    const region = ensureToastRegion();

    if (!region) {
        return;
    }

    const element = document.createElement('div');
    const iconName = tone === 'error' ? 'alert-triangle' : tone === 'info' ? 'info' : 'check-circle';

    element.className = `toast${tone === 'error' ? ' toast-error' : ''}${duration > 0 ? ' toast--timed' : ''}`;
    element.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    element.style.setProperty('--toast-duration', `${duration}ms`);
    element.innerHTML = `
        ${icon(iconName, 16)}
        <div class="toast__content">
            <span class="toast__title"></span>
            <span class="toast__message"></span>
        </div>
        <button type="button" class="toast__close" aria-label="Dismiss notification">${icon('close', 14)}</button>
    `;

    element.querySelector('.toast__title').textContent = title;
    element.querySelector('.toast__message').textContent = message;
    element.querySelector('.toast__close').addEventListener('click', () => dismissToast(element));

    toastDurations.set(element, duration);
    element.addEventListener('mouseenter', () => {
        clearToastTimer(element);
        element.classList.add('is-paused');
    });
    element.addEventListener('mouseleave', () => {
        element.classList.remove('is-paused');
        startToastTimer(element);
    });
    element.addEventListener('focusin', () => {
        clearToastTimer(element);
        element.classList.add('is-paused');
    });
    element.addEventListener('focusout', (event) => {
        if (element.contains(event.relatedTarget)) {
            return;
        }

        element.classList.remove('is-paused');
        startToastTimer(element);
    });

    const existing = Array.from(region.children);

    existing.slice(0, Math.max(0, existing.length - 2)).forEach((toastElement) => dismissToast(toastElement));

    region.append(element);

    if (!prefersReducedMotion()) {
        gsap.fromTo(
            element,
            { autoAlpha: 0, y: 12, scale: 0.98 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.34,
                ease: 'power3.out',
                clearProps: 'opacity,visibility,transform',
            },
        );
    }

    startToastTimer(element);
}

const dialogPanel = (dialog) => dialog.querySelector('.dialog-panel, .cw-dialog__panel');

const dialogParts = (panel) => Array.from(
    panel.querySelectorAll('.dialog-header, .dialog-body, .dialog-footer, .cw-dialog__head, .cw-dialog__body, .cw-dialog__foot'),
);

function clearDialogStyles(dialog) {
    const panel = dialogPanel(dialog);

    if (!panel) {
        return;
    }

    gsap.set([panel, ...dialogParts(panel)], { clearProps: 'opacity,visibility,transform,boxShadow' });
}

export function openDialog(dialog) {
    if (!dialog) {
        return;
    }

    dialogTweens.get(dialog)?.kill();
    dialogTweens.delete(dialog);
    delete dialog.dataset.closing;
    dialog.classList.remove('is-closing');

    if (typeof dialog.showModal === 'function') {
        if (!dialog.open) {
            dialog.showModal();
        }
    } else {
        dialog.setAttribute('open', '');
    }

    const panel = dialogPanel(dialog);

    if (!panel || prefersReducedMotion()) {
        clearDialogStyles(dialog);

        return;
    }

    const parts = dialogParts(panel);

    gsap.killTweensOf([panel, ...parts]);

    const timeline = gsap.timeline();

    timeline.fromTo(
        panel,
        { autoAlpha: 0, y: 14, scale: 0.965 },
        {
            autoAlpha: 1,
            y: 0,
            scale: 1,
            duration: 0.32,
            ease: 'power3.out',
            clearProps: 'opacity,visibility,transform',
        },
    );

    if (parts.length > 0) {
        timeline.fromTo(
            parts,
            { autoAlpha: 0, y: 12 },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.32,
                stagger: 0.04,
                ease: 'power3.out',
                clearProps: 'opacity,visibility,transform',
            },
            0.04,
        );
    }

    dialogTweens.set(dialog, timeline);
}

export function closeDialog(dialog) {
    if (!dialog || dialog.dataset.closing === 'true' || !dialog.open) {
        return;
    }

    const panel = dialogPanel(dialog);
    const finish = () => {
        dialogTweens.delete(dialog);
        delete dialog.dataset.closing;
        dialog.classList.remove('is-closing');
        clearDialogStyles(dialog);

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    dialog.dataset.closing = 'true';
    dialog.classList.add('is-closing');
    dialogTweens.get(dialog)?.kill();

    if (!panel || prefersReducedMotion()) {
        finish();

        return;
    }

    gsap.killTweensOf(panel);

    dialogTweens.set(dialog, gsap.to(panel, {
        autoAlpha: 0,
        y: 8,
        scale: 0.98,
        duration: DIALOG_EXIT,
        ease: 'power2.in',
        onComplete: finish,
    }));
}

export function initDialogs() {
    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog(dialog);
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeDialog(dialog);
        });

        dialog.addEventListener('close', () => {
            dialogTweens.get(dialog)?.kill();
            dialogTweens.delete(dialog);
            delete dialog.dataset.closing;
            dialog.classList.remove('is-closing');
            clearDialogStyles(dialog);
        });
    });

    document.addEventListener('click', (event) => {
        const closeButton = event.target.closest('[data-dialog-close]');

        if (!closeButton) {
            return;
        }

        const dialog = closeButton.closest('dialog');

        if (dialog) {
            closeDialog(dialog);
        }
    });
}
