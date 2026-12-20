@extends('layouts.auth')

@section('title', 'Donate')
@section('form-heading', 'Make a donation')

@section('form-content')
    @if ($paymentMessage)
        <p class="notice" role="status">{{ $paymentMessage }}</p>
    @endif

    @if ($campaigns->isEmpty())
        <p class="empty-state">There are no campaigns accepting donations.</p>
    @elseif (! $bkashEnabled)
        <p class="notice" role="status">bKash checkout is currently unavailable.</p>
    @else
        <form class="stack" action="{{ route('support.store') }}" method="post">
            @csrf
            <div class="field">
                <label for="campaign">Campaign</label>
                <select name="campaign_id" id="campaign" required>
                    <option value="">Choose a campaign</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}" @selected((int) old('campaign_id', $selectedCampaign) === $campaign->id)>{{ $campaign->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="amount">Amount (BDT)</label>
                <input type="number" name="amount" id="amount" step="0.01" min="{{ $minAmount }}" max="{{ $maxAmount }}" inputmode="decimal" value="{{ old('amount') }}" placeholder="0.00" aria-describedby="amount-hint" required>
                <small id="amount-hint">Minimum donation ৳{{ number_format($minAmount) }}</small>
            </div>
            <div class="field">
                <label for="donor-phone">Contact phone number</label>
                <input type="tel" name="donor_phone" id="donor-phone" autocomplete="tel" inputmode="tel" maxlength="16" pattern="[+]?[0-9]{7,15}" value="{{ old('donor_phone', auth()->user()->contact) }}" placeholder="01XXXXXXXXX" aria-describedby="phone-hint" required>
                <small id="phone-hint">Saved with your donation for the administrator's records.</small>
            </div>
            <p class="secondary-copy">bKash Sandbox uses test wallets and no real money.</p>
            <button class="button button-full" type="submit">Continue to bKash <span aria-hidden="true">↗</span></button>
        </form>
    @endif
    <p class="form-footer"><a href="{{ route('campaigns.index') }}">Back to campaigns</a></p>
@endsection
