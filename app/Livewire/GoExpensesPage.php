<?php

namespace App\Livewire;

use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Models\GoTrip;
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
    public GoTrip $trip;

    public string $newMemberName = '';

    public string $description = '';

    public string $amount = '';

    public ?int $paid_by_member_id = null;

    /** @var list<int> */
    public array $participant_member_ids = [];

    public function mount(GoTrip $trip): void
    {
        $this->trip = $trip;
    }

    public function addMember(): void
    {
        $this->validate([
            'newMemberName' => ['required', 'string', 'max:100'],
        ]);

        $this->trip->members()->create([
            'name' => trim($this->newMemberName),
        ]);

        $this->reset('newMemberName');
    }

    public function removeMember(int $memberId): void
    {
        $member = $this->tripMember($memberId);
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
        $memberIds = $this->trip->members()->pluck('id')->all();

        $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_by_member_id' => ['required', Rule::in($memberIds)],
            'participant_member_ids' => ['required', 'array', 'min:1'],
            'participant_member_ids.*' => [Rule::in($memberIds)],
        ]);

        $expense = $this->trip->expenses()->create([
            'description' => trim($this->description),
            'amount' => round((float) $this->amount, 2),
            'paid_by_member_id' => $this->paid_by_member_id,
        ]);

        $expense->participants()->sync($this->participant_member_ids);

        $this->reset(['description', 'amount', 'paid_by_member_id', 'participant_member_ids']);
    }

    public function deleteExpense(int $expenseId): void
    {
        $this->tripExpense($expenseId)->delete();
    }

    public function render(): View
    {
        $settlement = app(GoExpenseSettlementService::class);

        return view('livewire.go-expenses-page', [
            'members' => $this->trip->members()->orderBy('name')->get(),
            'expenses' => $settlement->recentExpenses($this->trip),
            'summary' => $settlement->summarize($this->trip),
        ]);
    }

    private function tripMember(int $memberId): GoExpenseMember
    {
        return $this->trip->members()->whereKey($memberId)->firstOrFail();
    }

    private function tripExpense(int $expenseId): GoSharedExpense
    {
        return $this->trip->expenses()->whereKey($expenseId)->firstOrFail();
    }
}
