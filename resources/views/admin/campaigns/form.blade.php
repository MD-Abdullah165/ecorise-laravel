@extends('layouts.admin')

@section('title', $campaign->exists ? 'Edit campaign' : 'New campaign')

@section('admin-content')
    <a class="back-link" href="{{ route('admin.campaigns.index', ['archived' => $campaign->archived_at ? 1 : null]) }}">← Back to campaigns</a>
    <div class="page-heading"><h1>{{ $campaign->exists ? 'Edit campaign' : 'New campaign' }}</h1></div>

    <div class="panel editor-panel">
        <x-notice />
        <form class="stack" enctype="multipart/form-data" method="post" action="{{ $campaign->exists ? route('admin.campaigns.update', $campaign) : route('admin.campaigns.store') }}">
            @csrf
            @if ($campaign->exists)
                @method('PUT')
            @endif
            <div class="field">
                <label for="title">Campaign title</label>
                <input id="title" name="title" value="{{ old('title', $campaign->title) }}" maxlength="255" required>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="location">Location</label>
                    <input id="location" name="location" value="{{ old('location', $campaign->location) }}" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="target">Funding goal (BDT)</label>
                    <input id="target" name="target_amount" type="number" min="1" max="9999999999999.99" step="0.01" value="{{ old('target_amount', $campaign->target_amount) }}" required>
                </div>
            </div>
            <div class="field">
                <label for="goal">Campaign description</label>
                <textarea id="goal" name="goal" rows="7" maxlength="10000" required>{{ old('goal', $campaign->goal) }}</textarea>
            </div>
            <div class="field">
                <label for="image">Campaign photo</label>
                @if ($campaign->image_url)
                    <img class="image-preview" src="{{ asset($campaign->image_url) }}" alt="Current campaign photo">
                @endif
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint">
                <small id="image-hint">Optional. JPEG, PNG or WebP, up to 5 MB.</small>
            </div>
            <div><button class="button" type="submit">{{ $campaign->exists ? 'Save campaign' : 'Publish campaign' }}</button></div>
        </form>
    </div>
@endsection
