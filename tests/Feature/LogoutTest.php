<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use CreatesLegacySchema;

    // called before each test
    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }

    private function makeUser(): SystemUser
    {
        return SystemUser::create([
            'username' => 'office.user',
            'password' => md5('secret'),
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'office.user@example.com',
            'consecutiveFailLoginAttempts' => 0,
        ]);
    }

    private function logIn(SystemUser $user): void
    {
        $this->post('/login', [
            'username' => 'office.user',
            'password' => 'secret',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_cannot_log_out(): void
    {
        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public static function protectedRoutes(): array
    {
        return [
            'dashboard' => ['/'],
            'owners' => ['/owners'],
            'sales' => ['/sales'],
            'claims' => ['/claims'],
            'notes' => ['/notes'],
            'history' => ['/history'],
            'reports' => ['/reports'],
            'users' => ['/users'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guest_cannot_access_protected_pages(string $route): void
    {
        $this->get($route)->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logged_in_user_can_log_out(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_loses_access_to_protected_pages_after_logout(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout_clears_session_data(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $this->withSession(['notice' => 'should be cleared'])
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertNull(session('notice'));
        $this->assertGuest();
    }
}
