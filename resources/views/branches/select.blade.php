<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Select Branch') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 space-y-4">
                    @if ($currentBranch)
                        <p class="text-sm text-gray-600">Current branch: <span class="font-medium text-gray-900">{{ $currentBranch->name }} ({{ $currentBranch->code }})</span></p>
                    @else
                        <p class="text-sm text-amber-700">No active branch is selected for this session.</p>
                    @endif

                    @if ($branches->isEmpty())
                        <p class="text-sm text-red-700">No active branch is assigned to your account. Contact an administrator.</p>
                    @else
                        <form method="POST" action="{{ route('branches.switch') }}" class="space-y-4">
                            @csrf
                            <div>
                                <x-input-label for="branch_id" :value="__('Active Branch')" />
                                <select id="branch_id" name="branch_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">{{ __('Select a branch') }}</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(old('branch_id', $currentBranch?->id) == $branch->id)>
                                            {{ $branch->name }} ({{ $branch->code }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            </div>

                            <div class="flex items-center gap-3">
                                <x-primary-button>{{ __('Continue') }}</x-primary-button>
                                @if (! $requiresSelection && $currentBranch)
                                    <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 underline">Cancel</a>
                                @endif
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
