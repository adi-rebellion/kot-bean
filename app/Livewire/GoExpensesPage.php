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
        $this->syncParticipantDefaults();
    }

    public function addMember(): void
    {
        $this->validate([
            'newMemberName' => ['required', 'string', 'max:100'],
        ]);

        $member = $this->trip->members()->create([
            'name' => trim($this->newMemberName),
        ]);

        $this->participant_member_ids[] = $member->id;
        $this->paid_by_member_id ??= $member->id;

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
        $memberIds = $this->tripMemberIds();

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

        $this->reset(['description', 'amount']);
        $this->syncParticipantDefaults();
    }

    public function deleteExpense(int $expenseId): void
    {
        $this->tripExpense($expenseId)->delete();
    }

    public function render(GoExpenseSettlementService $settlement): View
    {
        $dashboard = $settlement->dashboard($this->trip);

        return view('livewire.go-expenses-page', [
            'members' => $dashboard['members'],
            'expenses' => $dashboard['expenses'],
            'summary' => $dashboard['summary'],
        ]);
    }

    private function syncParticipantDefaults(): void
    {
        $memberIds = $this->tripMemberIds();

        if ($memberIds === []) {
            $this->participant_member_ids = [];

            return;
        }

        $this->participant_member_ids = $memberIds;
        $this->paid_by_member_id ??= $memberIds[0];
    }

    /**
     * @return list<int>
     */
    private function tripMemberIds(): array
    {
        return $this->trip->members()
            ->orderBy('name')
            ->pluck('id')
            ->map(fn (int $id): int => $id)
            ->all();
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
