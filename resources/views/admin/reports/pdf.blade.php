<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EcoRise collection report</title>
    <style>
        @page { margin: 26pt 28pt 34pt; }
        body { color: #20382e; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        h1 { margin: 0 0 7pt; color: #174d37; font-size: 22pt; }
        h2 { margin: 14pt 0 6pt; font-size: 12pt; page-break-after: avoid; }
        p { margin: 0 0 7pt; }
        .meta { color: #51665b; }
        .metrics { margin: 12pt 0 7pt; width: 100%; border-collapse: collapse; background: #edf4ed; }
        .metrics td { border: 1pt solid #d8e4d8; padding: 8pt 12pt; width: 33.33%; }
        .metric-label { color: #456252; font-size: 9pt; }
        .metric-value { font-size: 17pt; font-weight: bold; color: #174d37; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table th { background: #19513d; color: #fff; font-weight: bold; font-size: 8pt; }
        .report-table th, .report-table td { border: 0.5pt solid #d7e2d7; padding: 5pt 6pt; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        .report-table tbody tr:nth-child(even) { background: #f3f7f1; }
        .report-table td.money, .report-table th.money { text-align: right; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .muted { font-size: 7.5pt; color: #51665b; }
        .reference { font-size: 7.5pt; word-wrap: break-word; }
        .transactions { font-size: 8pt; }
        .transaction-heading { page-break-before: always; }
    </style>
</head>
<body>
    <h1>EcoRise collection report</h1>
    <p class="meta">{{ $campaignLabel }} &nbsp; | &nbsp; {{ $period }} &nbsp; | &nbsp; {{ config('app.display_timezone') }}</p>
    <p class="meta">Generated {{ now()->timezone(config('app.display_timezone'))->format('d M Y, h:i A') }}. All amounts are in BDT.</p>

    <table class="metrics">
        <tr>
            <td><div class="metric-label">Total collection (BDT)</div><div class="metric-value">{{ number_format($summary['totals']['collection_cents'] / 100, 2) }}</div></td>
            <td><div class="metric-label">Sandbox collection (test BDT)</div><div class="metric-value">{{ number_format($summary['totals']['sandbox_cents'] / 100, 2) }}</div></td>
            <td><div class="metric-label">Completed transactions</div><div class="metric-value">{{ number_format($summary['totals']['count']) }}</div></td>
        </tr>
    </table>
    <p class="muted">Sandbox amounts are test payments. Older payments use their recorded donation date.</p>

    <h2>Campaign totals</h2>
    <table class="report-table">
        <thead>
            <tr><th style="width: 47%">Campaign</th><th style="width: 15%">Payments</th><th class="money" style="width: 19%">Collection (BDT)</th><th class="money" style="width: 19%">Sandbox (BDT)</th></tr>
        </thead>
        <tbody>
            @forelse ($summary['campaigns'] as $campaign)
                <tr>
                    <td>{{ $campaign['title'] }} @if ($campaign['archived'])<span class="muted">(Archived)</span>@endif</td>
                    <td>{{ $campaign['count'] }}</td>
                    <td class="money">{{ number_format($campaign['collection_cents'] / 100, 2) }}</td>
                    <td class="money">{{ number_format($campaign['sandbox_cents'] / 100, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No campaigns found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Daily collections</h2>
    <table class="report-table">
        <thead>
            <tr><th style="width: 16%">Date</th><th style="width: 38%">Campaign</th><th style="width: 12%">Payments</th><th class="money" style="width: 17%">Collection (BDT)</th><th class="money" style="width: 17%">Sandbox (BDT)</th></tr>
        </thead>
        <tbody>
            @forelse ($summary['daily'] as $day)
                <tr>
                    <td>{{ $day['date'] }}</td>
                    <td>{{ $day['title'] }}</td>
                    <td>{{ $day['count'] }}</td>
                    <td class="money">{{ number_format($day['collection_cents'] / 100, 2) }}</td>
                    <td class="money">{{ number_format($day['sandbox_cents'] / 100, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No completed payments within this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 @if ($summary['totals']['count'] > 0) class="transaction-heading" @endif>Transactions</h2>
    <table class="report-table transactions">
        <thead>
            <tr>
                <th style="width: 13%">Collection date</th><th style="width: 17%">Campaign</th>
                <th style="width: 13%">Donor</th><th style="width: 20%">Transaction number / reference</th>
                <th style="width: 16%">Phone number</th><th class="money" style="width: 12%">Amount (BDT)</th><th style="width: 9%">Type</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $payment)
                @php($phone = $payment->reportPhone())
                <tr>
                    <td>{{ $payment->collectionDate()->format('Y-m-d') }}<br>{{ $payment->collectionDate()->format('H:i:s') }}</td>
                    <td>{{ $payment->campaign->title }}</td>
                    <td>{{ $payment->user->name }}</td>
                    <td class="reference">{{ $payment->bank_tran_id ?? 'Unavailable' }}<br><span class="muted">{{ $payment->tran_id }}</span></td>
                    <td>{{ $phone['number'] ?? 'Unavailable' }}<br><span class="muted">{{ $phone['source'] ?? '' }}</span></td>
                    <td class="money">{{ number_format((float) $payment->amount, 2) }}</td>
                    <td>{{ $payment->isSandbox() ? 'Sandbox test' : 'Recorded' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No transactions match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
