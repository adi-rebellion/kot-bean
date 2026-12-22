<?php

namespace Tests\Feature;

use App\Livewire\GoExpensesPage;
use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Models\GoTrip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoExpensesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_trip_page_is_public(): void
    {
        $trip = GoTrip::factory()->create(['name' => 'Goa weekend']);

        $this->get(route('go-expenses.trip', $trip))
            ->assertSee('Goa weekend');
    }

    public function test_unknown_trip_token_returns_404(): void
    {
        $this->get('/go-expenses/missing-token')
            ->assertNotFound();
    }

    public function test_can_add_member_and_expense_with_settlement(): void
    {
        $trip = GoTrip::factory()->create();

        Livewire::test(GoExpensesPage::class, ['trip' => $trip])
            ->set('newMemberName', 'Alex')
            ->call('addMember')
            ->set('newMemberName', 'Sam')
            ->call('addMember')
            ->assertSet('newMemberName', '');

        $alex = GoExpenseMember::query()->where('go_trip_id', $trip->id)->where('name', 'Alex')->firstOrFail();
        $sam = GoExpenseMember::query()->where('go_trip_id', $trip->id)->where('name', 'Sam')->firstOrFail();

        Livewire::test(GoExpensesPage::class, ['trip' => $trip])
            ->set('description', 'Dinner')
            ->set('amount', '1000')
            ->set('paid_by_member_id', $alex->id)
            ->set('participant_member_ids', [$alex->id, $sam->id])
            ->call('saveExpense')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('go_shared_expenses', [
            'go_trip_id' => $trip->id,
            'description' => 'Dinner',
            'amount' => '1000.00',
            'paid_by_member_id' => $alex->id,
        ]);

        $expense = GoSharedExpense::query()->where('go_trip_id', $trip->id)->firstOrFail();
        $this->assertCount(2, $expense->participants);

        Livewire::test(GoExpensesPage::class, ['trip' => $trip])
            ->assertSee('Added')
            ->assertSee('ago')
            ->assertSee('Settle up')
            ->assertSee('Sam')
            ->assertSee('pays')
            ->assertSee('Alex')
            ->assertSee('₹500.00')
            ->assertSee('others owe them')
            ->assertSee('they owe group');
    }

    public function test_trip_page_hides_members_and_bills_from_another_trip(): void
    {
        $trip = GoTrip::factory()->create(['name' => 'Goa weekend']);
        $otherTrip = GoTrip::factory()->create(['name' => 'Office offsite']);
        GoExpenseMember::factory()->create([
            'go_trip_id' => $otherTrip->id,
            'name' => 'Hidden guest',
        ]);

        $this->get(route('go-expenses.trip', $trip))
            ->assertSee('Goa weekend')
            ->assertDontSee('Hidden guest');
    }

    public function test_participants_default_to_all_trip_members(): void
    {
        $trip = GoTrip::factory()->create();
        $alex = GoExpenseMember::factory()->create([
            'go_trip_id' => $trip->id,
            'name' => 'Alex',
        ]);
        $sam = GoExpenseMember::factory()->create([
            'go_trip_id' => $trip->id,
            'name' => 'Sam',
        ]);

        Livewire::test(GoExpensesPage::class, ['trip' => $trip])
            ->assertSet('participant_member_ids', [$alex->id, $sam->id])
            ->assertSet('paid_by_member_id', $alex->id);
    }

    public function test_cannot_save_expense_with_member_from_another_trip(): void
    {
        $trip = GoTrip::factory()->create();
        $alex = GoExpenseMember::factory()->create([
            'go_trip_id' => $trip->id,
            'name' => 'Alex',
        ]);
        $outsider = GoExpenseMember::factory()->create(['name' => 'Outsider']);

        Livewire::test(GoExpensesPage::class, ['trip' => $trip])
            ->set('description', 'Cab')
            ->set('amount', '400')
            ->set('paid_by_member_id', $outsider->id)
            ->set('participant_member_ids', [$alex->id, $outsider->id])
            ->call('saveExpense')
            ->assertHasErrors(['paid_by_member_id', 'participant_member_ids.1']);

        $this->assertSame(0, GoSharedExpense::query()->count());
    }
}
