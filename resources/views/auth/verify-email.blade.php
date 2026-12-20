<x-guest-layout>
    <div class="mb-6">
        <p class="ui-kicker">Email verification</p>
        <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Verify your email address</h1>
        <p class="mt-2 text-sm text-ink-500">
            {{ __('Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you. If you didn\'t receive the email, we can send another.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-ui.banner variant="success" class="mb-4">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </x-ui.banner>
    @endif

    <div class="mt-6 flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-sm font-medium text-ink-600 underline-offset-2 hover:text-ink-900 hover:underline rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500/30">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
