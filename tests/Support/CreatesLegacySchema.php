<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Builds a tiny copy of the production tables inside the test database.
 *
 * Why this exists:
 * - The real app has no Laravel migrations. Schema comes from a MySQL dump.
 * - phpunit.xml points tests at SQLite `:memory:`, which starts empty.
 * - Importing docker/mysql/dbdump.db would be slow, private, and unnecessary
 *   for unit tests. We only recreate the tables a given test actually touches.
 *
 * How to use it:
 * - Extend Tests\Unit\DatabaseTestCase in a unit test that queries the DB.
 * - That base class calls createLegacySchema() before each test.
 * - Tests that never touch the database should keep extending Tests\TestCase.
 */
trait CreatesLegacySchema
{
    /**
     * Drop and recreate the six tables used by the first unit-test slice.
     *
     * Order matters: child tables (sale, transaction, claims) are dropped first so
     * foreign keys do not block the drop. They are created in parent-first
     * order for the same reason.
     */
    protected function createLegacySchema(): void
    {
        $this->guardAgainstRealDatabase();

        Schema::dropIfExists('transaction');
        Schema::dropIfExists('sale');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('history');
        Schema::dropIfExists('owner');
        Schema::dropIfExists('systemuser');

        $this->createSystemUserTable();
        $this->createOwnerTable();
        $this->createSaleTable();
        $this->createClaimsTable();
        $this->createTransactionTable();
        $this->createHistoryTable();
    }

    /**
     * Last line of defence: this helper drops and recreates tables.
     * If tests ever point at MySQL again, stop immediately instead of
     * touching onlinfi7_officekaterina.
     */
    private function guardAgainstRealDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                'Refusing to rebuild the test schema on '.$connection.' / '.$database.
                '. Unit tests must use SQLite :memory:.'
            );
        }
    }

    /**
     * Office login table.
     *
     * Production originally stored profile fields here and auth fields in a
     * second database. docker/mysql/01-unify-systemuser.sql copied password,
     * role, status, clientName, productType, and consecutiveFailLoginAttempts
     * onto this table. Tests need those auth columns or login/user code fails.
     */
    private function createSystemUserTable(): void
    {
        Schema::create('systemuser', function (Blueprint $table) {
            $table->string('username', 40)->primary();
            $table->string('password', 60)->default('');
            $table->string('role', 5)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->string('clientName', 40)->default('cyprus-insurances');
            $table->string('productType', 20)->nullable();
            $table->integer('consecutiveFailLoginAttempts')->nullable();
            $table->string('stateId', 20)->nullable();
            $table->string('title', 10)->nullable();
            $table->string('producer', 20)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('firstName', 70)->nullable();
            $table->string('lastName', 70)->nullable();
            $table->string('telephone', 20)->nullable();
            $table->string('cellphone', 20)->nullable();
            $table->string('profession', 20)->nullable();
            $table->string('email', 50);
            $table->dateTime('birthDate')->nullable();
            $table->dateTime('licenseIssueDate')->nullable();
        });
    }

    /**
     * Claims table for insurance claims.
     */
    private function createClaimsTable(): void
    {
        Schema::create('claims', function ($table) {
            $table->increments('id');
            $table->string('stateId', 20);
            $table->foreign('stateId')->references('stateId')->on('owner')->cascadeOnDelete();
            $table->string('title', 100)->nullable();
            $table->string('description', 255)->nullable();
            $table->date('date')->nullable();
            $table->string('status', 20)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Client / lead table.
     *
     * Production keys owners by stateId, which often contains a slash
     * (for example 5/28288). docker/mysql/02-add-owner-id.sql added a numeric
     * `id` so URLs can be /owners/{id}. stateId stays unique because sale and
     * other child tables still join on it.
     */
    private function createOwnerTable(): void
    {
        Schema::create('owner', function (Blueprint $table) {
            $table->increments('id');
            $table->string('stateId', 20)->unique();
            $table->string('firstName', 70)->nullable();
            $table->string('lastName', 70)->nullable();
            $table->string('type', 50)->nullable();
            $table->string('proposerType', 30)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('countryOfBirth', 30)->nullable();
            $table->string('countryOfResidence', 30)->nullable();
            $table->dateTime('birthDate')->nullable();
            $table->string('profession', 30)->nullable();
            $table->string('company', 50)->nullable();
            $table->string('telephone', 20)->nullable();
            $table->string('cellphone', 20)->nullable();
            $table->string('email', 50)->nullable();
            $table->string('unwantedCustomer', 5)->nullable();
            $table->string('reasonForUnwanted', 50)->nullable();
        });
    }

    /**
     * Insurance contract table. saleId is a string primary key, not an
     * auto-increment integer. stateId points at owner.stateId.
     */
    private function createSaleTable(): void
    {
        Schema::create('sale', function (Blueprint $table) {
            $table->string('saleId', 20)->primary();
            $table->string('company', 50)->nullable();
            $table->string('insuranceType', 50)->nullable();
            $table->string('coverageType', 50)->nullable();
            $table->dateTime('startDate')->nullable();
            $table->dateTime('endDate')->nullable();
            $table->string('associate', 50)->nullable();
            $table->string('producer', 70)->nullable();
            $table->string('status', 20)->nullable();
            $table->string('stateId', 20);
            $table->foreign('stateId')->references('stateId')->on('owner')->cascadeOnDelete();
        });
    }

    /**
     * Ledger rows for one contract. remainder is a running balance:
     * previous remainder + debit - credit. TransactionService reads the
     * latest transId to continue that balance.
     */
    private function createTransactionTable(): void
    {
        Schema::create('transaction', function (Blueprint $table) {
            $table->increments('transId');
            $table->string('producer', 20)->nullable();
            $table->string('receiptNo', 30)->nullable();
            $table->dateTime('transDate')->nullable();
            $table->string('details', 30)->nullable();
            $table->float('debit', 10, 2)->nullable();
            $table->float('credit', 10, 2)->nullable();
            $table->float('remainder', 10, 2)->nullable();
            $table->string('saleId', 20);
            $table->foreign('saleId')->references('saleId')->on('sale')->cascadeOnDelete();
        });
    }

    /**
     * Audit log written by HistoryService after create/update/delete actions.
     */
    private function createHistoryTable(): void
    {
        Schema::create('history', function (Blueprint $table) {
            $table->increments('historyId');
            $table->dateTime('transDate')->nullable();
            $table->string('username', 40)->nullable();
            $table->string('type', 30)->nullable();
            $table->string('subType', 30)->nullable();
            $table->string('parameterName', 20)->nullable();
            $table->string('parameterValue', 20)->nullable();
            $table->string('note', 200)->nullable();
        });
    }
}
