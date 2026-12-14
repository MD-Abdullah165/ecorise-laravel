<?php

namespace App\Services;

use App\Models\Support;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BkashSandboxService
{
    public const MIN_AMOUNT = 10;

    public const MAX_AMOUNT = 500000;

    private const BASE_URL = 'https://tokenized.sandbox.bka.sh/v2/tokenized-checkout/';

    public function enabled(): bool
    {
        if (! app()->environment('local', 'bkash-demo', 'testing') || ! config('bkash.sandbox_enabled')) {
            return false;
        }

        return filled(config('bkash.username'))
            && filled(config('bkash.password'))
            && filled(config('bkash.app_key'))
            && filled(config('bkash.app_secret'));
    }

    public function create(Support $support): ?array
    {
        $token = $this->token();

        if ($token === null) {
            return null;
        }

        $result = $this->request('payment/create', $this->paymentHeaders($token), [
            'mode' => '0011',
            'payerReference' => $support->tran_id,
            'callbackURL' => route('payment.bkash.callback'),
            'amount' => $support->amount,
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $support->tran_id,
        ]);

        $url = $result['bkashURL'] ?? null;

        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_HOST) !== 'sandbox.payment.bkash.com'
            || ! is_string($result['paymentId'] ?? null) || blank($result['paymentId'])
            || ! is_string($result['signature'] ?? null) || blank($result['signature'])) {
            return null;
        }

        return $result;
    }

    public function complete(Support $support): ?array
    {
        $token = $this->token();

        if ($token === null) {
            return null;
        }

        $headers = $this->paymentHeaders($token);
        $payload = ['paymentId' => $support->gateway_payment_id];
        $result = $this->request('payment/execute', $headers, $payload);

        if (($result['transactionStatus'] ?? null) !== 'Completed') {
            return $this->request('payment/status', $headers, $payload);
        }

        return $result;
    }

    private function token(): ?string
    {
        $cacheKey = 'bkash.sandbox.token.'.hash('sha256', (string) config('bkash.app_key'));

        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        $result = $this->request('auth/grant-token', [
            'username' => config('bkash.username'),
            'password' => config('bkash.password'),
        ], [
            'app_key' => config('bkash.app_key'),
            'app_secret' => config('bkash.app_secret'),
        ]);

        $token = $result['id_token'] ?? null;

        if (! is_string($token) || blank($token)) {
            return null;
        }

        $expiresIn = (int) ($result['expires_in'] ?? 0);
        if ($expiresIn > 60) {
            Cache::put($cacheKey, $token, $expiresIn - 60);
        }

        return $token;
    }

    private function paymentHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token, 'X-App-Key' => config('bkash.app_key')];
    }

    private function request(string $endpoint, array $headers, array $payload): ?array
    {
        try {
            $response = Http::acceptJson()->asJson()->withoutRedirecting()
                ->withHeaders($headers)->connectTimeout(10)->timeout(30)
                ->post(self::BASE_URL.$endpoint, $payload);
        } catch (ConnectionException) {
            Log::warning('bKash sandbox connection failed', ['operation' => $endpoint]);

            return null;
        }

        $body = $response->json();

        if (! $response->successful() || ! is_array($body)
            || (isset($body['statusCode']) && $body['statusCode'] !== '0000')) {
            Log::warning('bKash sandbox request failed', [
                'operation' => $endpoint,
                'http_status' => $response->status(),
                'status_code' => $body['statusCode'] ?? null,
            ]);

            return null;
        }

        return $body;
    }
}
