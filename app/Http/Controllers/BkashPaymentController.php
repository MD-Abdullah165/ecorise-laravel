<?php

namespace App\Http\Controllers;

use App\Models\Support;
use App\Services\BkashSandboxService;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BkashPaymentController extends Controller
{
    public function callback(Request $request, BkashSandboxService $gateway): RedirectResponse
    {
        abort_unless($gateway->enabled(), 404);

        $paymentId = $request->query('paymentID');
        $signature = $request->query('signature');

        abort_unless(is_string($paymentId) && strlen($paymentId) <= 100 && is_string($signature), 404);

        $support = Support::where('payment_gateway', Support::BKASH_SANDBOX)
            ->where('gateway_payment_id', $paymentId)->firstOrFail();

        abort_unless($support->gateway_signature && hash_equals($support->gateway_signature, $signature), 404);

        if ($support->status === 'completed') {
            return redirect()->to($support->receiptUrl(), 303);
        }

        $status = $request->query('status');

        if (in_array($status, ['cancel', 'failure'], true)) {
            $outcome = $status === 'cancel' ? 'cancelled' : 'failed';
            Support::whereKey($support->id)->where('status', 'pending')->update(['status' => $outcome]);

            return $this->returnToSupport($support, $outcome);
        }

        abort_unless($status === 'success', 404);
        $payment = $gateway->complete($support);
        $amount = $payment['amount'] ?? null;
        $reference = $payment['trxId'] ?? null;
        $payerPhone = $payment['customerMsisdn'] ?? null;
        $payerPhone = is_string($payerPhone) && preg_match('/^\\+?[0-9]{7,15}$/D', $payerPhone) ? $payerPhone : null;

        $matchesDonation = ($payment['transactionStatus'] ?? null) === 'Completed'
            && ($payment['paymentId'] ?? null) === $support->gateway_payment_id
            && ($payment['merchantInvoiceNumber'] ?? null) === $support->tran_id
            && ($payment['currency'] ?? null) === $support->currency
            && is_numeric($amount)
            && BigDecimal::of($amount)->isEqualTo($support->amount);

        if ($matchesDonation && is_string($reference) && filled($reference) && $support->recordCompletedPayment($reference, $payerPhone)) {
            return redirect()->to($support->receiptUrl(), 303);
        }

        return $this->returnToSupport($support, 'unverified');
    }

    private function returnToSupport(Support $support, string $outcome): RedirectResponse
    {
        return redirect()->route('support.create', [
            'campaign_id' => $support->campaign_id,
            'payment_result' => $outcome,
        ], 303);
    }
}
