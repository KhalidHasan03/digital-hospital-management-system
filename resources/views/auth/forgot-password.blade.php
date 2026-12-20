<x-guest-layout>
    <div class="mb-6">
        <p class="ui-kicker">Password recovery</p>
        <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Forgot your password?</h1>
        <p class="mt-2 text-sm text-ink-500">
            {{ __('No problem. Enter your email address and we will send a password reset link.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end pt-2">
            <x-primary-button>
                {{ __('Email Password Reset Link') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
