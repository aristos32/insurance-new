<?php

namespace Tests\Feature;

use App\Services\TransactionService;

class DashboardTest extends OfficeTestCase
{
    public function test_dashboard_shows_live_office_totals_and_charts(): void
    {
        $this->makeOwner(['stateId' => 'LEAD1', 'type' => 'lead', 'firstName' => 'Nikos', 'lastName' => 'Lead']);
        $active = $this->makeSale([
            'saleId' => 'ACTIVE1',
            'company' => 'MINERVA_INSURANCE',
            'insuranceType' => 'MOTOR',
            'status' => 'ACTIVE',
            'startDate' => now()->startOfYear()->addDays(10),
            'endDate' => now()->addDays(12),
        ]);
        $this->makeSale([
            'saleId' => 'OLD1',
            'stateId' => 'C101',
            'company' => 'DEMCO',
            'insuranceType' => 'MEDICAL',
            'status' => 'EXPIRED',
            'startDate' => now()->subYears(2),
            'endDate' => now()->subYear(),
        ]);

        app(TransactionService::class)->record($active, 'NEW', 80);

        $this->get('/')
            ->assertOk()
            ->assertSee('Λογαριασμοί', false)
            ->assertSee('Ενεργά συμβόλαια', false)
            ->assertSee('Συμβόλαια με υπόλοιπο', false)
            ->assertSee('Συμβόλαια ανά έτος έναρξης', false)
            ->assertSee('Συμβόλαια ανά εταιρεία', false)
            ->assertSee('MINERVA_INSURANCE', false)
            ->assertSee('ACTIVE1', false)
            ->assertSee('80.00', false);
    }

    public function test_dashboard_hides_contracts_that_are_not_due_soon(): void
    {
        $this->makeSale([
            'saleId' => 'SOON',
            'endDate' => now()->addDays(10),
        ]);
        $this->makeSale([
            'saleId' => 'LATER',
            'stateId' => 'C101',
            'endDate' => now()->addDays(90),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('SOON', false)
            ->assertDontSee('LATER', false);
    }
}
