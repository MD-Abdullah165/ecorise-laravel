<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class CollectionReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_collections_by_campaign_and_local_payment_date(): void
    {
        $data = $this->payments();
        $filters = ['campaign_id' => $data['first']->id, 'from' => '2026-01-02', 'to' => '2026-01-02'];

        $this->actingAs($data['member'])->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('admin.reports.excel'))->assertForbidden();
        $this->get(route('admin.reports.pdf'))->assertForbidden();
        $this->flushSession();

        $this->actingAs($data['admin'])->get(route('admin.reports.index', $filters))
            ->assertOk()
            ->assertViewHas('totals', ['count' => 3, 'collection_cents' => 3750, 'sandbox_cents' => 1525])
            ->assertViewHas('dailyTotals', fn ($days) => $days->total() === 1 && $days->first()['date'] === '2026-01-02')
            ->assertSee('BANK-PAID')
            ->assertSee('01000000001')
            ->assertSee('bKash wallet')
            ->assertSee('01000000002')
            ->assertSee('Donation contact')
            ->assertSee('Current member contact')
            ->assertDontSee('BEFORE-RANGE')
            ->assertDontSee('AFTER-RANGE')
            ->assertDontSee('PENDING-PAYMENT')
            ->assertDontSee('OTHER-CAMPAIGN');

        $this->get(route('admin.reports.index', ['from' => '2026-01-02', 'to' => '2026-01-02']))
            ->assertOk()
            ->assertViewHas('totals', ['count' => 4, 'collection_cents' => 4500, 'sandbox_cents' => 1525])
            ->assertViewHas('campaignTotals', fn ($campaigns) => $campaigns->total() === 3);

        $this->get(route('admin.reports.index', ['from' => '2026-01-03', 'to' => '2026-01-02']))
            ->assertRedirect(route('admin.reports.index'))->assertSessionHasErrors('to');

        $this->get(route('admin.donations.index', ['campaign_id' => $data['first']->id]))
            ->assertOk()->assertSee('BANK-PAID')->assertSee('01000000001')->assertDontSee('OTHER-CAMPAIGN');
    }

    public function test_excel_and_pdf_exports_use_the_same_filters_and_keep_phone_numbers_as_text(): void
    {
        $data = $this->payments();
        $filters = ['campaign_id' => $data['first']->id, 'from' => '2026-01-02', 'to' => '2026-01-02'];
        $this->actingAs($data['admin']);

        $download = $this->get(route('admin.reports.excel', $filters))->assertOk()
            ->assertDownload('ecorise-collection-report.xlsx');

        $path = $download->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($path);
        $sheets = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $sheets[$sheet->getName()][] = $row->toArray();
                }
            }
        } finally {
            $reader->close();
            unlink($path);
        }

        $this->assertSame(['Campaign totals', 'Daily collections', 'Transactions'], array_keys($sheets));
        $this->assertSame(['Total', '', 3, 37.5, 15.25], end($sheets['Campaign totals']));
        $this->assertSame(['2026-01-02', '=Sample Campaign', 3, 37.5, 15.25], $sheets['Daily collections'][1]);
        $this->assertCount(4, $sheets['Transactions']);
        $paid = collect($sheets['Transactions'])->first(fn ($row) => $row[4] === 'BANK-PAID');
        $this->assertSame('01000000001', $paid[5]);
        $this->assertSame('bKash wallet', $paid[6]);
        $this->assertSame('=Sample Campaign', $paid[1]);

        $pdf = $this->get(route('admin.reports.pdf', $filters))->assertOk()
            ->assertDownload('ecorise-collection-report.pdf')
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('no-store', $pdf->headers->get('Cache-Control'));
    }

    private function payments(): array
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        $member = $this->account('member@example.test', 'user');
        $admin = $this->account('admin@example.test', 'admin');
        $first = $this->campaign('=Sample Campaign');
        $second = $this->campaign('Second campaign');
        $this->campaign('Empty campaign');

        $this->payment($member, $first, 'PAID', '25.50', '2026-01-01 15:00:00', [
            'paid_at' => '2026-01-01 18:00:00', 'payer_phone' => '01000000001',
        ]);
        $this->payment($member, $first, 'SANDBOX', '15.25', '2026-01-02 12:00:00', [
            'payment_gateway' => Support::BKASH_SANDBOX, 'donor_phone' => '01000000002',
        ]);
        $this->payment($member, $first, 'LEGACY', '12.00', '2026-01-02 17:59:59');
        $this->payment($member, $second, 'OTHER-CAMPAIGN', '7.50', '2026-01-02 10:00:00');
        $this->payment($member, $first, 'BEFORE-RANGE', '99.00', '2026-01-01 17:59:59');
        $this->payment($member, $first, 'AFTER-RANGE', '99.00', '2026-01-02 18:00:00');
        $this->payment($member, $first, 'PENDING-PAYMENT', '999.00', '2026-01-02 10:00:00', ['status' => 'pending']);

        return compact('member', 'admin', 'first', 'second');
    }

    private function payment(User $user, Campaign $campaign, string $reference, string $amount, string $date, array $extra = []): void
    {
        Support::create(array_merge([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'tran_id' => $reference,
            'bank_tran_id' => 'BANK-'.$reference,
            'amount' => $amount,
            'status' => 'completed',
            'currency' => 'BDT',
            'payment_gateway' => 'legacy',
            'supported_at' => $date,
        ], $extra));
    }

    private function account(string $email, string $role): User
    {
        return User::create([
            'name' => 'Demo account',
            'email' => $email,
            'password' => 'test-password',
            'user_type' => $role,
            'user_status' => 'active',
            'contact' => '01000000003',
        ]);
    }

    private function campaign(string $title): Campaign
    {
        return Campaign::create([
            'title' => $title,
            'location' => 'Dhaka',
            'goal' => 'Support the environment.',
            'target_amount' => 1000,
        ]);
    }
}
