<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-ink-900">Select a branch</h1>
    </x-slot>

    <div class="mx-auto max-w-xl space-y-4">
        <p class="text-sm text-ink-600">Choose the branch you want to work in.</p>

        @if ($errors->has('branch_id'))
            <p class="text-sm text-danger">{{ $errors->first('branch_id') }}</p>
        @endif

        @forelse ($branches as $branch)
            <form method="POST" action="{{ route('branches.switch') }}" class="ui-card flex items-center justify-between gap-4 p-4">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                <span class="font-medium text-ink-900">{{ $branch->name }}</span>
                <button type="submit" class="ui-btn-primary">Select</button>
            </form>
        @empty
            <div class="ui-card p-4 text-sm text-ink-600">No active branches are available to this account.</div>
        @endforelse
    </div>
</x-app-layout>
