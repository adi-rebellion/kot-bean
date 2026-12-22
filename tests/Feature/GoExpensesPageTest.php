<?php

namespace Tests\Feature;

use App\Livewire\GoExpensesPage;
use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoExpensesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_go_expenses_page_is_public(): void
    {
        $this->get(route('go-expenses'))
            ->assertOk()
            ->assertSee('Go Expenses');
    }

    public function test_can_add_member_and_expense_with_settlement(): void
    {
        Livewire::test(GoExpensesPage::class)
            ->set('newMemberName', 'Alex')
            ->call('addMember')
            ->set('newMemberName', 'Sam')
            ->call('addMember')
            ->assertSet('newMemberName', '');

        $alex = GoExpenseMember::query()->where('name', 'Alex')->firstOrFail();
        $sam = GoExpenseMember::query()->where('name', 'Sam')->firstOrFail();

        Livewire::test(GoExpensesPage::class)
            ->set('description', 'Dinner')
            ->set('amount', '1000')
            ->set('paid_by_member_id', $alex->id)
            ->set('participant_member_ids', [$alex->id, $sam->id])
            ->call('saveExpense')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('go_shared_expenses', [
            'description' => 'Dinner',
            'amount' => '1000.00',
            'paid_by_member_id' => $alex->id,
        ]);

        $expense = GoSharedExpense::firstOrFail();
        $this->assertCount(2, $expense->participants);

        Livewire::test(GoExpensesPage::class)
            ->assertSee('₹1,000.00')
            ->assertSee('others owe them')
            ->assertSee('they owe group');
    }
}
