<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h2 { margin: 0 0 4px 0; }
        .meta { margin-bottom: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 5px; text-align: left; }
        th { background: #f5f5f5; }
    </style>
</head>
<body>
    <h2>{{ $title }}</h2>
    <div class="meta">From: {{ $from }} &nbsp; To: {{ $to }} &nbsp; Generated: {{ now()->format('Y-m-d H:i') }}</div>
    <table>
        <thead>
            <tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach($row as $cell)<td>{{ is_scalar($cell) || $cell === null ? $cell : json_encode($cell) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">No records.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
