@extends('layouts.app')

@section('title', 'Recommendations')

@section('content')
    <x-page-hero
        title="Choose your study program"
        subtitle="Save your study program in your profile to see recommendations."
    >
        <x-slot:aside>
            <x-button :href="$profileUrl" variant="primary" icon-after="arrow-right" data-recommendations-profile-link>
                Go to profile
            </x-button>
        </x-slot:aside>
    </x-page-hero>
@endsection

@push('dialogs')
    <dialog class="app-dialog" aria-labelledby="recommendations-setup-title" aria-describedby="recommendations-setup-description" data-recommendations-setup-dialog data-dialog-static>
        <div class="dialog-panel">
            <div class="dialog-header">
                <div>
                    <h2 class="dialog-title" id="recommendations-setup-title">Choose your study program</h2>
                    <p class="dialog-description" id="recommendations-setup-description">
                        Save a study program in your profile to see recommendations.
                    </p>
                </div>
            </div>
            <div class="dialog-footer">
                <x-button variant="secondary" data-dialog-close>Not now</x-button>
                <x-button :href="$profileUrl" variant="primary" icon-after="arrow-right" autofocus>Go to profile</x-button>
            </div>
        </div>
    </dialog>
@endpush
