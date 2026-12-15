<!doctype html>
<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;} table{width:100%;border-collapse:collapse;} th,td{border:1px solid #ddd;padding:6px;vertical-align:top;} .muted{color:#555;}</style></head>
<body>
    <h2 style="margin-bottom:4px;">{{ ucfirst($labBill->lab_type) }} Report</h2>
    <div class="muted">Bill: {{ $labBill->bill_no }} | Date: {{ optional($labBill->bill_date)->format('Y-m-d') }} | Status: {{ $labBill->status }}</div>
    <hr>
    <table style="margin-bottom:10px;">
        <tr><td><strong>Patient</strong><br>{{ $labBill->patient?->name }} ({{ $labBill->patient?->patient_no }})</td><td><strong>Doctor</strong><br>{{ $labBill->doctor?->name ?? '-' }}</td></tr>
        <tr><td><strong>Case</strong><br>{{ $labBill->caseReference?->case_no ?? '-' }}</td><td><strong>Prescription</strong><br>{{ $labBill->prescription?->prescription_no ?? '-' }}</td></tr>
    </table>

    @foreach($labBill->items as $item)
        <h3 style="margin:10px 0 4px;">{{ $item->test_name }} <span class="muted">({{ $item->report_status }})</span></h3>
        @if($item->results->count())
            <table>
                <thead><tr><th>Parameter</th><th>Result</th><th>Unit</th><th>Reference</th><th>Remark</th></tr></thead>
                <tbody>
                @foreach($item->results as $r)
                    <tr><td>{{ $r->parameter_name }}</td><td>{{ $r->result_value }}</td><td>{{ $r->unit }}</td><td>{{ $r->reference_range }}</td><td>{{ $r->remark }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div><strong>Notes:</strong> {{ $item->result_notes }}</div>
        @endif
        @if($item->result_notes && $item->results->count())<div style="margin-top:4px;"><strong>Notes:</strong> {{ $item->result_notes }}</div>@endif
    @endforeach

    <p class="muted" style="margin-top:16px;">Generated at {{ now()->toDateTimeString() }}</p>
</body></html>
