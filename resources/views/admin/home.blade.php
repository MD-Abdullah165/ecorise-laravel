@extends('layouts.admin')

@section('title', 'Admin overview')

@section('admin-content')
    <div class="page-heading page-heading-row">
        <div><h1>Overview</h1><p>Manage campaigns, review users, and monitor donations.</p></div>
        <a class="button" href="{{ route('admin.campaigns.create') }}">New campaign</a>
    </div>

    <dl class="metric-grid">
        <div class="panel metric">
            <dt>Active campaigns</dt>
            <dd>{{ number_format($totalCampaigns) }}</dd>
            <a href="{{ route('admin.campaigns.index') }}">Manage campaigns <span aria-hidden="true">↗</span></a>
        </div>
        <div class="panel metric">
            <dt>Member accounts</dt>
            <dd>{{ number_format($totalUsers) }}</dd>
            <a href="{{ route('admin.users.index') }}">{{ number_format($pendingUsers) }} inactive <span aria-hidden="true">↗</span></a>
        </div>
        <div class="panel metric">
            <dt>Completed donations in BDT</dt>
            <dd>৳{{ number_format((float) $totalDonations, 2) }}</dd>
            <a href="{{ route('admin.reports.index') }}">Collection reports <span aria-hidden="true">↗</span></a>
        </div>
    </dl>

    <section class="panel table-panel">
        <div class="panel-heading">
            <h2>Recent donations</h2>
            <a class="text-link" href="{{ route('admin.donations.index') }}">View donation register <span aria-hidden="true">↗</span></a>
        </div>
        @if ($recentDonations->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="Recent donations">
                <table>
                    <thead><tr><th scope="col">Donor</th><th scope="col">Campaign</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
                    <tbody>
                        @foreach ($recentDonations as $donation)
                            <tr>
                                <td>{{ $donation->user->name }}</td>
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
            <p class="empty-state">No donations have been recorded.</p>
        @endif
    </section>
@endsection
