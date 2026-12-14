@extends('layouts.app')

@section('title', 'Campaigns')

@section('body')
    <div class="shell page">
        <div class="page-heading">
            <h1>Explore campaigns</h1>
            <p>Find an environmental project you want to support.</p>
        </div>

        <form class="search" action="{{ route('campaigns.index') }}" method="get" role="search">
            <label class="visually-hidden" for="campaign-search">Search campaigns by name or location</label>
            <input type="search" id="campaign-search" name="search" value="{{ $search }}" placeholder="Search by name or location" maxlength="150">
            <button class="button" type="submit">Search</button>
            @if ($search !== '')
                <a class="text-link" href="{{ route('campaigns.index') }}">Clear</a>
            @endif
        </form>

        <div class="campaign-grid">
            @forelse ($campaigns as $campaign)
                <x-campaign-card :campaign="$campaign" />
            @empty
                <p class="empty-state">{{ $search !== '' ? 'No campaigns match your search.' : 'There are no active campaigns right now.' }}</p>
            @endforelse
        </div>

        <x-pagination :paginator="$campaigns" />
    </div>
@endsection
