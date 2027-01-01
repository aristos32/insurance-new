<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemUser;
use Illuminate\Support\Facades\Hash;

/**
 * User administration is limited to administrators. Creating a user must
 * store a bcrypt password, and an admin must not delete their own account.
 */
class UserManagementTest extends OfficeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->employee->role = UserRole::Administrator->value;
        $this->employee->save();
        $this->actingAs($this->employee->fresh());
    }

    public function test_administrator_can_create_an_office_user(): void
    {
        $this->post('/users', [
            'username' => 'new.employee',
            'password' => 'secret1',
            'role' => UserRole::Employee->value,
            'status' => 'ACTIVE',
            'productType' => 'OFFICE',
            'email' => 'new.employee@example.com',
        ])->assertRedirect('/users');

        $created = SystemUser::query()->find('new.employee');
        $this->assertNotNull($created);
        $this->assertTrue(Hash::check('secret1', (string) $created->password));

        $this->get('/users')->assertOk()->assertSee('new.employee', false);
    }

    public function test_administrator_cannot_delete_their_own_account(): void
    {
        $this->from('/users')
            ->delete('/users/'.$this->employee->username)
            ->assertRedirect('/users')
            ->assertSessionHasErrors('username');

        $this->assertNotNull($this->employee->fresh());
    }
}
