<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Appointment {{ $appointment->appointment_no }}</h2><a href="{{ route('opd.visits.create',['appointment_id'=>$appointment->id]) }}" class="px-3 py-2 bg-green-700 text-white rounded">Register OPD Visit</a></div></x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Appointment No:</strong> {{ $appointment->appointment_no }}</div>
            <div><strong>Status:</strong> {{ $appointment->status }}</div>
            <div><strong>Patient:</strong> {{ $appointment->patient?->name }} ({{ $appointment->patient?->patient_no }})</div>
            <div><strong>Doctor:</strong> {{ $appointment->doctor?->name }}</div>
            <div><strong>Date:</strong> {{ optional($appointment->appointment_date)->format('Y-m-d') }}</div>
            <div><strong>Time:</strong> {{ $appointment->start_time }} - {{ $appointment->end_time }}</div>
            <div><strong>Queue Token:</strong> {{ $appointment->queue_token }}</div>
            <div><strong>Source:</strong> {{ $appointment->source }}</div>
            <div><strong>Fee:</strong> {{ number_format((float)$appointment->fee,2) }}</div>
            <div><strong>Case:</strong> {{ $appointment->caseReference?->case_no ?? '-' }}</div>
            <div class="col-span-2"><strong>Reason:</strong> {{ $appointment->reason }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $appointment->notes }}</div>
        </div>

        @can('appointments.edit')
        <div class="bg-white p-6 shadow-sm rounded">
            <form method="POST" action="{{ route('appointments.status',$appointment) }}" class="flex gap-2 items-center">@csrf @method('PATCH')
                <select name="status" class="border rounded p-2">@foreach(['scheduled','checked_in','completed','cancelled','no_show'] as $s)<option value="{{$s}}" @selected($appointment->status===$s)>{{$s}}</option>@endforeach</select>
                <button class="px-4 py-2 bg-gray-800 text-white rounded">Update Status</button>
            </form>
            <p class="text-xs text-gray-500 mt-2">Allowed transitions: scheduled→checked_in/cancelled/no_show; checked_in→completed/cancelled/no_show; others terminal.</p>
        </div>
        @endcan

        <div class="bg-white p-6 shadow-sm rounded">
            <h3 class="font-semibold mb-3">Fee Invoice / Payment</h3>
            @if($appointment->invoice)
                <div class="grid grid-cols-2 gap-3 text-sm mb-4">
                    <div><strong>Invoice:</strong> <a class="text-indigo-600" href="{{ route('billing.invoices.show',$appointment->invoice) }}">{{ $appointment->invoice->invoice_no }}</a></div>
                    <div><strong>Status:</strong> {{ $appointment->invoice->status }}</div>
                    <div><strong>Net:</strong> {{ number_format((float)$appointment->invoice->net_amount,2) }}</div>
                    <div><strong>Paid:</strong> {{ number_format((float)$appointment->invoice->paid_amount,2) }}</div>
                    <div><strong>Refunded:</strong> {{ number_format((float)$appointment->invoice->refund_amount,2) }}</div>
                    <div><strong>Balance Due:</strong> {{ number_format((float)$appointment->invoice->due_amount,2) }}</div>
                </div>
                @can('billing.add')
                <form method="POST" action="{{ route('appointments.payment',$appointment) }}" class="grid grid-cols-3 gap-3">@csrf
                    <input type="hidden" name="type" value="payment">
                    <label>Amount<input name="amount" type="number" step="0.01" min="0.01" value="{{ $appointment->invoice->due_amount }}" class="border rounded w-full p-2" required></label>
                    <label>Method<select name="method" class="border rounded w-full p-2">@foreach(['cash','card','bank','mobile_banking','other'] as $m)<option value="{{$m}}">{{$m}}</option>@endforeach</select></label>
                    <label>Paid At<input type="datetime-local" name="paid_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="border rounded w-full p-2"></label>
                    <label class="col-span-2">Reference<input name="reference_no" class="border rounded w-full p-2"></label>
                    <label>Notes<input name="notes" class="border rounded w-full p-2"></label>
                    <div class="col-span-3"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Receive Payment</button></div>
                </form>
                @endcan
            @else
                <p class="text-sm text-gray-600">No fee invoice for this appointment.</p>
            @endif
        </div>
    </div></div>
</x-app-layout>
