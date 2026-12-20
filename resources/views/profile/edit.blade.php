<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Account</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">
                {{ __('Profile') }}
            </h2>
        </div>
    </x-slot>

    <div class="max-w-5xl space-y-4">
        <div class="ui-card">
            <div class="ui-card-body sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
        </div>

        <div class="ui-card">
            <div class="ui-card-body sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>

        <div class="ui-card border-danger/20">
            <div class="ui-card-body sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
