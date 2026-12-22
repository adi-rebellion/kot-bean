<?php

namespace App\Livewire;

use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Services\GoExpenseSettlementService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.go-expenses')]
#[Title('Go Expenses')]
class GoExpensesPage extends Component
{
    public string $newMemberName = '';

    public string $description = '';

    public string $amount = '';

    public ?int $paid_by_member_id = null;

    /** @var list<int> */
    public array $participant_member_ids = [];

    public function addMember(): void
    {
        $this->validate([
            'newMemberName' => ['required', 'string', 'max:100'],
        ]);

        GoExpenseMember::create([
            'name' => trim($this->newMemberName),
        ]);

        $this->reset('newMemberName');
    }

    public function removeMember(int $memberId): void
    {
        $member = GoExpenseMember::findOrFail($memberId);
        $member->delete();

        $this->participant_member_ids = array_values(array_diff(
            $this->participant_member_ids,
            [$memberId],
        ));

        if ($this->paid_by_member_id === $memberId) {
            $this->paid_by_member_id = null;
        }
    }

    public function saveExpense(): void
    {
        $memberIds = GoExpenseMember::query()->pluck('id')->all();

        $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_by_member_id' => ['required', Rule::in($memberIds)],
            'participant_member_ids' => ['required', 'array', 'min:1'],
            'participant_member_ids.*' => [Rule::in($memberIds)],
        ]);

        $expense = GoSharedExpense::create([
            'description' => trim($this->description),
            'amount' => round((float) $this->amount, 2),
            'paid_by_member_id' => $this->paid_by_member_id,
        ]);

        $expense->participants()->sync($this->participant_member_ids);

        $this->reset(['description', 'amount', 'paid_by_member_id', 'participant_member_ids']);
    }

    public function deleteExpense(int $expenseId): void
    {
        GoSharedExpense::findOrFail($expenseId)->delete();
    }

    public function render(): View
    {
        $settlement = app(GoExpenseSettlementService::class);

        return view('livewire.go-expenses-page', [
            'members' => GoExpenseMember::query()->orderBy('name')->get(),
            'expenses' => $settlement->recentExpenses(),
            'summary' => $settlement->summarize(),
        ]);
    }
}
