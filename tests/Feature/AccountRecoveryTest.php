<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabled_recovery_sends_and_redeems_a_reset_link_once(): void
    {
        config(['app.password_reset_enabled' => true]);
        Notification::fake();

        $user = User::create([
            'name' => 'Test Donor',
            'email' => 'recovery@example.test',
            'password' => 'original-password',
            'user_status' => 'active',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();

        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $input = [
            'email' => $user->email,
            'token' => $notice->token,
            'password' => 'longer-new-password',
            'password_confirmation' => 'longer-new-password',
        ];

        $this->get(route('password.reset', ['token' => $notice->token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.reset.store'), $input)->assertRedirect(route('signin'));
        $this->assertTrue(Hash::check('longer-new-password', $user->refresh()->password));
        $this->post(route('password.reset.store'), $input)->assertSessionHasErrors('email');
    }
}
