<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_filters_history_and_can_only_open_their_own_completed_receipts(): void
    {
        $member = $this->account('member@example.test');
        $other = $this->account('other@example.test');
        $own = $this->donation($member, 'OWN-RECEIPT', 'completed', '2026-01-02 12:00:00');
        $pending = $this->donation($member, 'OWN-PENDING', 'pending', '2026-01-02 12:00:00');
        $foreign = $this->donation($other, 'OTHER-RECEIPT', 'completed', '2026-01-02 12:00:00');

        $this->get(route('dashboard.donations.receipt', $own->tran_id))->assertRedirect(route('signin'));

        $this->actingAs($member)
            ->get(route('dashboard', ['status' => 'completed']))
            ->assertOk()->assertSee($own->tran_id)->assertDontSee($pending->tran_id)->assertDontSee($foreign->tran_id);

        $this->get(route('dashboard.donations.receipt', $own->tran_id))
            ->assertOk()->assertSee('Donation confirmed')->assertSee('BANK-OWN-RECEIPT')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get(route('dashboard.donations.receipt', $pending->tran_id))->assertNotFound();
        $this->get(route('dashboard.donations.receipt', $foreign->tran_id))->assertNotFound();
    }

    public function test_admin_register_and_csv_export_share_status_reference_and_local_date_filters(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        $member = $this->account('member@example.test');
        $visible = $this->donation($member, 'VISIBLE', 'completed', '2026-01-01 18:30:00');
        $this->donation($member, 'BEFORE-DAY', 'completed', '2026-01-01 17:30:00');
        $this->donation($member, 'AFTER-DAY', 'completed', '2026-01-02 18:00:00');
        $this->donation($member, 'WRONG-STATUS', 'pending', '2026-01-02 12:00:00');

        $this->actingAs($member)->get(route('admin.donations.index'))->assertForbidden();
        $this->get(route('admin.donations.export'))->assertForbidden();
        $this->flushSession();

        $admin = $this->account('admin@example.test', 'admin');
        $filters = ['status' => 'completed', 'from' => '2026-01-02', 'to' => '2026-01-02'];

        $this->actingAs($admin)->get(route('admin.donations.index', $filters))->assertOk()
            ->assertSee($visible->tran_id)->assertDontSee('BANK-BEFORE-DAY')->assertDontSee('BANK-AFTER-DAY')->assertDontSee('BANK-WRONG-STATUS');
        $this->get(route('admin.donations.index', ['reference' => 'BANK-VISIBLE']))
            ->assertOk()->assertSee('BANK-VISIBLE')->assertDontSee('BANK-BEFORE-DAY');
        $this->get(route('admin.donations.index', ['from' => '2026-01-03', 'to' => '2026-01-02']))
            ->assertRedirect(route('admin.donations.index'))->assertSessionHasErrors('to');

        $download = $this->get(route('admin.donations.export', $filters))
            ->assertOk()->assertDownload('ecorise-donations.csv');
        $csv = $download->streamedContent();

        $this->assertStringContainsString('VISIBLE,BANK-VISIBLE', $csv);
        $this->assertStringContainsString('2026-01-02T00:30:00+06:00', $csv);
        $this->assertStringNotContainsString('BEFORE-DAY', $csv);
        $this->assertStringNotContainsString('AFTER-DAY', $csv);
        $this->assertStringNotContainsString('WRONG-STATUS', $csv);
        $this->assertStringNotContainsString($member->email, $csv);
    }

    private function donation(User $user, string $reference, string $status, string $date): Support
    {
        $campaign = Campaign::create([
            'title' => 'Test project '.$reference,
            'location' => 'Dhaka',
            'goal' => 'Protect the wetlands.',
            'target_amount' => 1000,
        ]);

        return Support::create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'tran_id' => $reference,
            'status' => $status,
            'bank_tran_id' => 'BANK-'.$reference,
            'amount' => '25.00',
            'supported_at' => $date,
        ]);
    }

    private function account(string $email, string $role = 'user'): User
    {
        return User::create([
            'name' => 'Test account',
            'email' => $email,
            'password' => 'test-password',
            'user_type' => $role,
            'user_status' => 'active',
        ]);
    }
}
