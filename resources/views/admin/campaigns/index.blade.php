@extends('layouts.admin')

@section('title', 'Manage campaigns')

@section('admin-content')
    <div class="page-heading page-heading-row">
        <div><h1>Manage campaigns</h1><p>Publish projects and manage which campaigns accept donations.</p></div>
        <a class="button" href="{{ route('admin.campaigns.create') }}">New campaign</a>
    </div>
    <x-notice />

    <div class="list-toolbar">
        <nav class="filter-tabs" aria-label="Campaign status">
            <a href="{{ route('admin.campaigns.index') }}" @if(! $archived) aria-current="page" @endif>Active</a>
            <a href="{{ route('admin.campaigns.index', ['archived' => 1]) }}" @if($archived) aria-current="page" @endif>Archived</a>
        </nav>
        <form class="search" action="{{ route('admin.campaigns.index') }}" method="get" role="search">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <label for="admin-campaign-search" class="visually-hidden">Search campaigns</label>
            <input id="admin-campaign-search" type="search" name="search" value="{{ $search }}" maxlength="150" placeholder="Search campaigns">
            <button class="button button-outline" type="submit">Search</button>
        </form>
    </div>

    <section class="panel table-panel" aria-label="Campaign list">
        @if ($campaigns->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="Campaign list">
                <table>
                    <thead><tr><th scope="col">Campaign</th><th scope="col">Raised</th><th scope="col">Goal</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td><strong>{{ $campaign->title }}</strong><small>{{ $campaign->location }}</small></td>
                                <td>৳{{ number_format((float) $campaign->raised_amount, 2) }}</td>
                                <td>৳{{ number_format((float) $campaign->target_amount, 2) }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a class="button button-outline button-small" href="{{ route('admin.campaigns.edit', $campaign) }}">Edit</a>
                                        <a class="button button-outline button-small" href="{{ route('admin.reports.index', ['campaign_id' => $campaign->id]) }}">Report</a>
                                        @if ($archived)
                                            <form method="post" action="{{ route('admin.campaigns.restore', $campaign) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="button button-small" type="submit">Restore</button>
                                            </form>
                                        @else
                                            <form method="post" action="{{ route('admin.campaigns.destroy', $campaign) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button button-outline button-small" type="submit">Archive</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty-state">No {{ $archived ? 'archived' : 'active' }} campaigns found.</p>
        @endif
        <x-pagination :paginator="$campaigns" />
    </section>
@endsection
