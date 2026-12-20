@extends('layouts.admin')

@section('title', 'Collection reports')

@section('admin-content')
    <div class="page-heading page-heading-row">
        <div>
            <h1>Collection reports</h1>
            <p>Completed BDT payments by campaign and collection date.</p>
        </div>
        <div class="row-actions">
            <a class="button button-outline" href="{{ route('admin.reports.pdf', $filters) }}">Export PDF</a>
            <a class="button" href="{{ route('admin.reports.excel', $filters) }}">Export Excel</a>
        </div>
    </div>
    <x-notice />

    <form class="filter-form" method="get" action="{{ route('admin.reports.index') }}">
        <div class="field">
            <label for="report-campaign">Campaign</label>
            <select id="report-campaign" name="campaign_id">
                <option value="">All campaigns</option>
                @foreach ($campaigns as $campaign)
                    <option value="{{ $campaign->id }}" @selected((int) ($filters['campaign_id'] ?? 0) === $campaign->id)>{{ $campaign->title }}{{ $campaign->archived_at ? ' (Archived)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="report-from">From date</label>
            <input id="report-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="field">
            <label for="report-to">To date</label>
            <input id="report-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <button class="button" type="submit">Apply filters</button>
        @if (array_filter($filters))
            <a class="text-link" href="{{ route('admin.reports.index') }}">Clear filters</a>
        @endif
    </form>

    <dl class="metric-grid">
        <div class="panel metric">
            <dt>Total collection (BDT)</dt>
            <dd>৳{{ number_format($totals['collection_cents'] / 100, 2) }}</dd>
        </div>
        <div class="panel metric">
            <dt>Sandbox collection (test BDT)</dt>
            <dd>৳{{ number_format($totals['sandbox_cents'] / 100, 2) }}</dd>
        </div>
        <div class="panel metric">
            <dt>Completed transactions</dt>
            <dd>{{ number_format($totals['count']) }}</dd>
        </div>
    </dl>

    <p class="secondary-copy report-note">Dates use {{ config('app.display_timezone') }}. Older payments use their recorded donation date. Sandbox amounts are shown separately from actual collections.</p>

    <div class="report-sections">
        <section class="panel table-panel">
            <div class="panel-heading">
                <h2>Campaign totals</h2>
                <p>{{ number_format($campaignTotals->total()) }} campaigns</p>
            </div>
            @if ($campaignTotals->isNotEmpty())
                <div class="table-scroll" tabindex="0" role="region" aria-label="Collection totals by campaign">
                    <table>
                        <thead>
                            <tr><th scope="col">Campaign</th><th scope="col">Payments</th><th scope="col">Collection (BDT)</th><th scope="col">Sandbox (BDT)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($campaignTotals as $campaign)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.reports.index', array_merge($filters, ['campaign_id' => $campaign['campaign_id']])) }}">{{ $campaign['title'] }}</a>
                                        @if ($campaign['archived'])<small>Archived</small>@endif
                                    </td>
                                    <td>{{ number_format($campaign['count']) }}</td>
                                    <td class="nowrap">{{ number_format($campaign['collection_cents'] / 100, 2) }}</td>
                                    <td class="nowrap">{{ number_format($campaign['sandbox_cents'] / 100, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="empty-state">No campaigns found.</p>
            @endif
            <x-pagination :paginator="$campaignTotals" />
        </section>

        <section class="panel table-panel">
            <div class="panel-heading">
                <h2>Daily collections</h2>
                <p>{{ number_format($dailyTotals->total()) }} date and campaign groups</p>
            </div>
            @if ($dailyTotals->isNotEmpty())
                <div class="table-scroll" tabindex="0" role="region" aria-label="Daily collections by campaign">
                    <table>
                        <thead>
                            <tr><th scope="col">Date</th><th scope="col">Campaign</th><th scope="col">Payments</th><th scope="col">Collection (BDT)</th><th scope="col">Sandbox (BDT)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($dailyTotals as $day)
                                <tr>
                                    <td class="nowrap">{{ $day['date'] }}</td>
                                    <td>{{ $day['title'] }}</td>
                                    <td>{{ number_format($day['count']) }}</td>
                                    <td class="nowrap">{{ number_format($day['collection_cents'] / 100, 2) }}</td>
                                    <td class="nowrap">{{ number_format($day['sandbox_cents'] / 100, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="empty-state">No completed payments within this period.</p>
            @endif
            <x-pagination :paginator="$dailyTotals" />
        </section>

        <section class="panel table-panel">
            <div class="panel-heading">
                <h2>Transactions</h2>
                <p>{{ number_format($transactions->total()) }} completed payments</p>
            </div>
            @if ($transactions->isNotEmpty())
                <div class="table-scroll" tabindex="0" role="region" aria-label="Collection transaction details">
                    <table>
                        <thead>
                            <tr><th scope="col">Collection date</th><th scope="col">Campaign</th><th scope="col">Donor</th><th scope="col">Transaction number</th><th scope="col">Phone number</th><th scope="col">Amount (BDT)</th><th scope="col">Payment type</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($transactions as $payment)
                                @php($phone = $payment->reportPhone())
                                <tr>
                                    <td class="nowrap">{{ $payment->collectionDate()->format('d M Y') }}<small>{{ $payment->collectionDate()->format('h:i A') }}</small></td>
                                    <td>{{ $payment->campaign->title }}</td>
                                    <td>{{ $payment->user->name }}</td>
                                    <td class="report-reference">
                                        <strong>{{ $payment->bank_tran_id ?? 'Unavailable' }}</strong>
                                        <small>{{ $payment->tran_id }}</small>
                                    </td>
                                    <td class="nowrap">{{ $phone['number'] ?? '—' }}<small>{{ $phone['source'] ?? 'Unavailable' }}</small></td>
                                    <td class="nowrap">{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td>{{ $payment->isSandbox() ? 'Sandbox test' : 'Recorded' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="empty-state">No transactions match these filters.</p>
            @endif
            <x-pagination :paginator="$transactions" />
        </section>
    </div>
@endsection
