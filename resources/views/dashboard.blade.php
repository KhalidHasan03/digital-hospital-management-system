<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">Clinical Ledger</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">{{ __('Dashboard') }}</h1>
        </div>
    </x-slot>

    @php
        $widgets = app(\App\Support\Dashboard\WidgetRegistry::class)->all();
        $bloodStock = collect($widgets)->firstWhere('key', 'blood_bank.stock');
        $bloodStockData = $bloodStock && (empty($bloodStock['permission']) || auth()->user()?->can($bloodStock['permission']))
            ? value($bloodStock['resolver'])
            : null;
        $widgetAlerts = collect($widgets)
            ->filter(fn ($widget) => in_array($widget['key'] ?? '', ['pharmacy.low_stock', 'pharmacy.near_expiry', 'dashboard.outstanding_dues'], true))
            ->filter(fn ($widget) => empty($widget['permission']) || auth()->user()?->can($widget['permission']))
            ->map(fn ($widget) => ['title' => $widget['title'], 'data' => value($widget['resolver'])])
            ->filter(fn ($widget) => (int) ($widget['data']['count'] ?? 0) > 0)
            ->values();
        $summaryWidgets = collect($widgets)
            ->reject(fn ($widget) => ($widget['key'] ?? '') === 'blood_bank.stock')
            ->filter(fn ($widget) => empty($widget['permission']) || auth()->user()?->can($widget['permission']))
            ->map(fn ($widget) => ['title' => $widget['title'], 'data' => value($widget['resolver'])])
            ->values();
    @endphp

    <div class="space-y-6">
        <p class="text-xs text-ink-400">Dashboard metrics may be cached for up to 2 minutes.</p>
        @if($widgetAlerts->isNotEmpty())
            <section class="grid gap-3 lg:grid-cols-3" aria-label="Operational alerts">
                @foreach($widgetAlerts as $alert)
                    <div class="ui-card flex items-start gap-3 border-warning/30 bg-warning/5 p-4">
                        <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.7 3.86a2 2 0 0 0-3.4 0Z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink-900">{{ $alert['title'] }}</p>
                            <p class="mt-0.5 text-sm text-ink-600">{{ $alert['data']['count'] }} item(s) need attention.</p>
                            @if(!empty($alert['data']['link']))
                                <a class="ui-link mt-1 inline-block text-xs font-semibold" href="{{ $alert['data']['link'] }}">Review items</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Hospital summary">
            <article class="ui-card p-5">
                <div class="flex items-center justify-between gap-3"><p class="text-sm font-medium text-ink-500">Revenue (MTD)</p><span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icons.receipt class="h-[18px] w-[18px]" /></span></div>
                <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['net_revenue_mtd'], 2) }}</p>
                <p class="mt-2 text-xs text-ink-500">Refunds: <span class="tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['refund_mtd'], 2) }}</span></p>
            </article>
            <article class="ui-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-sm font-medium text-ink-500"><x-icons.bed-double class="h-4 w-4 text-brand-700" />Bed Occupancy</p>
                    <span class="text-sm font-semibold text-brand-700 tabular-nums">{{ $summary['occupancy']['percent'] }}%</span>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-ink-100" role="progressbar" aria-label="Bed occupancy" aria-valuenow="{{ min(100, (float) $summary['occupancy']['percent']) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(0, (float) $summary['occupancy']['percent'])) }}%"></div>
                </div>
                <p class="mt-3 text-xs text-ink-500 tabular-nums">{{ $summary['occupancy']['occupied'] }} / {{ $summary['occupancy']['total'] }} occupied · {{ $summary['occupancy']['available'] }} available</p>
            </article>
            <article class="ui-card p-5">
                <div class="flex items-center justify-between gap-3"><p class="text-sm font-medium text-ink-500">Today's Appointments</p><span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icons.calendar-check class="h-[18px] w-[18px]" /></span></div>
                <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $summary['appointments_today'] }}</p>
                <p class="mt-2 text-xs text-ink-500">Confirmed / done: <span class="tabular-nums">{{ $summary['appointments_confirmed'] }}</span> · Pending: <span class="tabular-nums">{{ $summary['appointments_pending'] }}</span></p>
            </article>
            <article class="ui-card p-5">
                <div class="flex items-center justify-between gap-3"><p class="text-sm font-medium text-ink-500">Outstanding Dues</p><span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-warning/10 text-warning"><x-icons.receipt class="h-[18px] w-[18px]" /></span></div>
                <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['outstanding_sum'], 2) }}</p>
                <p class="mt-2 text-xs text-ink-500"><span class="tabular-nums">{{ $summary['outstanding_count'] }}</span> invoice(s)</p>
            </article>
        </section>

        <script>window.hmsCharts = { monthlyIncomeExpense: @json($monthly), incomeByModule: @json($incomeByModule) };</script>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-2" aria-label="Income analytics">
            <article class="ui-card p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-ink-900">12-Month Income vs Expense</h2>
                    <p class="mt-1 text-sm text-ink-500">Monthly totals from recorded transactions</p>
                </div>
                <div class="h-72"><canvas id="hms-income-expense-chart" role="img" aria-label="Income and expense by month"></canvas></div>
            </article>
            <article class="ui-card p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-ink-900">Income by Module</h2>
                    <p class="mt-1 text-sm text-ink-500">Distribution of recorded income</p>
                </div>
                <div class="h-72"><canvas id="hms-income-module-chart" role="img" aria-label="Income distribution by module"></canvas></div>
            </article>
        </section>

        @if($bloodStockData)
            <section class="ui-card p-5 sm:p-6" aria-labelledby="blood-stock-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 id="blood-stock-heading" class="text-base font-semibold text-ink-900">Blood Stock by Group</h2>
                        <p class="mt-1 text-sm text-ink-500"><span class="tabular-nums">{{ $bloodStockData['count'] ?? 0 }}</span> available bags</p>
                    </div>
                    @if(!empty($bloodStockData['link']))<a href="{{ $bloodStockData['link'] }}" class="ui-link text-sm font-semibold">Open blood bank</a>@endif
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
                    @forelse($bloodStockData['items'] ?? [] as $item)
                        @php([$group, $units] = array_pad(explode(':', $item, 2), 2, '0'))
                        <div class="rounded-lg border border-ink-200 bg-canvas px-3 py-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ trim($group) }}</p>
                            <p class="mt-1 text-xl font-semibold text-ink-900 tabular-nums">{{ trim($units) }}</p>
                            <p class="text-xs text-ink-500">bags</p>
                        </div>
                    @empty
                        <p class="col-span-full text-sm text-ink-500">No blood group stock data available.</p>
                    @endforelse
                </div>
            </section>
        @endif

        @if($summaryWidgets->isNotEmpty())
            <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="Operational summaries">
                @foreach($summaryWidgets as $widget)
                    <article class="ui-card p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-sm font-semibold text-ink-700">{{ $widget['title'] }}</h2>
                            @if(isset($widget['data']['count']))<span class="text-xl font-semibold text-ink-900 tabular-nums">{{ $widget['data']['count'] }}</span>@endif
                        </div>
                        @if(!empty($widget['data']['items']))
                            <ul class="mt-3 space-y-2 text-sm text-ink-600">
                                @foreach($widget['data']['items'] as $item)<li class="border-t border-ink-100 pt-2">{{ $item }}</li>@endforeach
                            </ul>
                        @endif
                        @if(!empty($widget['data']['link']))<a class="ui-link mt-4 inline-block text-sm font-semibold" href="{{ $widget['data']['link'] }}">Open</a>@endif
                    </article>
                @endforeach
            </section>
        @endif

        <section class="ui-card overflow-hidden" aria-labelledby="activity-heading">
            <div class="border-b border-ink-200 px-5 py-4 sm:px-6">
                <h2 id="activity-heading" class="text-base font-semibold text-ink-900">Recent Activity</h2>
                <p class="mt-1 text-sm text-ink-500">Latest recorded actions</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-ink-200 text-sm">
                    <thead class="bg-canvas text-left text-xs font-semibold uppercase tracking-wide text-ink-500">
                        <tr><th scope="col" class="px-5 py-3">Time</th><th scope="col" class="px-5 py-3">User</th><th scope="col" class="px-5 py-3">Action</th><th scope="col" class="px-5 py-3">Subject</th></tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($recent as $a)
                            <tr class="hover:bg-canvas/70">
                                <td class="whitespace-nowrap px-5 py-3 text-ink-500 tabular-nums">{{ $a['created_at'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-700">{{ $a['causer'] ?? '-' }}</td>
                                <td class="px-5 py-3 font-medium text-ink-900">{{ $a['description'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-600">{{ $a['subject_type'] }} <span class="tabular-nums">#{{ $a['subject_id'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-ink-500">No recent activity.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
