<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemUser;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class DashboardExpiringTest extends TestCase
{
    use CreatesLegacySchema;

    // called before each test
    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }

    public function test_dashboard_shows_expiring_bonds_in_greek_after_login(): void
    {
        // Force Greek locale
        App::setLocale('el');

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

        // Assert failed login attempts were reset
        $this->assertSame(0, $user->consecutiveFailLoginAttempts);
        // Assert password was upgraded to bcrypt
        $this->assertNotSame($legacyPassword, $user->getAuthPassword());
        // Assert password is correct
        $this->assertTrue(Hash::check('secret', (string) $user->getAuthPassword()));

        // Visit dashboard and check for Greek expiring text
        $response = $this->get('/');

        $response->assertOk();

        // The Greek translation key 'dashboard.expiring' produces:
        // 'Συμβόλαια που λήγουν εντός 30 ημερών' when days=30
        $response->assertSee('Συμβόλαια που λήγουν εντός 30 ημερών');
    }
}
