<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Schema;

/**
 * Proves the test schema helper actually creates the tables later unit tests
 * will insert into. If this fails, TransactionService / HistoryService tests
 * cannot run, even if those services are correct.
 */
class CreatesLegacySchemaTest extends DatabaseTestCase
{
    public function test_it_creates_the_tables_needed_by_unit_tests(): void
    {
        $this->assertTrue(Schema::hasTable('systemuser'));
        $this->assertTrue(Schema::hasTable('owner'));
        $this->assertTrue(Schema::hasTable('owneraddress'));
        $this->assertTrue(Schema::hasTable('sale'));
        $this->assertTrue(Schema::hasTable('claims'));
        $this->assertTrue(Schema::hasTable('notes'));
        $this->assertTrue(Schema::hasTable('transaction'));
        $this->assertTrue(Schema::hasTable('history'));
        $this->assertTrue(Schema::hasColumn('claims', 'claimId'));
    }

    public function test_systemuser_has_the_auth_columns_added_after_the_dump(): void
    {
        // These columns did not exist on the original office profile table.
        // They were added by docker/mysql/01-unify-systemuser.sql.
        $this->assertTrue(Schema::hasColumns('systemuser', [
            'password',
            'role',
            'status',
            'clientName',
            'productType',
            'consecutiveFailLoginAttempts',
        ]));
    }

    public function test_owner_has_the_numeric_id_used_in_urls(): void
    {
        // Added by docker/mysql/02-add-owner-id.sql because stateId may contain '/'.
        $this->assertTrue(Schema::hasColumn('owner', 'id'));
        $this->assertTrue(Schema::hasColumn('owner', 'stateId'));
    }
}
