<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title }}</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <form method="GET" class="flex flex-wrap gap-3 items-end mb-4 text-sm">
            <label>From <input type="date" name="from" value="{{ $from }}" class="rounded border-gray-300"></label>
            <label>To <input type="date" name="to" value="{{ $to }}" class="rounded border-gray-300"></label>
            <x-primary-button>Filter</x-primary-button>
            @if(request()->filled('from') || request()->filled('to'))<a class="ui-link text-sm" href="{{ url()->current() }}">Reset filters</a>@endif
            <a class="underline text-indigo-600" href="{{ url()->current() }}?from={{ $from }}&to={{ $to }}&export=csv">CSV/Excel</a>
            <a class="underline text-indigo-600" href="{{ url()->current() }}?from={{ $from }}&to={{ $to }}&export=pdf">PDF</a>
            <a class="underline text-gray-600" href="{{ route('reports.index') }}">Back</a>
        </form>
        {{ $slot }}
    </div></div></div>
</x-app-layout>
