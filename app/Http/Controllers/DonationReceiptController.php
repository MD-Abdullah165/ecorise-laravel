<?php

namespace App\Http\Controllers;

use App\Models\Support;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DonationReceiptController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $donation = $request->hasValidSignature()
            ? Support::where('tran_id', $request->query('donation'))->where('status', 'completed')->first()
            : null;

        return $this->render($donation);
    }

    public function owned(Request $request, Support $donation): Response
    {
        abort_unless((int) $donation->user_id === (int) $request->user()->id && $donation->status === 'completed', 404);

        return $this->render($donation);
    }

    private function render(?Support $donation): Response
    {
        $donation?->loadMissing('campaign:id,title');

        return response()->view('payment.thank-you', compact('donation'), 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
