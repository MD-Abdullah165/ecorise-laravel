@extends('layouts.app')

@section('title', 'Saved campaigns')

@section('body')
    <div class="shell page">
        <div class="page-heading page-heading-row">
            <div>
                <h1>Saved campaigns</h1>
                <p>Keep track of projects you want to revisit.</p>
            </div>
            <a class="button button-outline" href="{{ route('campaigns.index') }}">Explore campaigns</a>
        </div>

        <x-notice />

        <div class="campaign-grid">
            @forelse ($campaigns as $campaign)
                <x-campaign-card :campaign="$campaign" :saved="true" />
            @empty
                <p class="empty-state">You haven’t saved any active campaigns yet.</p>
            @endforelse
        </div>

        <x-pagination :paginator="$campaigns" />
    </div>
@endsection
