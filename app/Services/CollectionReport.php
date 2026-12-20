<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Support;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CollectionReport
{
    public function __construct(public readonly array $filters) {}

    public function campaigns(): Collection
    {
        return Campaign::orderBy('title')->get(['id', 'title', 'archived_at']);
    }

    public function paymentQuery(): Builder
    {
        $query = Support::query()->where('status', 'completed')->where('currency', 'BDT')
            ->when($this->filters['campaign_id'] ?? null, fn (Builder $query, $campaignId) => $query->where('campaign_id', $campaignId));

        $timezone = config('app.display_timezone');
        $from = isset($this->filters['from']) ? CarbonImmutable::parse($this->filters['from'], $timezone)->startOfDay()->utc() : null;
        $to = isset($this->filters['to']) ? CarbonImmutable::parse($this->filters['to'], $timezone)->addDay()->startOfDay()->utc() : null;

        if ($from || $to) {
            $query->where(function (Builder $query) use ($from, $to) {
                $query->where(function (Builder $query) use ($from, $to) {
                    $query->whereNotNull('paid_at')
                        ->when($from, fn (Builder $query) => $query->where('paid_at', '>=', $from))
                        ->when($to, fn (Builder $query) => $query->where('paid_at', '<', $to));
                })->orWhere(function (Builder $query) use ($from, $to) {
                    $query->whereNull('paid_at')
                        ->when($from, fn (Builder $query) => $query->where('supported_at', '>=', $from))
                        ->when($to, fn (Builder $query) => $query->where('supported_at', '<', $to));
                });
            });
        }

        return $query;
    }

    public function transactions(): Builder
    {
        return $this->paymentQuery()
            ->with('campaign:id,title', 'user:id,name,contact')
            ->orderByRaw('COALESCE(paid_at, supported_at) DESC')
            ->orderByDesc('id');
    }

    public function summary(Collection $campaigns): array
    {
        $totals = ['count' => 0, 'collection_cents' => 0, 'sandbox_cents' => 0];
        $campaignTotals = [];
        $dailyTotals = [];
        $selectedCampaign = $this->filters['campaign_id'] ?? null;

        foreach ($campaigns as $campaign) {
            if ($selectedCampaign && $campaign->id !== (int) $selectedCampaign) {
                continue;
            }

            $campaignTotals[$campaign->id] = [
                'campaign_id' => $campaign->id,
                'title' => $campaign->title,
                'archived' => $campaign->archived_at !== null,
            ] + $totals;
        }

        // Read only the fields needed for totals, in bounded batches.
        $payments = $this->paymentQuery()
            ->select('id', 'campaign_id', 'payment_gateway', 'amount', 'paid_at', 'supported_at')
            ->lazyById(1000);

        foreach ($payments as $payment) {
            $date = $payment->collectionDate()->toDateString();
            $campaignId = $payment->campaign_id;
            $dailyKey = $date.':'.$campaignId;
            $dailyTotals[$dailyKey] ??= [
                'date' => $date,
                'campaign_id' => $campaignId,
                'title' => $campaignTotals[$campaignId]['title'],
            ] + ['count' => 0, 'collection_cents' => 0, 'sandbox_cents' => 0];

            $cents = BigDecimal::of($payment->amount)->multipliedBy(100)->toInt();
            $amountKey = $payment->isSandbox() ? 'sandbox_cents' : 'collection_cents';

            $totals['count']++;
            $totals[$amountKey] += $cents;
            $campaignTotals[$campaignId]['count']++;
            $campaignTotals[$campaignId][$amountKey] += $cents;
            $dailyTotals[$dailyKey]['count']++;
            $dailyTotals[$dailyKey][$amountKey] += $cents;
        }

        return [
            'totals' => $totals,
            'campaigns' => collect($campaignTotals)->values(),
            'daily' => collect($dailyTotals)->sortBy([['date', 'desc'], ['title', 'asc']])->values(),
        ];
    }

    public function period(): string
    {
        $from = $this->filters['from'] ?? null;
        $to = $this->filters['to'] ?? null;

        return match (true) {
            $from && $to => "$from to $to",
            (bool) $from => "From $from",
            (bool) $to => "Through $to",
            default => 'All dates',
        };
    }

    public function campaignLabel(Collection $campaigns): string
    {
        return isset($this->filters['campaign_id'])
            ? $campaigns->firstWhere('id', $this->filters['campaign_id'])->title
            : 'All campaigns';
    }
}
