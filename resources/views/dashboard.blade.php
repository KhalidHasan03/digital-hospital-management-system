<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Revenue (MTD)</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">$0.00</div>
                    <div class="text-xs text-gray-400 mt-1">Widget registered in Phase 6</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Bed Occupancy</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">0%</div>
                    <div class="text-xs text-gray-400 mt-1">Widget registered in Phase 4</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Today's Appointments</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">0</div>
                    <div class="text-xs text-gray-400 mt-1">Widget registered in Phase 3</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Outstanding Bills</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">$0.00</div>
                    <div class="text-xs text-gray-400 mt-1">Widget registered in Phase 2</div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="font-medium">Smart Hospital & Research Center</div>
                    <p class="mt-2 text-sm text-gray-600">Phase 0 foundation is active. Use the sidebar to access modules as they are enabled.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
