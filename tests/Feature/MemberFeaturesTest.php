<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_save_and_remove_a_campaign_without_affecting_other_members(): void
    {
        $campaign = Campaign::create([
            'title' => 'Restore the riverbank',
            'location' => 'Dhaka',
            'goal' => 'The riverbank needs local support.',
            'target_amount' => 100,
        ]);

        $first = $this->account('first@example.test');
        $second = $this->account('second@example.test');
        $saveUrl = route('saved-campaigns.store', $campaign);

        $this->post($saveUrl)->assertRedirect(route('signin'));
        $this->flushSession();
        $this->actingAs($first)->get(route('campaigns.show', $campaign))->assertSee('Save campaign');
        $this->post($saveUrl)->assertRedirect(route('campaigns.show', $campaign));
        $this->post($saveUrl)->assertRedirect();

        $this->assertDatabaseCount('campaign_user', 1);
        $this->get(route('saved-campaigns.index'))->assertSee($campaign->title);

        $campaign->forceFill(['archived_at' => now()])->save();
        $this->get(route('saved-campaigns.index'))->assertDontSee($campaign->title);
        $this->post($saveUrl)->assertNotFound();
        $campaign->forceFill(['archived_at' => null])->save();

        $this->flushSession();
        $this->actingAs($second)->get(route('saved-campaigns.index'))->assertDontSee($campaign->title);
        $removeUrl = route('saved-campaigns.destroy', $campaign);
        $this->delete($removeUrl)->assertRedirect();
        $this->assertDatabaseCount('campaign_user', 1);

        $this->flushSession();
        $this->actingAs($first)->delete($removeUrl)->assertRedirect(route('saved-campaigns.index'));
        $this->assertDatabaseEmpty('campaign_user');
    }

    public function test_registration_approval_profile_password_change_and_signout(): void
    {
        $credentials = ['email' => 'applicant@example.test', 'password' => 'initial-password'];

        $this->get(route('signup'))->assertOk();
        $this->post(route('signup.store'), $credentials + [
            'name' => 'New Member',
            'password_confirmation' => $credentials['password'],
        ])->assertRedirect(route('signin'));
        $applicant = User::where('email', $credentials['email'])->sole();
        $this->assertFalse($applicant->isActive());
        $this->post(route('signin.attempt'), $credentials)->assertSessionHasErrors('email');

        $admin = $this->account('admin@example.test', 'admin');
        $this->flushSession();
        $this->actingAs($admin)->patch(route('admin.users.status', $applicant), ['status' => 'active'])->assertRedirect();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('signin.attempt'), $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($applicant);
        $this->get(route('dashboard'))->assertOk();
        $this->post(route('dashboard.update'), [
            'name' => 'Updated Member',
            'address' => 'Dhaka',
            'contact' => '01700000000',
        ])->assertRedirect(route('dashboard'));
        $this->assertSame('Updated Member', $applicant->refresh()->name);

        $this->get(route('password.change'))->assertOk();
        $this->post(route('password.update'), [
            'current_password' => $credentials['password'],
            'password' => 'updated-password',
            'password_confirmation' => 'updated-password',
        ])->assertRedirect(route('password.change'));
        $this->assertTrue(Hash::check('updated-password', $applicant->refresh()->password));
        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('dashboard'))->assertRedirect(route('signin'));
        $this->post(route('signin.attempt'), $credentials)->assertSessionHasErrors('email');
        $this->post(route('signin.attempt'), array_replace($credentials, ['password' => 'updated-password']))
            ->assertRedirect(route('dashboard'));
    }

    private function account(string $email, string $role = 'user'): User
    {
        return User::create([
            'name' => 'Test Member',
            'email' => $email,
            'password' => 'test-password',
            'user_type' => $role,
            'user_status' => 'active',
        ]);
    }
}
