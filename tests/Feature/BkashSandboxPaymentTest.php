<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BkashSandboxPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bkash.sandbox_enabled' => true,
            'bkash.username' => 'test-user',
            'bkash.password' => 'test-password',
            'bkash.app_key' => 'test-key',
            'bkash.app_secret' => 'test-secret',
        ]);

        Http::preventStrayRequests();
    }

    #[DataProvider('checkoutEnvironments')]
    public function test_bkash_checkout_recovers_a_completed_payment_after_a_timeout(string $environment, string $expectedTotal): void
    {
        $this->app->detectEnvironment(fn () => $environment);
        $this->withSession(['_token' => 'test-csrf-token'])->withHeader('X-CSRF-TOKEN', 'test-csrf-token');

        $base = 'https://tokenized.sandbox.bka.sh/v2/tokenized-checkout/';
        $checkoutUrl = 'https://sandbox.payment.bkash.com/?paymentId=demo-payment';
        Http::fake([
            $base.'auth/grant-token' => Http::response(['id_token' => 'test-token', 'expires_in' => 3600]),
            $base.'payment/create' => Http::response([
                'paymentId' => 'demo-payment',
                'bkashURL' => $checkoutUrl,
                'signature' => 'demo-signature',
            ]),
            $base.'payment/execute' => Http::failedConnection(),
            $base.'payment/status' => fn () => Http::response([
                'paymentId' => 'demo-payment',
                'transactionStatus' => 'Completed',
                'merchantInvoiceNumber' => Support::sole()->tran_id,
                'currency' => 'BDT',
                'amount' => '18.27',
                'trxId' => 'demo-bank-reference',
                'customerMsisdn' => '01000000001',
            ]),
        ]);

        $donor = User::create([
            'name' => 'Test Donor',
            'email' => 'donor@example.test',
            'password' => 'test-password',
            'user_status' => 'active',
        ]);
        $campaign = Campaign::create([
            'title' => 'Test Campaign',
            'location' => 'Dhaka',
            'goal' => 'A test goal',
            'target_amount' => 1000,
            'raised_amount' => 100,
        ]);

        $this->actingAs($donor)->get(route('support.create'))
            ->assertSee('Continue to bKash')
            ->assertDontSee('SSLCommerz');
        $this->post(route('support.store'), [
            'campaign_id' => $campaign->id,
            'amount' => '18.27',
            'gateway' => 'sslcommerz',
            'donor_phone' => '01000000002',
        ])->assertSessionHasErrors('gateway');
        $this->assertDatabaseEmpty('support');
        $this->get('/payment/success')->assertNotFound();
        $this->post('/payment/ipn')->assertNotFound();
        $this->post(route('support.store'), [
            'campaign_id' => $campaign->id,
            'amount' => '18.27',
        ])->assertSessionHasErrors('donor_phone');
        $this->assertDatabaseEmpty('support');
        $this->post(route('support.store'), [
            'campaign_id' => $campaign->id,
            'amount' => '18.27',
            'donor_phone' => '01000000002',
        ])->assertRedirect($checkoutUrl);

        $donation = Support::sole();
        $this->assertSame('pending', $donation->status);
        $this->assertSame('01000000002', $donation->donor_phone);
        Http::assertSent(fn (Request $request) => $request->url() === $base.'payment/create'
            && $request['amount'] === '18.27' && $request['merchantInvoiceNumber'] === $donation->tran_id
            && $request['callbackURL'] === route('payment.bkash.callback'));

        $callback = ['paymentID' => 'demo-payment', 'status' => 'success'];
        $this->get(route('payment.bkash.callback', $callback + ['signature' => 'incorrect']))
            ->assertNotFound();
        $this->assertSame('pending', $donation->refresh()->status);

        $callbackUrl = route('payment.bkash.callback', $callback + ['signature' => 'demo-signature']);
        $this->get($callbackUrl)->assertRedirectContains('/thank-you?');
        $this->get($callbackUrl)->assertRedirectContains('/thank-you?');

        $this->assertSame('completed', $donation->refresh()->status);
        $this->assertSame('demo-bank-reference', $donation->bank_tran_id);
        $this->assertSame('01000000001', $donation->payer_phone);
        $this->assertNotNull($donation->paid_at);
        $this->assertSame($expectedTotal, $campaign->refresh()->raised_amount);
        $dashboard = $this->get(route('dashboard'))->assertOk()->assertSee('bKash Sandbox');
        $dashboard->assertViewHas('totalDonated', fn ($amount) => (float) $amount === ($environment === 'bkash-demo' ? 18.27 : 0.0));
    }

    #[DataProvider('unsuccessfulCallbacks')]
    public function test_unsuccessful_bkash_callbacks_keep_the_campaign_total_unchanged(string $gatewayStatus, string $storedStatus): void
    {
        $donor = User::create([
            'name' => 'Test Donor',
            'email' => 'donor@example.test',
            'password' => 'test-password',
            'user_status' => 'active',
        ]);
        $campaign = Campaign::create([
            'title' => 'Test Campaign',
            'location' => 'Dhaka',
            'goal' => 'A test goal',
            'target_amount' => 1000,
            'raised_amount' => 100,
        ]);
        $donation = Support::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'payment_gateway' => Support::BKASH_SANDBOX,
            'gateway_payment_id' => 'test-payment',
            'gateway_signature' => 'test-signature',
            'tran_id' => 'TEST-REFERENCE',
            'status' => 'pending',
            'amount' => '20.00',
        ]);

        $this->get(route('payment.bkash.callback', [
            'paymentID' => 'test-payment',
            'status' => $gatewayStatus,
            'signature' => 'test-signature',
        ]))->assertRedirect(route('support.create', [
            'campaign_id' => $campaign->id,
            'payment_result' => $storedStatus,
        ]));

        $this->assertSame($storedStatus, $donation->refresh()->status);
        $this->assertSame('100.00', $campaign->refresh()->raised_amount);
        Http::assertNothingSent();
    }

    public static function unsuccessfulCallbacks(): array
    {
        return [
            'cancelled at checkout' => ['cancel', 'cancelled'],
            'declined at checkout' => ['failure', 'failed'],
        ];
    }

    public static function checkoutEnvironments(): array
    {
        return [
            'main app leaves funding totals alone' => ['testing', '100.00'],
            'isolated demo credits the campaign once' => ['bkash-demo', '118.27'],
        ];
    }
}
