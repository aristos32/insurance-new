<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemUser;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use CreatesLegacySchema;

    // called before each test
    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_user_can_log_in_with_valid_legacy_credentials(): void
    {
        $legacyPassword = md5('secret');
        $user = SystemUser::create([
            'username' => 'office.user',
            'password' => $legacyPassword,
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'office.user@example.com',
            'consecutiveFailLoginAttempts' => 2,
        ]);

        $response = $this->post('/login', [
            'username' => 'office.user',
            'password' => 'secret',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        // Assert that the failed login attempts were reset
        $this->assertSame(0, $user->consecutiveFailLoginAttempts);
        // Assert that the password was upgraded to bcrypt
        $this->assertNotSame($legacyPassword, $user->getAuthPassword());
        // Assert that the password is correct
        $this->assertTrue(Hash::check('secret', (string) $user->getAuthPassword()));
    }

    public function test_invalid_password_is_rejected(): void
    {
        SystemUser::create([
            'username' => 'office.user',
            'password' => md5('secret'),
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'office.user@example.com',
            'consecutiveFailLoginAttempts' => 0,
        ]);

        $this->from('/login')
            ->post('/login', [
                'username' => 'office.user',
                'password' => 'wrong',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_three_failed_logins_suspend_the_account(): void
    {
        $user = SystemUser::create([
            'username' => 'office.user',
            'password' => md5('secret'),
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'office.user@example.com',
            'consecutiveFailLoginAttempts' => 0,
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->from('/login')->post('/login', [
                'username' => 'office.user',
                'password' => 'wrong',
            ]);
        }

        $user->refresh();
        $this->assertSame('SUSPENDED', $user->status);
        $this->assertSame(3, $user->consecutiveFailLoginAttempts);
        $this->assertGuest();
    }
}
