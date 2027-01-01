<?php

namespace Tests\Feature;

use App\Services\TransactionService;

/**
 * Reports are how the office finds work: contracts about to expire, unpaid
 * balances, and production totals. Each test seeds one matching row and one
 * row that must stay hidden.
 */
class ReportTest extends OfficeTestCase
{
    public function test_expiring_report_lists_active_contracts_ending_soon(): void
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

        $this->get('/reports/expiring')
            ->assertOk()
            ->assertSee('SOON', false)
            ->assertDontSee('LATER', false);
    }

    public function test_balances_report_lists_contracts_with_unpaid_remainder(): void
    {
        $unpaid = $this->makeSale(['saleId' => 'DUE']);
        $paid = $this->makeSale(['saleId' => 'PAID', 'stateId' => 'C101']);

        $ledger = app(TransactionService::class);
        $ledger->record($unpaid, 'NEW', 80);
        $ledger->record($paid, 'NEW', 50);
        $ledger->record($paid, 'PAYMENT', 0, 50);

        $this->get('/reports/balances')
            ->assertOk()
            ->assertSee('DUE', false)
            ->assertDontSee('PAID', false);
    }

    public function test_production_report_counts_contracts_in_the_date_range(): void
    {
        $this->makeSale([
            'saleId' => 'INRANGE',
            'company' => 'Trust',
            'startDate' => '2026-06-15',
        ]);
        $this->makeSale([
            'saleId' => 'OLD',
            'stateId' => 'C101',
            'company' => 'OtherCo',
            'startDate' => '2024-06-15',
        ]);

        $this->get('/reports/production?from=2026-01-01&to=2026-12-31')
            ->assertOk()
            ->assertSee('Trust', false)
            ->assertDontSee('OtherCo', false);
    }
}
