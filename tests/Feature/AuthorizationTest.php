<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemUser;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeUser(array $overrides = []): SystemUser
    {
        return SystemUser::create(array_merge([
            'username' => 'office.user',
            'password' => md5('secret'),
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'office.user@example.com',
            'consecutiveFailLoginAttempts' => 0,
        ], $overrides));
    }

    private function logIn(SystemUser $user): void
    {
        $this->post('/login', [
            'username' => $user->username,
            'password' => 'secret',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_employee_can_open_owners_and_sales(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $this->get('/owners')
            ->assertOk()
            ->assertSee('Ιδιοκτήτες και ενδιαφερόμενοι', false);

        $this->get('/sales')
            ->assertOk()
            ->assertSee('Συμβόλαια', false);
    }

    public function test_employee_cannot_open_users(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $this->get('/users')->assertForbidden();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $this->makeUser(['status' => 'SUSPENDED']);

        $this->from('/login')
            ->post('/login', [
                'username' => 'office.user',
                'password' => 'secret',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_non_office_user_cannot_log_in(): void
    {
        $this->makeUser([
            'role' => UserRole::Customer->value,
            'productType' => 'OFFICE',
        ]);

        $this->from('/login')
            ->post('/login', [
                'username' => 'office.user',
                'password' => 'secret',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_with_non_office_product_type_cannot_log_in(): void
    {
        $this->makeUser(['productType' => 'CLIENT']);

        $this->from('/login')
            ->post('/login', [
                'username' => 'office.user',
                'password' => 'secret',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_stay_in_the_office(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $user->status = 'SUSPENDED';
        $user->save();

        // Feature tests reuse the auth guard. Forget it so the next request
        // reloads the user from the database, as a real browser request would.
        $this->app['auth']->forgetGuards();

        $this->get('/owners')->assertForbidden();
    }

    public function test_non_office_user_cannot_stay_in_the_office(): void
    {
        $user = $this->makeUser();
        $this->logIn($user);

        $user->productType = 'CLIENT';
        $user->save();

        $this->app['auth']->forgetGuards();

        $this->get('/owners')->assertForbidden();
    }
}
