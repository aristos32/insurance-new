<?php

namespace Tests\Unit;

use App\Models\Owner;
use App\Models\Sale;
use App\Services\TransactionService;

/**
 * Direct service test for the running remainder. This is cheaper than a
 * browser-style request and locks the money formula used by contracts,
 * payments, and the balances report.
 */
class TransactionServiceTest extends DatabaseTestCase
{
    public function test_remainder_is_previous_balance_plus_debit_minus_credit(): void
    {
        Owner::create([
            'stateId' => 'C100',
            'firstName' => 'Maria',
            'lastName' => 'Georgiou',
            'type' => 'account',
        ]);

        $sale = Sale::create([
            'saleId' => 'POL100',
            'stateId' => 'C100',
            'insuranceType' => 'MOTOR',
            'status' => 'ACTIVE',
        ]);

        $service = new TransactionService;

        $first = $service->record($sale, 'NEW', 100);
        $second = $service->record($sale, 'PAYMENT', 0, 25.5);

        $this->assertSame(100.0, (float) $first->remainder);
        $this->assertSame(74.5, (float) $second->remainder);
    }
}
