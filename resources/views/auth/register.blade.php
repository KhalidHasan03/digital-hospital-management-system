<x-guest-layout>
    <div class="mb-8">
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-teal-700">Account setup</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Create your account</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Register to access the hospital management workspace.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-600">Full Name</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                class="mt-2 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                placeholder="Enter your full name"
            >
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <label for="email" class="block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-600">Email Address</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autocomplete="username"
                class="mt-2 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                placeholder="name@hospital.com"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-600">Password</label>
            <div class="relative mt-2">
                <input
                    id="password"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    class="block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 pr-11 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                    placeholder="Create a password"
                >
                <button
                    type="button"
                    @click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-600 focus:outline-none"
                    :aria-label="show ? 'Hide password' : 'Show password'"
                >
                    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.5 10s2.5-4.5 7.5-4.5 7.5 4.5 7.5 4.5-2.5 4.5-7.5 4.5S2.5 10 2.5 10Z" />
                        <circle cx="10" cy="10" r="2.5" stroke-width="1.5" />
                    </svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3l14 14M8.2 8.3A2.5 2.5 0 0 0 10 12.5c.67 0 1.28-.27 1.73-.7M6.23 6.27C3.73 7.48 2.5 10 2.5 10s2.5 4.5 7.5 4.5c1.35 0 2.58-.33 3.68-.82M9.2 5.56c.26-.04.53-.06.8-.06 5 0 7.5 4.5 7.5 4.5a12.4 12.4 0 0 1-2.93 3.3" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div x-data="{ show: false }">
            <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-600">Confirm Password</label>
            <div class="relative mt-2">
                <input
                    id="password_confirmation"
                    :type="show ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    class="block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 pr-11 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                    placeholder="Confirm your password"
                >
                <button
                    type="button"
                    @click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-600 focus:outline-none"
                    :aria-label="show ? 'Hide password' : 'Show password'"
                >
                    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.5 10s2.5-4.5 7.5-4.5 7.5 4.5 7.5 4.5-2.5 4.5-7.5 4.5S2.5 10 2.5 10Z" />
                        <circle cx="10" cy="10" r="2.5" stroke-width="1.5" />
                    </svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3l14 14M8.2 8.3A2.5 2.5 0 0 0 10 12.5c.67 0 1.28-.27 1.73-.7M6.23 6.27C3.73 7.48 2.5 10 2.5 10s2.5 4.5 7.5 4.5c1.35 0 2.58-.33 3.68-.82M9.2 5.56c.26-.04.53-.06.8-.06 5 0 7.5 4.5 7.5 4.5a12.4 12.4 0 0 1-2.93 3.3" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="mt-2 inline-flex h-11 w-full items-center justify-center rounded-md bg-[#0D9488] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
            {{ __('Create Account') }}
        </button>

        <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-5 text-sm">
            <a class="font-medium text-teal-700 transition hover:text-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:ring-offset-2 rounded-sm" href="{{ route('login') }}">
                {{ __('Already registered? Sign In') }}
            </a>
            <a class="font-medium text-teal-700 transition hover:text-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:ring-offset-2 rounded-sm" href="{{ url('/') }}">
                {{ __('Back to Home') }}
            </a>
        </div>
    </form>
</x-guest-layout>
