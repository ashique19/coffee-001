<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders by Day — Item Breakdown ({{ $dateFrom }} to {{ $dateTo }})</title>
    <style>
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px 0; }
        .meta { font-size: 11px; color: #6b7280; margin-bottom: 14px; }
        .section-title { font-size: 12px; font-weight: bold; margin: 14px 0 4px 0; padding: 5px 8px; background: #f3f4f6; border: 1px solid #d1d5db; }
        .cumulative-title { font-size: 12px; font-weight: bold; margin: 18px 0 4px 0; padding: 6px 8px; background: #fef3c7; border: 1px solid #f59e0b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; }
        th { background: #f9fafb; text-align: left; font-weight: bold; font-size: 10px; text-transform: uppercase; color: #4b5563; }
        .num { text-align: right; }
        .profit-pos { color: #059669; font-weight: bold; }
        .profit-neg { color: #dc2626; font-weight: bold; }
        .total-row td { background: #f3f4f6; font-weight: bold; border-top: 2px solid #9ca3af; }
    </style>
</head>
<body>
    <h1>{{ $business->name ?? 'Coffee POS' }} — Orders by Day: Item Breakdown</h1>
    <div class="meta">
        Period: <strong>{{ $dateFrom }}</strong> to <strong>{{ $dateTo }}</strong>
        @if ($branch)
            &nbsp;|&nbsp; Branch: <strong>{{ $branch->name }}</strong>
        @else
            &nbsp;|&nbsp; Branch: <strong>All Branches</strong>
        @endif
    </div>

    @if (count($breakdown['days']) === 0)
        <p>No paid orders in the selected date range.</p>
    @else
        @foreach ($breakdown['days'] as $day)
            <div class="section-title">
                {{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M Y') }}
                — Qty: {{ $day['totals']['qty'] }}
                | Revenue: {{ number_format($day['totals']['revenue'], 2) }} SAR
                | Cost: {{ number_format($day['totals']['cost'], 2) }} SAR
                | Profit: {{ number_format($day['totals']['profit'], 2) }} SAR
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="num">Qty</th>
                        <th class="num">Revenue (SAR)</th>
                        <th class="num">Cost (SAR)</th>
                        <th class="num">Profit (SAR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($day['items'] as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td class="num">{{ $row['qty'] }}</td>
                            <td class="num">{{ number_format($row['revenue'], 2) }}</td>
                            <td class="num">{{ number_format($row['cost'], 2) }}</td>
                            <td class="num {{ $row['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($row['profit'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <div class="cumulative-title">
            Period Cumulative Report ({{ $dateFrom }} to {{ $dateTo }})
        </div>
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="num">Qty</th>
                    <th class="num">Revenue (SAR)</th>
                    <th class="num">Cost (SAR)</th>
                    <th class="num">Profit (SAR)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($breakdown['cumulative'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="num">{{ $row['qty'] }}</td>
                        <td class="num">{{ number_format($row['revenue'], 2) }}</td>
                        <td class="num">{{ number_format($row['cost'], 2) }}</td>
                        <td class="num {{ $row['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($row['profit'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td>Period Total</td>
                    <td class="num">{{ $breakdown['grand']['qty'] }}</td>
                    <td class="num">{{ number_format($breakdown['grand']['revenue'], 2) }} SAR</td>
                    <td class="num">{{ number_format($breakdown['grand']['cost'], 2) }} SAR</td>
                    <td class="num {{ $breakdown['grand']['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($breakdown['grand']['profit'], 2) }} SAR</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
