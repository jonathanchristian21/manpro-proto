import { icon } from './icons';
import { prefersReducedMotion } from './motion';

const TOAST_EXIT = 240;
const DIALOG_EXIT = 220;
const toastTimers = new WeakMap();
const toastDurations = new WeakMap();
const dialogTimers = new WeakMap();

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
    toast.classList.add('is-leaving');

    const remove = () => {
        if (toast.isConnected) {
            toast.remove();
        }
    };

    toast.addEventListener('animationend', remove, { once: true });
    window.setTimeout(remove, TOAST_EXIT + 80);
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
    startToastTimer(element);
}

export function openDialog(dialog) {
    if (!dialog) {
        return;
    }

    const timer = dialogTimers.get(dialog);

    if (timer) {
        window.clearTimeout(timer);
        dialogTimers.delete(dialog);
    }

    delete dialog.dataset.closing;
    dialog.classList.remove('is-closing');

    if (typeof dialog.showModal === 'function') {
        if (!dialog.open) {
            dialog.showModal();
        }
    } else {
        dialog.setAttribute('open', '');
    }
}

export function closeDialog(dialog) {
    if (!dialog || dialog.dataset.closing === 'true' || !dialog.open) {
        return;
    }

    dialog.dataset.closing = 'true';
    dialog.classList.add('is-closing');

    const finish = () => {
        dialogTimers.delete(dialog);
        delete dialog.dataset.closing;
        dialog.classList.remove('is-closing');

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    if (prefersReducedMotion()) {
        finish();

        return;
    }

    dialogTimers.set(dialog, window.setTimeout(finish, DIALOG_EXIT));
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
            const timer = dialogTimers.get(dialog);

            if (timer) {
                window.clearTimeout(timer);
                dialogTimers.delete(dialog);
            }

            delete dialog.dataset.closing;
            dialog.classList.remove('is-closing');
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
