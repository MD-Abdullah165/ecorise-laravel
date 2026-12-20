@extends('layouts.admin')

@section('title', 'Donations')

@section('admin-content')
    <div class="page-heading page-heading-row">
        <div>
            <h1>Donations</h1>
            <p>Look up payments by campaign, transaction number, status, or date.</p>
        </div>
        <div class="row-actions">
            <a class="button button-outline" href="{{ route('admin.donations.export', $filters) }}">Export CSV</a>
            <a class="button" href="{{ route('admin.reports.index', Arr::only($filters, ['campaign_id', 'from', 'to'])) }}">Collection reports</a>
        </div>
    </div>

    <x-notice />

    <form class="filter-form" action="{{ route('admin.donations.index') }}" method="get">
        <div class="field">
            <label for="reference">Payment reference</label>
            <input id="reference" name="reference" type="search" maxlength="100" value="{{ $filters['reference'] ?? '' }}" placeholder="EcoRise or provider reference">
        </div>
        <div class="field">
            <label for="campaign-id">Campaign</label>
            <select id="campaign-id" name="campaign_id">
                <option value="">All campaigns</option>
                @foreach ($campaigns as $campaign)
                    <option value="{{ $campaign->id }}" @selected((int) ($filters['campaign_id'] ?? 0) === $campaign->id)>{{ $campaign->title }}{{ $campaign->archived_at ? ' (Archived)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ Str::headline($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="field">
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <button class="button" type="submit">Apply filters</button>
        @if (array_filter($filters))
            <a class="text-link" href="{{ route('admin.donations.index') }}">Clear</a>
        @endif
    </form>

    <section class="panel table-panel">
        <div class="panel-heading">
            <h2>Payment records</h2>
            <p>{{ number_format($donations->total()) }} found</p>
        </div>

        @if ($donations->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="Payment records">
                <table>
                    <thead>
                        <tr><th scope="col">Reference / transaction number</th><th scope="col">Donor</th><th scope="col">Phone number</th><th scope="col">Campaign</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($donations as $donation)
                            <tr>
                                <td>
                                    <strong>{{ $donation->tran_id }}</strong>
                                    @if ($donation->bank_tran_id)
                                        <small>{{ $donation->bank_tran_id }}</small>
                                    @endif
                                </td>
                                <td>{{ $donation->user->name }}</td>
                                @php($phone = $donation->reportPhone())
                                <td class="nowrap">{{ $phone['number'] ?? '—' }}<small>{{ $phone['source'] ?? 'Unavailable' }}</small></td>
                                <td>{{ $donation->campaign->title }}</td>
                                <td class="nowrap">{{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}</td>
                                <td>
                                    <x-status :value="$donation->status" />
                                    @if ($donation->isSandbox())
                                        <small>bKash Sandbox</small>
                                    @endif
                                </td>
                                <td class="nowrap">{{ $donation->supported_at->copy()->timezone(config('app.display_timezone'))->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty-state">No donations match these filters.</p>
        @endif

        <x-pagination :paginator="$donations" />
    </section>
@endsection
