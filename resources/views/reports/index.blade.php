<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Reports</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            <a class="text-indigo-600 underline" href="{{ route('reports.income-by-module') }}">Income by module</a>
            <a class="text-indigo-600 underline" href="{{ route('reports.outstanding-dues') }}">Outstanding dues by patient</a>
            <a class="text-indigo-600 underline" href="{{ route('reports.pharmacy-stock-expiry') }}">Pharmacy stock & expiry</a>
            <a class="text-indigo-600 underline" href="{{ route('reports.daily-collection-cashier') }}">Daily collection by cashier</a>
            <a class="text-indigo-600 underline" href="{{ route('reports.ipd-census') }}">IPD census (admitted/discharged)</a>
            <a class="text-indigo-600 underline" href="{{ route('reports.appointment-opd-volume') }}">Appointment & OPD volume by doctor</a>
        </div>
    </div></div></div>
</x-app-layout>
