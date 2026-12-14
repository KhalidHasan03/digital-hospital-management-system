<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $prescription->prescription_no }}</title>
    <style>body{font-family:Arial,sans-serif;font-size:12px;margin:24px;color:#111} table{width:100%;border-collapse:collapse;margin-top:12px} th,td{border:1px solid #ddd;padding:6px;text-align:left} .row{display:flex;justify-content:space-between} .muted{color:#555} @media print{.print{display:none}}</style>
</head>
<body>
    <div class="row">
        <div><h2 style="margin:0">{{ config('app.name') }}</h2><div class="muted">Prescription</div></div>
        <div style="text-align:right"><div><strong>No:</strong> {{ $prescription->prescription_no }}</div><div><strong>Date:</strong> {{ optional($prescription->prescription_date)->format('Y-m-d') }}</div></div>
    </div>
    <hr>
    <div class="row">
        <div><div><strong>Patient:</strong> {{ $visit->patient?->name }} ({{ $visit->patient?->patient_no }})</div><div><strong>Case:</strong> {{ $visit->caseReference?->case_no ?? '-' }}</div></div>
        <div style="text-align:right"><div><strong>Doctor:</strong> {{ $prescription->doctor?->name ?? $visit->doctor?->name }}</div><div><strong>OPD:</strong> {{ $visit->opd_no }}</div></div>
    </div>
    @if($prescription->notes)<p><strong>Notes:</strong> {{ $prescription->notes }}</p>@endif
    <table><thead><tr><th>#</th><th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Instruction</th></tr></thead>
    <tbody>@foreach($prescription->items as $i=>$item)<tr><td>{{ $i+1 }}</td><td>{{ $item->medicine_name }}</td><td>{{ $item->dose }}</td><td>{{ $item->frequency }}</td><td>{{ $item->duration }}</td><td>{{ $item->instruction }}</td></tr>@endforeach</tbody></table>
    <div class="print" style="margin-top:16px"><button onclick="window.print()">Print / Save as PDF</button></div>
</body>
</html>
