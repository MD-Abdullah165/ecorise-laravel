@extends('layouts.app')

@section('title', $donation ? 'Donation confirmed' : 'Donation receipt')

@section('body')
    <div class="shell form-page">
        <section class="panel form-panel receipt">
            @if ($donation)
                <span class="receipt-mark" aria-hidden="true">✓</span>
                <h1>Donation confirmed</h1>
                <p>Thank you for supporting {{ $donation->campaign->title }}.</p>
                <dl class="receipt-details">
                    <div><dt>Amount</dt><dd>{{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}</dd></div>
                    <div><dt>Reference</dt><dd>{{ $donation->tran_id }}</dd></div>
                    <div><dt>Date</dt><dd>{{ $donation->supported_at->copy()->timezone(config('app.display_timezone'))->format('d M Y, g:i A') }}</dd></div>
                    @if (request()->routeIs('dashboard.donations.receipt') && $donation->bank_tran_id)
                        <div><dt>Provider reference</dt><dd>{{ $donation->bank_tran_id }}</dd></div>
                    @endif
                    @if ($donation->isSandbox())
                        <div><dt>Payment method</dt><dd>bKash Sandbox</dd></div>
                    @endif
                </dl>
                <p class="receipt-help">Use your browser’s print command to save a PDF copy.</p>
            @else
                <h1>Donation receipt</h1>
                <p>Sign in and open your donation history to view confirmed payments.</p>
            @endif
            <a class="button button-full" href="{{ route('dashboard') }}">View donation history</a>
            <p class="form-footer"><a href="{{ route('campaigns.index') }}">Back to campaigns</a></p>
        </section>
    </div>
@endsection
