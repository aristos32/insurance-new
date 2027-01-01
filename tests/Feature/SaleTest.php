<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\Transaction;
use App\Models\Vehicle;

/**
 * A contract belongs to a client. Creating a motor contract can also store
 * the vehicle and the opening debit that starts the ledger.
 */
class SaleTest extends OfficeTestCase
{
    public function test_employee_can_create_and_view_a_motor_contract(): void
    {
        $this->makeOwner();

        $this->post('/sales', [
            'saleId' => 'POL200',
            'stateId' => 'C100',
            'company' => 'Trust',
            'insuranceType' => 'MOTOR',
            'status' => 'ACTIVE',
            'producer' => 'kat',
            'startDate' => '2026-01-01',
            'endDate' => '2026-12-31',
            'regNumber' => 'ABC123',
            'initialDebit' => '150.50',
        ])->assertRedirect();

        $sale = Sale::query()->find('POL200');
        $this->assertNotNull($sale);
        $this->assertSame('ABC123', Vehicle::query()->where('saleId', 'POL200')->value('regNumber'));
        $this->assertSame(150.50, (float) Transaction::query()->where('saleId', 'POL200')->value('remainder'));

        $this->get('/sales/POL200')
            ->assertOk()
            ->assertSee('POL200', false)
            ->assertSee('ABC123', false);
    }

    public function test_contract_requires_an_existing_owner(): void
    {
        $this->from('/sales/create')
            ->post('/sales', [
                'saleId' => 'POL200',
                'stateId' => 'MISSING',
                'insuranceType' => 'MOTOR',
                'status' => 'ACTIVE',
            ])
            ->assertRedirect('/sales/create')
            ->assertSessionHasErrors('stateId');
    }
}
