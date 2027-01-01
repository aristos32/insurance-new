<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Note;

/**
 * Claims and notes are small records, but they are daily office work.
 * One create/delete path each is enough to catch a broken form or table.
 */
class ClaimAndNoteTest extends OfficeTestCase
{
    public function test_employee_can_record_and_delete_a_claim(): void
    {
        $this->makeOwner();

        $this->post('/claims', [
            'stateId' => 'C100',
            'amount' => 250,
            'claimDate' => '2026-03-01',
            'description' => 'Windscreen',
        ])->assertRedirect('/claims');

        $claim = Claim::query()->first();
        $this->assertNotNull($claim);
        $this->assertSame(250, $claim->amount);

        $this->get('/claims')->assertOk()->assertSee('Windscreen', false);

        $this->delete('/claims/'.$claim->claimId)->assertRedirect('/claims');
        $this->assertNull($claim->fresh());
    }

    public function test_employee_can_create_and_delete_a_note(): void
    {
        $this->post('/notes', [
            'type' => 'CLIENT',
            'description' => 'Call back Monday',
            'parameterName' => 'stateId',
            'parameterValue' => 'C100',
        ])->assertRedirect('/notes');

        $note = Note::query()->first();
        $this->assertNotNull($note);

        $this->get('/notes')->assertOk()->assertSee('Call back Monday', false);

        $this->delete('/notes/'.$note->notesId)->assertRedirect('/notes');
        $this->assertNull($note->fresh());
    }
}
