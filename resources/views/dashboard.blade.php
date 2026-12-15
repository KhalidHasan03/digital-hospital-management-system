<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Revenue (MTD)</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">৳{{ number_format((float) $summary['net_revenue_mtd'], 2) }}</div>
                    <div class="text-xs text-gray-400 mt-1">Refunds: ৳{{ number_format((float) $summary['refund_mtd'], 2) }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Bed Occupancy</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">{{ $summary['occupancy']['percent'] }}%</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $summary['occupancy']['occupied'] }} / {{ $summary['occupancy']['total'] }} occupied ({{ $summary['occupancy']['available'] }} available)</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Today's Appointments</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">{{ $summary['appointments_today'] }}</div>
                    <div class="text-xs text-gray-400 mt-1">Confirmed/Done: {{ $summary['appointments_confirmed'] }} · Pending: {{ $summary['appointments_pending'] }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="text-sm text-gray-500">Outstanding Dues</div>
                    <div class="mt-2 text-2xl font-semibold text-gray-800">৳{{ number_format((float) $summary['outstanding_sum'], 2) }}</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $summary['outstanding_count'] }} invoice(s)</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="font-medium text-gray-800 mb-3">12-Month Income vs Expense</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead><tr class="border-b text-left"><th class="py-1">Month</th><th class="py-1 text-right">Income</th><th class="py-1 text-right">Expense</th></tr></thead>
                            <tbody>
                            @foreach($monthly as $row)
                                <tr class="border-b">
                                    <td class="py-1">{{ $row['month'] }}</td>
                                    <td class="py-1 text-right">৳{{ number_format((float)$row['income'],2) }}</td>
                                    <td class="py-1 text-right">৳{{ number_format((float)$row['expense'],2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-xs text-gray-400 mt-2">Expense side will populate in Phase 7 (Finance).</div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <div class="font-medium text-gray-800 mb-3">Income by Module</div>
                    <table class="min-w-full text-sm">
                        <thead><tr class="border-b text-left"><th class="py-1">Module</th><th class="py-1 text-right">Income</th></tr></thead>
                        <tbody>
                        @foreach($incomeByModule as $row)
                            <tr class="border-b">
                                <td class="py-1">{{ $row['label'] }}</td>
                                <td class="py-1 text-right">৳{{ number_format((float)$row['total'],2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @php
                $widgets = app(\App\Support\Dashboard\WidgetRegistry::class)->all();
            @endphp
            @if($widgets)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($widgets as $widget)
                    @if(empty($widget['permission']) || auth()->user()?->can($widget['permission']))
                        @php $data = value($widget['resolver']); @endphp
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                            <div class="text-sm text-gray-500">{{ $widget['title'] }}</div>
                            @if(isset($data['count']))
                                <div class="mt-2 text-2xl font-semibold text-gray-800">{{ $data['count'] }}</div>
                            @endif
                            @if(!empty($data['items']))
                                <ul class="mt-3 text-sm text-gray-700 space-y-1">
                                    @foreach($data['items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if(!empty($data['link']))
                                <a class="inline-block mt-3 text-indigo-600 text-sm" href="{{ $data['link'] }}">Open</a>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                <div class="font-medium text-gray-800 mb-3">Recent Activity</div>
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="py-1">Time</th><th class="py-1">User</th><th class="py-1">Action</th><th class="py-1">Subject</th></tr></thead>
                    <tbody>
                    @forelse($recent as $a)
                        <tr class="border-b">
                            <td class="py-1 text-gray-500">{{ $a['created_at'] }}</td>
                            <td class="py-1">{{ $a['causer'] ?? '-' }}</td>
                            <td class="py-1">{{ $a['description'] }}</td>
                            <td class="py-1">{{ $a['subject_type'] }} #{{ $a['subject_id'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-gray-500">No recent activity.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
