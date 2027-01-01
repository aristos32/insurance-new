<?php

namespace Tests\Feature;

use App\Models\Transaction;

/**
 * The ledger is a running balance: remainder = previous remainder + debit - credit.
 * A wrong remainder would show the wrong amount owed on the contract.
 */
class TransactionTest extends OfficeTestCase
{
    public function test_debit_and_credit_update_the_running_remainder(): void
    {
        $sale = $this->makeSale();

        $this->post('/transactions/contract/'.$sale->saleId, [
            'details' => 'NEW',
            'debit' => '100',
        ])->assertRedirect('/transactions/contract/'.$sale->saleId);

        $this->post('/transactions/contract/'.$sale->saleId, [
            'details' => 'PAYMENT',
            'credit' => '40',
            'receiptNo' => 'R-1',
        ])->assertRedirect('/transactions/contract/'.$sale->saleId);

        $remainders = Transaction::query()
            ->where('saleId', $sale->saleId)
            ->orderBy('transId')
            ->pluck('remainder')
            ->all();

        $this->assertSame([100.0, 60.0], array_map('floatval', $remainders));

        $this->get('/transactions/contract/'.$sale->saleId)
            ->assertOk()
            ->assertSee('60.00', false);
    }
}
