<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Support;
use App\Services\BkashSandboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function create(Request $request, BkashSandboxService $bkash): View
    {
        return view('user.support', [
            'campaigns' => Campaign::published()->orderBy('title')->get(['id', 'title']),
            'selectedCampaign' => $request->integer('campaign_id'),
            'bkashEnabled' => $bkash->enabled(),
            'minAmount' => BkashSandboxService::MIN_AMOUNT,
            'maxAmount' => BkashSandboxService::MAX_AMOUNT,
            'paymentMessage' => match ($request->query('payment_result')) {
                'failed' => 'The payment failed. Please try again.',
                'cancelled' => 'You cancelled checkout.',
                'unverified' => 'We could not verify the payment yet. Check your dashboard before paying again.',
                default => null,
            },
        ]);
    }

    public function store(Request $request, BkashSandboxService $bkash): RedirectResponse
    {
        if (! $bkash->enabled()) {
            return back()->withErrors(['payment' => 'bKash checkout is currently unavailable.']);
        }

        $validated = $request->validate([
            'gateway' => ['nullable', Rule::in([Support::BKASH_SANDBOX])],
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'donor_phone' => ['required', 'string', 'regex:/^\\+?[0-9]{7,15}$/'],
            'amount' => [
                'required', 'numeric', 'decimal:0,2',
                'min:'.BkashSandboxService::MIN_AMOUNT,
                'max:'.BkashSandboxService::MAX_AMOUNT,
            ],
        ]);

        $support = DB::transaction(function () use ($validated, $request) {
            $campaign = Campaign::published()->whereKey($validated['campaign_id'])->lockForUpdate()->first();

            if (! $campaign) {
                throw ValidationException::withMessages(['campaign_id' => 'This campaign is no longer accepting donations.']);
            }

            return Support::create([
                'user_id' => $request->user()->id,
                'campaign_id' => $campaign->id,
                'donor_phone' => $validated['donor_phone'],
                'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                'tran_id' => 'ECO-'.strtoupper(Str::random(10)).'-'.time(),
                'status' => 'pending',
                'currency' => 'BDT',
                'payment_gateway' => Support::BKASH_SANDBOX,
            ]);
        });

        $payment = $bkash->create($support);

        if ($payment === null) {
            $support->update(['status' => 'failed']);

            return redirect()->route('support.create', ['campaign_id' => $support->campaign_id])
                ->withInput()->withErrors(['payment' => 'Unable to start bKash Sandbox checkout. Please try again.']);
        }

        $support->update([
            'gateway_payment_id' => $payment['paymentId'],
            'gateway_signature' => $payment['signature'],
        ]);

        return redirect()->away($payment['bkashURL']);
    }
}
