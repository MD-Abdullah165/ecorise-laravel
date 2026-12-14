@props(['campaign', 'saved' => false])

<article class="campaign-card">
    <div class="campaign-image">
        <img src="{{ asset($campaign->image_url ?: 'assets/hero-sundarbans.jpg') }}" alt="" width="420" height="250" loading="lazy" decoding="async">
    </div>
    <div class="campaign-content">
        <p class="location">{{ $campaign->location }}</p>
        <h3><a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->title }}</a></h3>
        <p class="campaign-excerpt">{{ $campaign->summary() }}</p>
        <x-funding :campaign="$campaign" />
        <a class="card-link" href="{{ route('campaigns.show', $campaign) }}">View campaign <span aria-hidden="true">↗</span></a>
        @if ($saved)
            <form method="post" action="{{ route('saved-campaigns.destroy', $campaign) }}" class="saved-card-action">
                @csrf
                @method('DELETE')
                <button class="button button-outline button-small" type="submit">Remove <span class="visually-hidden">{{ $campaign->title }} from saved campaigns</span></button>
            </form>
        @endif
    </div>
</article>
