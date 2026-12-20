<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bugverse Analytics Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181b; }
        h1 { font-size: 18px; margin-bottom: 4px; color: #5B5BD6; }
        h2 { font-size: 13px; margin-top: 18px; border-bottom: 1px solid #e4e4e7; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e4e4e7; padding: 6px 8px; text-align: left; }
        th { background: #f4f4f5; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Bugverse — QA &amp; Engineering Analytics Report</h1>
    <p>Generated: {{ $generatedAt }} UTC</p>

    <h2>Summary</h2>
    <table>
        <tr><th>Total Tickets</th><td>{{ $metrics['total'] }}</td><th>Closed</th><td>{{ $metrics['closed'] }}</td></tr>
        <tr><th>Reopen Rate</th><td>{{ $metrics['reopen_rate'] }}%</td><th>Invalid Rate</th><td>{{ $metrics['invalid_rate'] }}%</td></tr>
        <tr><th>Avg Cycle Time</th><td>{{ $metrics['total_cycle_time']['avg'] }}h</td><th>P90 Cycle Time</th><td>{{ $metrics['total_cycle_time']['p90'] }}h</td></tr>
    </table>

    <h2>Developer Performance</h2>
    <table>
        <thead>
            <tr><th>Developer</th><th>Assigned</th><th>Resolved</th><th>Avg (h)</th><th>Median (h)</th><th>P90 (h)</th><th>Reopens</th><th>SLA Breaches</th></tr>
        </thead>
        <tbody>
            @foreach($devPerformance as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['assigned'] }}</td>
                    <td>{{ $row['resolved'] }}</td>
                    <td>{{ $row['avg_hours'] }}</td>
                    <td>{{ $row['median_hours'] }}</td>
                    <td>{{ $row['p90_hours'] }}</td>
                    <td>{{ $row['reopen_count'] }}</td>
                    <td>{{ $row['sla_breaches'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
