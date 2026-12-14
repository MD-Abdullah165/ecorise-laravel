<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterDonationsRequest;
use App\Models\Support;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDonationController extends Controller
{
    public function index(FilterDonationsRequest $request): View
    {
        $filters = $request->validated();
        $donations = $this->matchingDonations($filters)
            ->with('user:id,name', 'campaign:id,title')
            ->latest('supported_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.donations.index', [
            'donations' => $donations,
            'filters' => $filters,
            'statuses' => Support::STATUSES,
        ]);
    }

    public function export(FilterDonationsRequest $request): StreamedResponse
    {
        $query = $this->matchingDonations($request->validated());
        $timezone = config('app.display_timezone');

        return response()->streamDownload(function () use ($query, $timezone) {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['Reference', 'Provider reference', 'Member ID', 'Campaign ID', 'Amount', 'Currency', 'Status', 'Gateway', 'Date'], escape: '');

            foreach ($query->lazyById(500) as $donation) {
                fputcsv($output, [
                    $this->csvText($donation->tran_id),
                    $this->csvText($donation->bank_tran_id),
                    $donation->user_id,
                    $donation->campaign_id,
                    $donation->amount,
                    $this->csvText($donation->currency),
                    $donation->status,
                    $this->csvText($donation->payment_gateway),
                    $donation->supported_at->copy()->timezone($timezone)->toIso8601String(),
                ], escape: '');
            }

            fclose($output);
        }, 'ecorise-donations.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function matchingDonations(array $filters): Builder
    {
        $timezone = config('app.display_timezone');
        $query = Support::query();

        $reference = $filters['reference'] ?? null;

        if ($reference !== null && $reference !== '') {
            $query->where(fn (Builder $query) => $query
                ->where('tran_id', $reference)
                ->orWhere('bank_tran_id', $reference));
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        if ($from = $filters['from'] ?? null) {
            $query->where('supported_at', '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->utc());
        }

        if ($to = $filters['to'] ?? null) {
            $query->where('supported_at', '<', CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->utc());
        }

        return $query;
    }

    private function csvText(?string $value): string
    {
        // Export only plain identifiers so spreadsheet apps cannot interpret them as formulas.
        $value = trim((string) $value);

        return preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/', $value) === 1 ? $value : '';
    }
}
