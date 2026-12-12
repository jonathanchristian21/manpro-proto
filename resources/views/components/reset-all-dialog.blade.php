<dialog
    class="app-dialog"
    id="reset-all-dialog"
    aria-labelledby="reset-all-dialog-title"
    aria-describedby="reset-all-dialog-description"
    data-reset-all-dialog
    data-reset-url="{{ route('reset.all') }}"
>
    <div class="dialog-panel">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="reset-all-dialog-title">Reset all data?</h2>
                <p class="dialog-description" id="reset-all-dialog-description">
                    This clears your profile details, every recorded course, your elective selections, and your study plan.
                </p>
            </div>
            <button type="button" class="dialog-close" aria-label="Close reset all dialog" data-dialog-close>
                <x-icon name="close" :size="18" />
            </button>
        </div>
        <div class="dialog-body">
            <p class="body-copy">This cannot be undone.</p>
        </div>
        <div class="dialog-footer">
            <x-button type="button" variant="secondary" data-dialog-close>Keep my data</x-button>
            <x-button type="button" variant="danger" icon="trash" data-reset-all-confirm>Reset all</x-button>
        </div>
    </div>
</dialog>
