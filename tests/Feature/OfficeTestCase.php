<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Owner;
use App\Models\Sale;
use App\Models\SystemUser;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

/**
 * Shared setup for office feature tests.
 *
 * Login itself is covered by LoginTest. These tests call actingAs() so they
 * skip password hashing and stay fast. The schema is the SQLite copy from
 * CreatesLegacySchema, never the office MySQL database.
 */
abstract class OfficeTestCase extends TestCase
{
    use CreatesLegacySchema;

    protected SystemUser $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
        $this->employee = $this->makeUser();
        $this->actingAs($this->employee);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeUser(array $overrides = []): SystemUser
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeOwner(array $overrides = []): Owner
    {
        return Owner::create(array_merge([
            'stateId' => 'C100',
            'firstName' => 'Maria',
            'lastName' => 'Georgiou',
            'type' => 'account',
            'email' => 'maria@example.com',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeSale(array $overrides = []): Sale
    {
        if (! Owner::query()->where('stateId', $overrides['stateId'] ?? 'C100')->exists()) {
            $this->makeOwner(['stateId' => $overrides['stateId'] ?? 'C100']);
        }

        return Sale::create(array_merge([
            'saleId' => 'POL100',
            'stateId' => 'C100',
            'company' => 'Trust',
            'insuranceType' => 'MOTOR',
            'status' => 'ACTIVE',
            'producer' => 'kat',
            'startDate' => now()->subMonth(),
            'endDate' => now()->addMonths(11),
        ], $overrides));
    }
}
