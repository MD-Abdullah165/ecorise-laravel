@props(['campaign'])

<div class="funding">
    <div class="funding-label">
        <span><strong>৳{{ number_format((float) $campaign->raised_amount, 2) }}</strong> raised</span>
        <span>৳{{ number_format((float) $campaign->target_amount, 2) }} goal</span>
    </div>
    <progress value="{{ $campaign->progress }}" max="100" aria-label="Funding progress">{{ $campaign->progress }}%</progress>
</div>
