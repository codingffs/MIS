<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; color: #b45309; }
        .meta { font-size: 10px; color: #6b7280; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #fef3c7; font-weight: bold; color: #92400e; }
        tr:nth-child(even) { background-color: #f9fafb; }
    </style>
</head>
<body>
    <div class="meta">Generated on {{ now()->format('d M Y, h:i A') }}</div>
    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php $isOverdue = in_array('OVERDUE', $row, true); @endphp
                <tr style="{{ $isOverdue ? 'background-color: #ffe4e6;' : '' }}">
                    @foreach($row as $cell)
                        <td style="{{ $cell === 'OVERDUE' ? 'color: #be123c; font-weight: bold;' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" style="text-align:center;">No records found for selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
