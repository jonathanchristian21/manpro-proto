import { icon } from './icons';
import { gsap, prefersReducedMotion } from './motion';

const DIALOG_EXIT = 0.19;
const dialogTweens = new WeakMap();
const toastQueue = [];

let toastRegion;
let activeToast = null;
let toastId = 0;

function ensureToastRegion() {
    if (!toastRegion) {
        toastRegion = document.getElementById('toast-region');
    }

    return toastRegion;
}

function presentToast(request) {
    const region = ensureToastRegion();

    if (!region) {
        request.resolve();

        return;
    }

    const { title, message, tone, resolve } = request;
    const previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    const dialog = document.createElement('dialog');
    const iconName = tone === 'error' ? 'alert-triangle' : tone === 'info' ? 'info' : 'check-circle';
    const id = ++toastId;
    const titleId = `toast-title-${id}`;
    const messageId = `toast-message-${id}`;

    dialog.className = `app-dialog toast-dialog${tone === 'error' ? ' toast-dialog--error' : ''}`;
    dialog.setAttribute('role', 'alertdialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', titleId);

    if (message) {
        dialog.setAttribute('aria-describedby', messageId);
    }

    dialog.innerHTML = `
        <div class="dialog-panel">
            <div class="dialog-header">
                <div class="toast__head">
                    ${icon(iconName, 20)}
                    <h2 class="dialog-title" id="${titleId}"></h2>
                </div>
            </div>
            <div class="dialog-body">
                <p class="toast__message" id="${messageId}"></p>
            </div>
            <div class="dialog-footer">
                <button type="button" class="button button-primary toast__confirm">OK</button>
            </div>
        </div>
    `;

    dialog.querySelector('h2').textContent = title;

    const messageElement = dialog.querySelector('.toast__message');
    messageElement.textContent = message;
    messageElement.closest('.dialog-body').hidden = !message;

    const confirm = dialog.querySelector('.toast__confirm');
    let finishing = false;

    const finish = () => {
        if (finishing) {
            return;
        }

        finishing = true;
        dialog.remove();
        activeToast = null;

        if (previouslyFocused && previouslyFocused.isConnected && typeof previouslyFocused.focus === 'function') {
            previouslyFocused.focus();
        }

        resolve();
        showNextToast();
    };

    confirm.addEventListener('click', () => {
        if (finishing) {
            return;
        }

        confirm.disabled = true;
        closeDialog(dialog);
    });

    dialog.addEventListener('close', finish, { once: true });
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            event.preventDefault();
        }
    });

    region.append(dialog);
    activeToast = dialog;
    openDialog(dialog);
}

function showNextToast() {
    if (activeToast || toastQueue.length === 0) {
        return;
    }

    presentToast(toastQueue.shift());
}

export function toast({ title, message = '', tone = 'default' }) {
    return new Promise((resolve) => {
        toastQueue.push({ title, message, tone, resolve });
        showNextToast();
    });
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
    const focusTarget = dialog.querySelector('[autofocus]')
        ?? dialog.querySelector('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled])');
    const ensureFocus = () => {
        if (!dialog.open || (document.activeElement && dialog.contains(document.activeElement))) {
            return;
        }

        focusTarget?.focus();
    };

    if (!panel || prefersReducedMotion()) {
        clearDialogStyles(dialog);
        ensureFocus();

        return;
    }

    const parts = dialogParts(panel);

    gsap.killTweensOf([panel, ...parts]);

    const timeline = gsap.timeline({ onComplete: ensureFocus });

    timeline.fromTo(
        panel,
        { opacity: 0, y: 14, scale: 0.965 },
        {
            opacity: 1,
            y: 0,
            scale: 1,
            duration: 0.32,
            ease: 'power3.out',
            clearProps: 'opacity,transform',
        },
    );

    if (parts.length > 0) {
        timeline.fromTo(
            parts,
            { opacity: 0, y: 12 },
            {
                opacity: 1,
                y: 0,
                duration: 0.32,
                stagger: 0.04,
                ease: 'power3.out',
                clearProps: 'opacity,transform',
            },
            0.04,
        );
    }

    ensureFocus();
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
        const isStatic = dialog.hasAttribute('data-dialog-static');

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog && !isStatic) {
                closeDialog(dialog);
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();

            if (!isStatic) {
                closeDialog(dialog);
            }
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
