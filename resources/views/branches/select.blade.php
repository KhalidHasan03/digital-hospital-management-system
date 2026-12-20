<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Administration</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">{{ __('Select Branch') }}</h1>
            <p class="mt-1 text-sm text-ink-500">Choose the active branch for this session.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4">
        @if ($currentBranch)
            <div class="ui-card flex items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="text-sm text-ink-500">Current branch</p>
                    <p class="mt-0.5 truncate font-semibold text-ink-900">
                        {{ $currentBranch->name }}
                        <span class="font-medium text-ink-400 tabular-nums">({{ $currentBranch->code }})</span>
                    </p>
                </div>
                <span class="ui-pill ui-pill-success">Active</span>
            </div>
        @else
            <div class="rounded-xl border border-warning-ring bg-warning-soft px-4 py-3 text-sm text-warning" role="status">
                No active branch is selected for this session.
            </div>
        @endif

        @if ($branches->isEmpty())
            <div class="rounded-xl border border-danger-ring bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">
                No active branch is assigned to your account. Contact an administrator.
            </div>
        @else
            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Branch Access</h2>
                        <p class="mt-1 text-sm text-ink-500">Your data and actions will be scoped to the selected branch.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('branches.switch') }}" class="ui-card-body space-y-5">
                    @csrf
                    <div>
                        <label for="branch_id" class="ui-label">{{ __('Active Branch') }}</label>
                        <div class="relative mt-1.5">
                            <select id="branch_id" name="branch_id" class="ui-input ui-select-custom h-11 pr-10" @error('branch_id') aria-invalid="true" @enderror>
                                <option value="">{{ __('Select a branch') }}</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('branch_id', $currentBranch?->id) == $branch->id)>
                                        {{ $branch->name }} ({{ $branch->code }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400">
                                <x-icons.chevron-down class="h-4 w-4" />
                            </span>
                        </div>
                        <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="ui-btn-primary">{{ __('Continue') }}</button>
                        @if (! $requiresSelection && $currentBranch)
                            <a href="{{ route('dashboard') }}" class="ui-btn-secondary">{{ __('Cancel') }}</a>
                        @endif
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
