<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Clinical / Appointment</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Appointment {{ $appointment->appointment_no }}</h1>
                    <x-ui.status-pill :status="(string) $appointment->status" :label="str($appointment->status ?: 'unknown')->replace('_',' ')->title()" />
                </div>
                <p class="mt-1 text-sm text-ink-500">Appointment details, status changes, and linked billing.</p>
            </div>
            <a href="{{ route('opd.visits.create',['appointment_id'=>$appointment->id]) }}" class="ui-btn-primary">Register OPD Visit</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
        @endif

        @if($errors->any())
            <x-ui.banner tone="danger">
                <p class="font-semibold">Please correct the highlighted fields.</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </x-ui.banner>
        @endif

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Appointment details</h2>
                    <p class="mt-1 text-sm text-ink-500">Scheduled visit information and case reference.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Appointment No</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ $appointment->appointment_no }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt>
                        <dd class="mt-1.5"><x-ui.status-pill :status="(string) $appointment->status" :label="str($appointment->status ?: 'unknown')->replace('_',' ')->title()" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Patient</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">
                            {{ $appointment->patient?->name ?: '—' }}
                            @if($appointment->patient?->patient_no)<span class="text-ink-500 tabular-nums">({{ $appointment->patient?->patient_no }})</span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Doctor</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $appointment->doctor?->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Date</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ optional($appointment->appointment_date)->format('Y-m-d') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Time</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">
                            @if($appointment->start_time || $appointment->end_time)
                                {{ $appointment->start_time ?: '—' }} - {{ $appointment->end_time ?: '—' }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Queue Token</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $appointment->queue_token ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Source</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $appointment->source ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Fee</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((float)$appointment->fee,2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Case</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $appointment->caseReference?->case_no ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Reason</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $appointment->reason ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Notes</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $appointment->notes ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        @can('appointments.edit')
            <section class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Update status</h2>
                        <p class="mt-1 text-sm text-ink-500">Move this appointment through the allowed workflow.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('appointments.status',$appointment) }}" class="flex flex-wrap items-end gap-3">@csrf @method('PATCH')
                        <label class="ui-label min-w-[12rem]">Status
                            <span class="relative mt-1.5 block">
                                <select name="status" class="ui-input ui-select-custom h-10 appearance-none pr-10 text-sm">@foreach(['scheduled','checked_in','completed','cancelled','no_show'] as $s)<option value="{{$s}}" @selected($appointment->status===$s)>{{$s}}</option>@endforeach</select>
                                <x-icons.chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                            </span>
                        </label>
                        <button class="ui-btn-primary h-10">Update Status</button>
                    </form>
                    <p class="mt-2 text-xs text-ink-500">Allowed transitions: scheduled→checked_in/cancelled/no_show; checked_in→completed/cancelled/no_show; others terminal.</p>
                </div>
            </section>
        @endcan

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Fee Invoice / Payment</h2>
                    <p class="mt-1 text-sm text-ink-500">Linked invoice balance and payment capture.</p>
                </div>
            </div>
            <div class="ui-card-body space-y-5">
                @if($appointment->invoice)
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Invoice</dt>
                            <dd class="mt-1.5 text-sm font-semibold"><a class="ui-link" href="{{ route('billing.invoices.show',$appointment->invoice) }}">{{ $appointment->invoice->invoice_no }}</a></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt>
                            <dd class="mt-1.5"><x-ui.status-pill :status="(string) $appointment->invoice->status" :label="str($appointment->invoice->status ?: 'unknown')->replace('_',' ')->title()" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Net</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((float)$appointment->invoice->net_amount,2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Paid</dt>
                            <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ number_format((float)$appointment->invoice->paid_amount,2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Refunded</dt>
                            <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ number_format((float)$appointment->invoice->refund_amount,2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Balance Due</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((float)$appointment->invoice->due_amount,2) }}</dd>
                        </div>
                    </dl>

                    @can('billing.add')
                        <form method="POST" action="{{ route('appointments.payment',$appointment) }}" class="grid grid-cols-1 gap-3 border-t border-ink-200 pt-4 sm:grid-cols-3">@csrf
                            <input type="hidden" name="type" value="payment">
                            <label class="ui-label">Amount
                                <input name="amount" type="number" step="0.01" min="0.01" value="{{ $appointment->invoice->due_amount }}" class="ui-input mt-1.5 h-10 tabular-nums" required>
                            </label>
                            <label class="ui-label">Method
                                <select name="method" class="ui-input mt-1.5 h-10 text-sm">@foreach(['cash','card','bank','mobile_banking','other'] as $m)<option value="{{$m}}">{{$m}}</option>@endforeach</select>
                            </label>
                            <label class="ui-label">Paid At
                                <input type="datetime-local" name="paid_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="ui-input mt-1.5 h-10 tabular-nums">
                            </label>
                            <label class="ui-label sm:col-span-2">Reference
                                <input name="reference_no" class="ui-input mt-1.5 h-10 text-sm">
                            </label>
                            <label class="ui-label">Notes
                                <input name="notes" class="ui-input mt-1.5 h-10 text-sm">
                            </label>
                            <div class="sm:col-span-3"><button class="ui-btn-primary">Receive Payment</button></div>
                        </form>
                    @endcan
                @else
                    <x-ui.empty-state title="No fee invoice for this appointment" description="Billing details will appear here once an invoice is linked." />
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
