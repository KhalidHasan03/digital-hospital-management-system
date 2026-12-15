<!doctype html>
<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;} table{width:100%;border-collapse:collapse;} th,td{border:1px solid #ddd;padding:6px;} th{background:#f5f5f5;text-align:left;}</style></head>
<body>
    <h2>Payslip</h2>
    <p><strong>Staff:</strong> {{ $payroll->staff?->name }} ({{ $payroll->staff?->employee_no }})<br>
    <strong>Month:</strong> {{ $payroll->month }}<br>
    <strong>Status:</strong> {{ $payroll->status }}</p>
    <table>
        <tr><th>Basic Salary</th><td>{{ number_format((float)$payroll->basic_salary,2) }}</td></tr>
        <tr><th>Allowances</th><td>{{ number_format((float)$payroll->allowances,2) }}</td></tr>
        <tr><th>Deductions</th><td>{{ number_format((float)$payroll->deductions,2) }}</td></tr>
        <tr><th>Net Salary</th><td><strong>{{ number_format((float)$payroll->net_salary,2) }}</strong></td></tr>
    </table>
    <p style="margin-top:30px;">Generated at: {{ now() }}</p>
</body></html>
