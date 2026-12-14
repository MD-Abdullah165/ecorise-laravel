@extends('layouts.app')

@section('body')
    <div class="shell home">
        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <h1 id="hero-title">Help nature <em>thrive.</em></h1>
                <p>Fund environmental projects in Bangladesh and follow the progress your donation helps make possible.</p>
                <a class="button button-accent" href="{{ route('campaigns.index') }}">Explore campaigns <span aria-hidden="true">↗</span></a>
            </div>
            <img class="hero-image" src="{{ asset('assets/hero-sundarbans.jpg') }}" alt="" width="1536" height="1024" fetchpriority="high">
        </section>

        <section class="campaign-section" aria-labelledby="active-campaigns">
            <div class="section-heading">
                <h2 id="active-campaigns">Active campaigns</h2>
                <a class="text-link" href="{{ route('campaigns.index') }}">View all campaigns <span aria-hidden="true">↗</span></a>
            </div>
            <div class="campaign-grid">
                @forelse ($campaigns as $campaign)
                    <x-campaign-card :campaign="$campaign" />
                @empty
                    <p class="empty-state">There are no active campaigns right now.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
