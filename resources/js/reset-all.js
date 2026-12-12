import { requestJson } from './http';
import { closeDialog, openDialog, toast } from './ui';

const REDIRECT_DELAY = 900;

export function initResetAll() {
    const dialog = document.querySelector('[data-reset-all-dialog]');
    const triggers = document.querySelectorAll('[data-reset-all]');

    if (!dialog || triggers.length === 0) {
        return;
    }

    const confirm = dialog.querySelector('[data-reset-all-confirm]');
    const endpoint = dialog.dataset.resetUrl;

    if (!confirm || !endpoint) {
        return;
    }

    let resetting = false;

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', () => openDialog(dialog));
    });

    confirm.addEventListener('click', async () => {
        if (resetting) {
            return;
        }

        resetting = true;
        confirm.disabled = true;

        try {
            const payload = await requestJson(endpoint, { method: 'DELETE' });

            closeDialog(dialog);
            toast({
                title: 'All data reset',
                message: payload?.message ?? 'Your profile, curriculum, and study plan were cleared.',
            });

            window.setTimeout(() => {
                window.location.assign(payload?.redirect ?? window.location.href);
            }, REDIRECT_DELAY);
        } catch (error) {
            resetting = false;
            confirm.disabled = false;
            toast({
                title: 'Could not reset data',
                message: error.message,
                tone: 'error',
            });
        }
    });
}
