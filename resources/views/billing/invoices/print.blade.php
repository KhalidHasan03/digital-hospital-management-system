<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_no }}</title>
    <style>
        body{font-family:Arial,sans-serif;font-size:12px;color:#111;margin:24px;}
        .row{display:flex;justify-content:space-between;gap:20px;} .muted{color:#555;}
        table{width:100%;border-collapse:collapse;margin-top:16px;} th,td{border:1px solid #ddd;padding:6px;text-align:left;}
        .totals{width:280px;margin-left:auto;margin-top:16px;} .totals td{border:none;padding:4px;}
        .right{text-align:right;} .print{margin-top:16px;}
        @media print{.print{display:none;}}
    </style>
</head>
<body>
    <div class="row">
        <div>
            <h2 style="margin:0">{{ config('app.name') }}</h2>
            <div class="muted">Invoice / Receipt</div>
        </div>
        <div class="right">
            <div><strong>Invoice:</strong> {{ $invoice->invoice_no }}</div>
            <div><strong>Bill:</strong> {{ $invoice->bill?->bill_no }}</div>
            <div><strong>Date:</strong> {{ optional($invoice->invoice_date)->format('Y-m-d') }}</div>
            <div><strong>Status:</strong> {{ $invoice->status }}</div>
        </div>
    </div>
    <hr>
    <div class="row">
        <div>
            <div><strong>Patient:</strong> {{ $invoice->patient?->name }}</div>
            <div><strong>Patient No:</strong> {{ $invoice->patient?->patient_no }}</div>
            <div><strong>Phone:</strong> {{ $invoice->patient?->phone }}</div>
        </div>
        <div class="right">
            <div><strong>Visit Type:</strong> {{ strtoupper($invoice->bill?->visit_type ?? '') }}</div>
        </div>
    </div>

    <table>
        <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Unit</th><th>Amount</th></tr></thead>
        <tbody>
        @foreach($invoice->items as $i => $item)
            <tr><td>{{ $i+1 }}</td><td>{{ $item->description }}</td><td>{{ $item->quantity }}</td><td class="right">{{ number_format((float)$item->unit_price,2) }}</td><td class="right">{{ number_format((float)$item->amount,2) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ number_format((float)$invoice->subtotal,2) }}</td></tr>
        <tr><td>Discount ({{ $invoice->discount_percent }}%)</td><td class="right">-{{ number_format((float)$invoice->discount_amount,2) }}</td></tr>
        <tr><td>Tax ({{ $invoice->tax_percent }}%)</td><td class="right">{{ number_format((float)$invoice->tax_amount,2) }}</td></tr>
        <tr><td><strong>Net Amount</strong></td><td class="right"><strong>{{ number_format((float)$invoice->net_amount,2) }}</strong></td></tr>
        <tr><td>Paid</td><td class="right">{{ number_format((float)$invoice->paid_amount,2) }}</td></tr>
        <tr><td>Refunded</td><td class="right">{{ number_format((float)$invoice->refund_amount,2) }}</td></tr>
        <tr><td><strong>Due</strong></td><td class="right"><strong>{{ number_format((float)$invoice->due_amount,2) }}</strong></td></tr>
    </table>

    @if($invoice->payments->count())
    <h3>Payments</h3>
    <table>
        <thead><tr><th>No</th><th>Type</th><th>Method</th><th>Ref</th><th>Date</th><th>Amount</th></tr></thead>
        <tbody>
        @foreach($invoice->payments as $p)
            <tr><td>{{ $p->payment_no }}</td><td>{{ $p->type }}</td><td>{{ $p->method }}</td><td>{{ $p->reference_no }}</td><td>{{ optional($p->paid_at)->format('Y-m-d H:i') }}</td><td class="right">{{ number_format((float)$p->amount,2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    @endif

    <div class="print">
        <button onclick="window.print()">Print / Save as PDF</button>
    </div>
</body>
</html>
