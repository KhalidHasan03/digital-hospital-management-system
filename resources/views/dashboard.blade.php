<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Clinical Ledger</p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">{{ __('Dashboard') }}</h1>
                    <p class="mt-1 text-sm text-ink-500">Operational overview for the active branch.</p>
                </div>
                <p class="text-xs text-ink-400">Metrics may be cached for up to 2 minutes.</p>
            </div>
        </div>
    </x-slot>

    @php
        $widgets = app(\App\Support\Dashboard\WidgetRegistry::class)->all();
        $bloodStock = collect($widgets)->firstWhere('key', 'blood_bank.stock');
        $bloodStockData = $bloodStock && (empty($bloodStock['permission']) || auth()->user()?->can($bloodStock['permission']))
            ? value($bloodStock['resolver'])
            : null;
        $lowStock = collect($widgets)->firstWhere('key', 'pharmacy.low_stock');
        $nearExpiry = collect($widgets)->firstWhere('key', 'pharmacy.near_expiry');
        $lowStockData = $lowStock && (empty($lowStock['permission']) || auth()->user()?->can($lowStock['permission'])) ? value($lowStock['resolver']) : null;
        $nearExpiryData = $nearExpiry && (empty($nearExpiry['permission']) || auth()->user()?->can($nearExpiry['permission'])) ? value($nearExpiry['resolver']) : null;
        $alerts = collect($widgets)
            ->filter(fn ($widget) => in_array($widget['key'] ?? '', ['pharmacy.low_stock', 'pharmacy.near_expiry', 'dashboard.outstanding_dues'], true))
            ->filter(fn ($widget) => empty($widget['permission']) || auth()->user()?->can($widget['permission']))
            ->map(fn ($widget) => ['title' => $widget['title'], 'key' => $widget['key'], 'data' => value($widget['resolver'])])
            ->filter(fn ($widget) => (int) ($widget['data']['count'] ?? 0) > 0)
            ->values();
        $occupancy = $summary['occupancy'] ?? ['total' => 0, 'occupied' => 0, 'available' => 0, 'percent' => 0];
        $revenueAfterRefunds = max(0, (float) ($summary['net_revenue_mtd'] ?? 0));
        $revenueBeforeRefunds = $revenueAfterRefunds + max(0, (float) ($summary['refund_mtd'] ?? 0));
        $revenueRetention = $revenueBeforeRefunds > 0 ? ($revenueAfterRefunds / $revenueBeforeRefunds) * 100 : 0;
        $hasIncomeExpense = collect($monthly ?? [])->contains(fn ($row) => (float) ($row['income'] ?? 0) > 0 || (float) ($row['expense'] ?? 0) > 0);
        $incomeByModuleTotal = collect($incomeByModule ?? [])->sum(fn ($row) => (float) ($row['total'] ?? 0));
        $moduleColors = ['#0f766e', '#14b8a6', '#0ea5e9', '#64748b', '#f59e0b', '#e11d48', '#84cc16', '#6366f1'];
        $todayAppointments = collect($recent ?? [])->filter(fn ($a) => ($a['subject_type'] ?? '') === 'Appointment')->take(5)->values();
    @endphp

    <div class="space-y-6">
        @if($alerts->isNotEmpty())
            <section class="grid gap-3 lg:grid-cols-3" aria-label="Operational alerts">
                @foreach($alerts as $alert)
                    <div class="ui-card flex items-start gap-3 border-warning-ring bg-warning-soft/70 p-4">
                        <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.7 3.86a2 2 0 0 0-3.4 0Z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-semibold text-ink-900">{{ $alert['title'] }}</p>
                                <span class="ui-pill ui-pill-warning tabular-nums">{{ (int) ($alert['data']['count'] ?? 0) }}</span>
                            </div>
                            <p class="mt-1 text-sm text-ink-600">Requires attention in the active branch.</p>
                            @if(!empty($alert['data']['link']))
                                <a class="ui-link mt-2 inline-flex text-xs font-semibold" href="{{ $alert['data']['link'] }}">Review items</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Hospital summary">
            <article class="ui-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-ink-500">Revenue (MTD)</p>
                        <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['net_revenue_mtd'], 2) }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-soft text-success ring-1 ring-success-ring"><x-icons.receipt class="h-[18px] w-[18px]" /></span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 text-xs">
                    <span class="text-ink-500">Refunds</span>
                    <span class="font-medium text-ink-700 tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['refund_mtd'], 2) }}</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-success" style="width: {{ max(4, min(100, $revenueRetention)) }}%"></div>
                </div>
            </article>

            <article class="ui-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-ink-500">Bed Occupancy</p>
                        <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ number_format((float) ($occupancy['percent'] ?? 0), 1) }}%</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icons.bed-double class="h-[18px] w-[18px]" /></span>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Bed occupancy" aria-valuenow="{{ min(100, (float) ($occupancy['percent'] ?? 0)) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(0, (float) ($occupancy['percent'] ?? 0))) }}%"></div>
                </div>
                <p class="mt-3 text-xs text-ink-500 tabular-nums">{{ (int) ($occupancy['occupied'] ?? 0) }} occupied / {{ (int) ($occupancy['total'] ?? 0) }} total</p>
            </article>

            <article class="ui-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-ink-500">Today's Appointments</p>
                        <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ (int) $summary['appointments_today'] }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-info-soft text-info ring-1 ring-info-ring"><x-icons.calendar-check class="h-[18px] w-[18px]" /></span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="ui-pill ui-pill-success">Confirmed <span class="tabular-nums">{{ (int) $summary['appointments_confirmed'] }}</span></span>
                    <span class="ui-pill ui-pill-warning">Pending <span class="tabular-nums">{{ (int) $summary['appointments_pending'] }}</span></span>
                </div>
                <p class="mt-3 text-xs text-ink-500">Scheduled for {{ now()->format('M d, Y') }}</p>
            </article>

            <article class="ui-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-ink-500">Outstanding Bills</p>
                        <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $currencySymbol }} {{ number_format((float) $summary['outstanding_sum'], 2) }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-soft text-warning ring-1 ring-warning-ring"><x-icons.receipt class="h-[18px] w-[18px]" /></span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 text-xs">
                    <span class="text-ink-500">Open invoices</span>
                    <span class="font-semibold text-ink-800 tabular-nums">{{ (int) $summary['outstanding_count'] }}</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    @php($outstandingRatio = ((int) $summary['outstanding_count']) > 0 ? min(100, ((int) $summary['outstanding_count']) * 10) : 4)
                    <div class="h-full rounded-full bg-warning" style="width: {{ $outstandingRatio }}%"></div>
                </div>
            </article>
        </section>

        <script>window.hmsCharts = { monthlyIncomeExpense: @json($monthly), incomeByModule: @json($incomeByModule) };</script>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Operations overview">
            <article class="ui-card xl:col-span-5">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Today's Appointments</h2>
                        <p class="mt-1 text-sm text-ink-500">Latest appointment activity and queue status.</p>
                    </div>
                    @can('appointments.view')
                        <a href="{{ route('appointments.index') }}" class="ui-link text-sm font-semibold">View all</a>
                    @endcan
                </div>
                <div class="px-5 py-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-lg border border-ink-200 bg-slate-50/70 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-500">Today</p>
                            <p class="mt-2 text-xl font-semibold text-ink-900 tabular-nums">{{ (int) $summary['appointments_today'] }}</p>
                        </div>
                        <div class="rounded-lg border border-success-ring bg-success-soft/50 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-success">Confirmed</p>
                            <p class="mt-2 text-xl font-semibold text-ink-900 tabular-nums">{{ (int) $summary['appointments_confirmed'] }}</p>
                        </div>
                        <div class="rounded-lg border border-warning-ring bg-warning-soft/50 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-warning">Pending</p>
                            <p class="mt-2 text-xl font-semibold text-ink-900 tabular-nums">{{ (int) $summary['appointments_pending'] }}</p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse($todayAppointments as $item)
                            <div class="flex items-start justify-between gap-3 rounded-lg border border-ink-100 px-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink-900">{{ $item['description'] ?: 'Appointment activity' }}</p>
                                    <p class="mt-1 text-xs text-ink-500">{{ $item['causer'] ?: 'System' }} · <span class="tabular-nums">{{ $item['created_at'] ?: '-' }}</span></p>
                                </div>
                                <x-ui.status-pill status="scheduled" label="Logged" />
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-ink-200 bg-slate-50/60 px-4 py-6 text-center">
                                <p class="text-sm font-medium text-ink-800">No appointment activity recorded yet.</p>
                                <p class="mt-1 text-xs text-ink-500">New appointment events will appear here.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </article>

            <article class="ui-card xl:col-span-3">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Bed Occupancy</h2>
                        <p class="mt-1 text-sm text-ink-500">Live bed utilization.</p>
                    </div>
                    @can('beds.view')
                        <a href="{{ route('beds.status') }}" class="ui-link text-sm font-semibold">Open</a>
                    @endcan
                </div>
                <div class="px-5 py-5">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <p class="text-3xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ number_format((float) ($occupancy['percent'] ?? 0), 1) }}%</p>
                            <p class="mt-1 text-sm text-ink-500">Occupancy rate</p>
                        </div>
                        <span class="ui-pill {{ ((float) ($occupancy['percent'] ?? 0)) >= 85 ? 'ui-pill-danger' : (((float) ($occupancy['percent'] ?? 0)) >= 60 ? 'ui-pill-warning' : 'ui-pill-success') }}">
                            {{ ((float) ($occupancy['percent'] ?? 0)) >= 85 ? 'High' : (((float) ($occupancy['percent'] ?? 0)) >= 60 ? 'Moderate' : 'Stable') }}
                        </span>
                    </div>
                    <div class="mt-5 h-3 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ min(100, max(0, (float) ($occupancy['percent'] ?? 0))) }}%"></div>
                    </div>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Occupied beds</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ (int) ($occupancy['occupied'] ?? 0) }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Available beds</dt><dd class="font-semibold text-success tabular-nums">{{ (int) ($occupancy['available'] ?? 0) }}</dd></div>
                        <div class="flex items-center justify-between gap-3 border-t border-ink-100 pt-3"><dt class="text-ink-500">Total active beds</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ (int) ($occupancy['total'] ?? 0) }}</dd></div>
                    </dl>
                </div>
            </article>

            <article class="ui-card xl:col-span-4">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Medicines Stock & Expiry</h2>
                        <p class="mt-1 text-sm text-ink-500">Low stock and near-expiry alerts.</p>
                    </div>
                    @can('pharmacy.view')
                        <a href="{{ route('pharmacy.alerts.index') }}" class="ui-link text-sm font-semibold">Open alerts</a>
                    @endcan
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2 xl:grid-cols-1">
                    <div class="rounded-lg border border-ink-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-ink-900">Low Stock</p>
                            <span class="ui-pill {{ (int) ($lowStockData['count'] ?? 0) > 0 ? 'ui-pill-warning' : 'ui-pill-success' }} tabular-nums">{{ (int) ($lowStockData['count'] ?? 0) }}</span>
                        </div>
                        <div class="mt-3 space-y-2">
                            @forelse(($lowStockData['items'] ?? []) as $item)
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="truncate text-ink-600">{{ $item }}</span>
                                </div>
                            @empty
                                <p class="text-sm text-ink-500">No low-stock medicines.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="rounded-lg border border-ink-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-ink-900">Near Expiry (30 days)</p>
                            <span class="ui-pill {{ (int) ($nearExpiryData['count'] ?? 0) > 0 ? 'ui-pill-danger' : 'ui-pill-success' }} tabular-nums">{{ (int) ($nearExpiryData['count'] ?? 0) }}</span>
                        </div>
                        <div class="mt-3 space-y-2">
                            @forelse(($nearExpiryData['items'] ?? []) as $item)
                                <div class="text-sm text-ink-600">{{ $item }}</div>
                            @empty
                                <p class="text-sm text-ink-500">No batches nearing expiry.</p>
                            @endforelse
                        </div>
                    </div>
                    @if(!$lowStockData && !$nearExpiryData)
                        <p class="text-sm text-ink-500">Pharmacy alerts are not available for your account.</p>
                    @endif
                </div>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Analytics">
            <article class="ui-card p-5 sm:p-6 xl:col-span-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="ui-kicker">Finance</p>
                        <h2 class="mt-1 text-base font-semibold text-ink-900">Yearly Income vs Expense</h2>
                        <p class="mt-1 text-sm text-ink-500">Monthly recorded income and expense trend.</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-ink-500">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-success"></span>Income</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-warning"></span>Expense</span>
                    </div>
                </div>
                <div class="mt-5 h-72 sm:h-80">
                    @if($hasIncomeExpense)
                        <canvas id="hms-income-expense-chart" role="img" aria-label="Income and expense by month"></canvas>
                    @else
                        <div class="flex h-full items-center justify-center rounded-lg border border-dashed border-ink-200 bg-slate-50/60 px-6 text-center">
                            <div>
                                <p class="text-sm font-semibold text-ink-800">No income or expense data yet</p>
                                <p class="mt-1 text-sm text-ink-500">The trend chart will appear when payments or expenses are recorded.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </article>

            <article class="ui-card p-5 sm:p-6 xl:col-span-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="ui-kicker">Revenue Mix</p>
                        <h2 class="mt-1 text-base font-semibold text-ink-900">Monthly Income Overview</h2>
                        <p class="mt-1 text-sm text-ink-500">Income distribution by module.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $currencySymbol }} {{ number_format((float) $incomeByModuleTotal, 2) }}</span>
                </div>
                <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,220px)_1fr] lg:items-center">
                    <div class="mx-auto h-56 w-full max-w-[240px]">
                        @if($incomeByModuleTotal > 0)
                            <canvas id="hms-income-module-chart" role="img" aria-label="Income distribution by module"></canvas>
                        @else
                            <div class="flex h-full items-center justify-center rounded-full border border-dashed border-ink-200 bg-slate-50/70">
                                <div class="text-center">
                                    <p class="text-sm font-semibold text-ink-800">No module income</p>
                                    <p class="mt-1 text-xs text-ink-500">Recorded payments will populate this chart.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-2.5">
                        @forelse(collect($incomeByModule ?? []) as $index => $row)
                            @php($amount = (float) ($row['total'] ?? 0))
                            @php($percent = $incomeByModuleTotal > 0 ? ($amount / $incomeByModuleTotal) * 100 : 0)
                            <div class="flex items-center gap-3">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $moduleColors[$index % count($moduleColors)] }}"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <span class="truncate text-ink-600">{{ $row['label'] ?? 'Module' }}</span>
                                        <span class="shrink-0 font-medium text-ink-900 tabular-nums">{{ $currencySymbol }} {{ number_format($amount, 2) }}</span>
                                    </div>
                                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full" style="width: {{ max($amount > 0 ? 3 : 0, $percent) }}%; background-color: {{ $moduleColors[$index % count($moduleColors)] }}"></div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-ink-500">No module income data available.</p>
                        @endforelse
                    </div>
                </div>
            </article>
        </section>

        @if($bloodStockData)
            <section class="ui-card p-5 sm:p-6" aria-labelledby="blood-stock-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="ui-kicker">Blood Bank</p>
                        <h2 id="blood-stock-heading" class="mt-1 text-base font-semibold text-ink-900">Blood Stock (ABO / Rh)</h2>
                        <p class="mt-1 text-sm text-ink-500"><span class="font-medium text-ink-700 tabular-nums">{{ (int) ($bloodStockData['count'] ?? 0) }}</span> available bags across groups.</p>
                    </div>
                    @if(!empty($bloodStockData['link']))<a href="{{ $bloodStockData['link'] }}" class="ui-link text-sm font-semibold">Open blood bank</a>@endif
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
                    @forelse($bloodStockData['items'] ?? [] as $item)
                        @php([$group, $units] = array_pad(explode(':', $item, 2), 2, '0'))
                        @php($group = trim($group))
                        @php($count = (int) trim((string) $units))
                        @php($bloodCardStyles = [
                            'A+' => ['border-rose-300 bg-rose-50', 'text-rose-700', 'bg-rose-500'],
                            'A-' => ['border-orange-300 bg-orange-50', 'text-orange-700', 'bg-orange-500'],
                            'B+' => ['border-amber-300 bg-amber-50', 'text-amber-700', 'bg-amber-500'],
                            'B-' => ['border-emerald-300 bg-emerald-50', 'text-emerald-700', 'bg-emerald-500'],
                            'AB+' => ['border-sky-300 bg-sky-50', 'text-sky-700', 'bg-sky-500'],
                            'AB-' => ['border-indigo-300 bg-indigo-50', 'text-indigo-700', 'bg-indigo-500'],
                            'O+' => ['border-violet-300 bg-violet-50', 'text-violet-700', 'bg-violet-500'],
                            'O-' => ['border-cyan-300 bg-cyan-50', 'text-cyan-700', 'bg-cyan-500'],
                        ][$group] ?? ['border-ink-200 bg-slate-50/60', 'text-ink-500', 'bg-slate-300'])
                        <div class="rounded-xl border {{ $bloodCardStyles[0] }} px-3 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wide {{ $bloodCardStyles[1] }}">{{ $group }}</p>
                                <span class="h-2 w-2 rounded-full {{ $bloodCardStyles[2] }} {{ $count > 0 ? '' : 'opacity-35' }}"></span>
                            </div>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $count }}</p>
                            <p class="text-xs text-ink-500">bags available</p>
                        </div>
                    @empty
                        <div class="col-span-full rounded-lg border border-dashed border-ink-200 bg-slate-50/60 px-4 py-6 text-center">
                            <p class="text-sm font-medium text-ink-800">No blood stock data available.</p>
                            <p class="mt-1 text-xs text-ink-500">Blood group availability will appear once stock is recorded.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        @endif

        <section class="ui-card overflow-hidden" aria-labelledby="activity-heading">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink-200 px-5 py-4 sm:px-6">
                <div>
                    <p class="ui-kicker">Audit Trail</p>
                    <h2 id="activity-heading" class="mt-1 text-base font-semibold text-ink-900">Recent Activity</h2>
                    <p class="mt-1 text-sm text-ink-500">Latest recorded actions in the active branch context.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ count($recent ?? []) }} records</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[720px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Time</th>
                            <th scope="col" class="ui-th">User</th>
                            <th scope="col" class="ui-th">Action</th>
                            <th scope="col" class="ui-th">Subject</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($recent as $a)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap text-ink-500 tabular-nums">{{ $a['created_at'] ?: '-' }}</td>
                                <td class="ui-td whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-50 text-[10px] font-bold text-brand-700 ring-1 ring-brand-100">{{ strtoupper(substr($a['causer'] ?? 'S', 0, 1)) }}</span>
                                        <span class="font-medium text-ink-800">{{ $a['causer'] ?? 'System' }}</span>
                                    </div>
                                </td>
                                <td class="ui-td">
                                    <p class="font-medium text-ink-900">{{ $a['description'] ?: 'Activity recorded' }}</p>
                                </td>
                                <td class="ui-td whitespace-nowrap text-ink-600">
                                    <span class="ui-pill ui-pill-neutral">{{ $a['subject_type'] ?: 'Record' }}</span>
                                    <span class="ml-2 text-xs text-ink-500 tabular-nums">#{{ $a['subject_id'] ?? '-' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10">
                                    <x-ui.empty-state title="No recent activity" description="Actions will appear here as users work in the system." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
