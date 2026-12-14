<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_and_edit_a_campaign_with_an_image(): void
    {
        Storage::fake('public');
        $admin = $this->account('admin');
        $photo = UploadedFile::fake()->createWithContent('campaign.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWfkAAAAASUVORK5CYII=',
        ));

        $details = [
            'title' => 'Dhaka’s urban trees',
            'location' => 'Dhaka',
            'goal' => 'Help **plant trees** near schools.',
            'target_amount' => '500.00',
        ];

        $this->actingAs($admin)->get(route('admin.home'))->assertOk();
        $this->get(route('admin.campaigns.create'))->assertOk();
        $this->post(route('admin.campaigns.store'), $details + ['image' => $photo])
            ->assertRedirect(route('admin.campaigns.index'));

        $campaign = Campaign::sole();
        Storage::disk('public')->assertExists(substr($campaign->image_url, strlen('storage/')));
        $this->get(route('admin.campaigns.edit', $campaign))->assertOk();
        $this->put(route('admin.campaigns.update', $campaign), array_replace($details, ['target_amount' => '750.00']))
            ->assertRedirect(route('admin.campaigns.index'));
        $this->assertSame('750.00', $campaign->refresh()->target_amount);
        $this->get(route('campaigns.show', $campaign))->assertOk()->assertSee('<strong>plant trees</strong>', false);
    }

    public function test_archiving_preserves_donations_and_hides_the_campaign_until_restored(): void
    {
        $admin = $this->account('admin');
        $donor = $this->account('user');
        $campaign = Campaign::create([
            'title' => 'Wetland conservation',
            'location' => 'Sylhet',
            'goal' => 'Restore an existing wetland.',
            'target_amount' => 500,
        ]);

        Support::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'tran_id' => 'archive-coverage',
            'amount' => '25.00',
            'status' => 'completed',
        ]);

        $this->actingAs($admin)->delete(route('admin.campaigns.destroy', $campaign))->assertRedirect();
        $this->get(route('campaigns.show', $campaign))->assertNotFound();
        $this->getJson(route('campaigns.json'))->assertExactJson([]);
        $this->assertDatabaseHas('support', ['tran_id' => 'archive-coverage', 'status' => 'completed']);

        $this->flushSession();
        $this->actingAs($donor)->get(route('dashboard'))->assertOk()->assertSee($campaign->title);
        $this->get(route('admin.home'))->assertForbidden();

        $this->flushSession();
        $this->actingAs($admin)->patch(route('admin.campaigns.restore', $campaign))->assertRedirect();
        $this->get(route('campaigns.show', $campaign))->assertOk();
    }

    public function test_only_an_admin_can_activate_a_member_and_admin_accounts_are_protected(): void
    {
        $admin = $this->account('admin');
        $member = $this->account('user');
        $applicant = $this->account('user', 'inactive');

        $this->actingAs($member)->patch(route('admin.users.status', $applicant), ['status' => 'active'])
            ->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($applicant->email);
        $this->patch(route('admin.users.status', $applicant), ['status' => 'active'])->assertRedirect();
        $this->patch(route('admin.users.status', $admin), ['status' => 'inactive'])->assertNotFound();

        $this->assertTrue($applicant->refresh()->isActive());
        $this->assertTrue($admin->refresh()->isActive());
    }

    private function account(string $role, string $status = 'active'): User
    {
        return User::create([
            'name' => 'EcoRise Test',
            'email' => uniqid('account-', true).'@example.test',
            'password' => 'test-password',
            'user_type' => $role,
            'user_status' => $status,
        ]);
    }
}
