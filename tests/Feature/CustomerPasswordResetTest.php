<?php

namespace Tests\Feature;

use App\Notifications\CustomerResetPasswordNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders_for_guests(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('Send reset link')
            ->assertSee('Back to login');
    }

    public function test_registered_customer_receives_password_reset_notification(): void
    {
        Notification::fake();

        $user = $this->createCustomer('customer-reset-' . uniqid() . '@example.com');

        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Password reset link has been sent to your registered email ID.');

        Notification::assertSentTo($user, CustomerResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => strtolower($user->email),
        ]);
    }

    public function test_unknown_email_returns_generic_response_without_sending_notification(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'missing-' . uniqid() . '@example.com',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Password reset link has been sent to your registered email ID.');

        Notification::assertNothingSent();
    }

    public function test_admin_email_does_not_receive_customer_password_reset_mail(): void
    {
        Notification::fake();

        $admin = $this->createCustomer('admin-reset-' . uniqid() . '@example.com', true);

        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $admin->email,
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Password reset link has been sent to your registered email ID.');

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => strtolower($admin->email),
        ]);
    }

    public function test_forgot_password_validates_email_format(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'not-an-email',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_customer_can_reset_password_with_valid_token_and_login_with_new_password(): void
    {
        $user = $this->createCustomer('reset-success-' . uniqid() . '@example.com', false, 'OldPassword123');
        $token = Password::broker()->createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_success', 'Your password has been updated. Please sign in with your new password.');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewPassword123', $freshUser->password));
        $this->assertFalse(Hash::check('OldPassword123', $freshUser->password));

        $this->post(route('auth.login'), [
            'identifier' => $freshUser->email,
            'password' => 'NewPassword123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($freshUser);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('auth.login'), [
            'identifier' => $freshUser->email,
            'password' => 'OldPassword123',
        ])->assertSessionHasErrors(['identifier'], null, 'login');
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = $this->createCustomer('reset-expired-' . uniqid() . '@example.com', false, 'Password1234');
        $token = Password::broker()->createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', strtolower($user->email))
            ->update([
                'created_at' => now()->subMinutes(config('auth.passwords.users.expire', 60) + 10),
            ]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'Password5678',
                'password_confirmation' => 'Password5678',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Password1234', $user->fresh()->password));
    }

    public function test_reset_password_rejects_mismatched_confirmation_without_server_error(): void
    {
        $user = $this->createCustomer('reset-mismatch-' . uniqid() . '@example.com', false, 'Password1234');
        $token = Password::broker()->createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword123',
                'password_confirmation' => 'DifferentPassword123',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Password1234', $user->fresh()->password));
    }

    public function test_reset_password_requires_confirmation_without_server_error(): void
    {
        $user = $this->createCustomer('reset-empty-confirmation-' . uniqid() . '@example.com', false, 'Password1234');
        $token = Password::broker()->createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword123',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors('password_confirmation');

        $this->assertTrue(Hash::check('Password1234', $user->fresh()->password));
    }

    private function createCustomer(string $email, bool $isAdmin = false, string $password = 'password'): User
    {
        return User::create([
            'name' => 'Password Reset User',
            'first_name' => 'Password',
            'last_name' => 'Reset',
            'email' => strtolower($email),
            'mobile' => '98765' . random_int(10000, 99999),
            'password' => $password,
            'is_admin' => $isAdmin,
        ]);
    }
}
