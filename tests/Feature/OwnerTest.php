<?php

namespace Tests\Feature;

use App\Models\History;
use App\Models\Owner;
use App\Models\OwnerAddress;

/**
 * Clients are the root of the office workflow. These tests cover create,
 * search, update, delete, and the unique stateId rule.
 */
class OwnerTest extends OfficeTestCase
{
    public function test_employee_can_create_and_view_an_owner(): void
    {
        $this->post('/owners', [
            'stateId' => 'C200',
            'firstName' => 'Nikos',
            'lastName' => 'Ioannou',
            'type' => 'account',
            'email' => 'nikos@example.com',
            'street' => 'Makariou 10',
            'city' => 'Nicosia',
        ])->assertRedirect();

        $owner = Owner::query()->where('stateId', 'C200')->first();
        $this->assertNotNull($owner);
        $this->assertSame('Makariou 10', OwnerAddress::query()->where('stateId', 'C200')->value('street'));
        $this->assertTrue(History::query()->where('note', 'Created owner')->exists());

        $this->get('/owners/'.$owner->id)
            ->assertOk()
            ->assertSee('Nikos Ioannou', false)
            ->assertSee('C200', false);

        $this->get('/history')
            ->assertOk()
            ->assertSee('Created owner', false);
    }

    public function test_owner_state_id_must_be_unique(): void
    {
        $this->makeOwner(['stateId' => 'C200']);

        $this->from('/owners/create')
            ->post('/owners', [
                'stateId' => 'C200',
                'firstName' => 'Other',
                'lastName' => 'Person',
                'type' => 'account',
            ])
            ->assertRedirect('/owners/create')
            ->assertSessionHasErrors('stateId');
    }

    public function test_owner_search_finds_matching_client(): void
    {
        $this->makeOwner(['lastName' => 'Georgiou']);
        $this->makeOwner(['stateId' => 'C101', 'firstName' => 'Petros', 'lastName' => 'Other']);

        $this->get('/owners?q=Georgiou')
            ->assertOk()
            ->assertSee('Georgiou', false)
            ->assertDontSee('Petros', false);
    }

    public function test_employee_can_update_and_delete_an_owner(): void
    {
        $owner = $this->makeOwner();

        $this->put('/owners/'.$owner->id, [
            'firstName' => 'Maria',
            'lastName' => 'Updated',
            'type' => 'account',
        ])->assertRedirect('/owners/'.$owner->id);

        $this->assertSame('Updated', $owner->fresh()->lastName);

        $this->delete('/owners/'.$owner->id)->assertRedirect('/owners');
        $this->assertNull($owner->fresh());
    }
}
