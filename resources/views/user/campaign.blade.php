@extends('layouts.app')

@section('title', $campaign->title)

@section('body')
    <div class="shell page">
        <a class="back-link" href="{{ route('campaigns.index') }}">← All campaigns</a>
        <x-notice />
        <div class="detail-grid">
            <article>
                <img class="detail-image" src="{{ asset($campaign->image_url ?: 'assets/hero-sundarbans.jpg') }}" alt="" width="850" height="510">
                <div class="page-heading">
                    <p class="location">{{ $campaign->location }}</p>
                    <h1>{{ $campaign->title }}</h1>
                </div>
                <div class="campaign-description">{!! $campaign->descriptionHtml() !!}</div>
            </article>
            <aside class="panel donation-aside" aria-label="Funding and donation">
                <h2>Support this campaign</h2>
                <x-funding :campaign="$campaign" />
                <a class="button button-full" href="{{ route('support.create', ['campaign_id' => $campaign->id]) }}">Donate <span aria-hidden="true">↗</span></a>
                @auth
                    <form method="post" action="{{ $saved ? route('saved-campaigns.destroy', $campaign) : route('saved-campaigns.store', $campaign) }}">
                        @csrf
                        @if ($saved)
                            @method('DELETE')
                        @endif
                        <button class="button button-outline button-full" type="submit">{{ $saved ? 'Remove from saved' : 'Save campaign' }}</button>
                    </form>
                @endauth
            </aside>
        </div>
    </div>
@endsection
