<?php

namespace App\Services;

use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Models\GoTrip;
use Illuminate\Support\Collection;

class GoExpenseSettlementService
{
    /**
     * @return array{
     *     members: Collection<int, GoExpenseMember>,
     *     expenses: Collection<int, GoSharedExpense>,
     *     summary: array{
     *         trip_total: float,
     *         member_summaries: list<array{
     *             member_id: int,
     *             name: string,
     *             total_paid: float,
     *             fair_share: float,
     *             net_balance: float
     *         }>
     *     }
     * }
     */
    public function dashboard(GoTrip $trip): array
    {
        $members = $trip->members()->orderBy('name')->get();

        $expenses = $trip->expenses()
            ->with([
                'paidBy:id,name',
                'participants:id,name',
            ])
            ->latest()
            ->get();

        return [
            'members' => $members,
            'expenses' => $expenses,
            'summary' => $this->summarizeFrom($members, $expenses),
        ];
    }

    /**
     * @return array{
     *     trip_total: float,
     *     member_summaries: list<array{
     *         member_id: int,
     *         name: string,
     *         total_paid: float,
     *         fair_share: float,
     *         net_balance: float
     *     }>
     * }
     */
    public function summarize(GoTrip $trip): array
    {
        $dashboard = $this->dashboard($trip);

        return $dashboard['summary'];
    }

    /**
     * @return Collection<int, GoSharedExpense>
     */
    public function recentExpenses(GoTrip $trip): Collection
    {
        return $this->dashboard($trip)['expenses'];
    }

    /**
     * @param  Collection<int, GoExpenseMember>  $members
     * @param  Collection<int, GoSharedExpense>  $expenses
     * @return array{
     *     trip_total: float,
     *     member_summaries: list<array{
     *         member_id: int,
     *         name: string,
     *         total_paid: float,
     *         fair_share: float,
     *         net_balance: float
     *     }>
     * }
     */
    private function summarizeFrom(Collection $members, Collection $expenses): array
    {
        $paidTotals = array_fill_keys($members->pluck('id')->all(), 0.0);
        $shareTotals = array_fill_keys($members->pluck('id')->all(), 0.0);

        foreach ($expenses as $expense) {
            $amount = (float) $expense->amount;
            $paidTotals[$expense->paid_by_member_id] = ($paidTotals[$expense->paid_by_member_id] ?? 0) + $amount;

            $participantIds = $expense->participants->pluck('id');
            $count = max(1, $participantIds->count());
            $split = round($amount / $count, 2);
            $allocated = 0.0;

            foreach ($participantIds->values() as $index => $memberId) {
                $portion = $index === $count - 1
                    ? round($amount - $allocated, 2)
                    : $split;
                $allocated += $portion;
                $shareTotals[$memberId] = ($shareTotals[$memberId] ?? 0) + $portion;
            }
        }

        $memberSummaries = $members->map(function (GoExpenseMember $member) use ($paidTotals, $shareTotals): array {
            $paid = round((float) ($paidTotals[$member->id] ?? 0), 2);
            $share = round((float) ($shareTotals[$member->id] ?? 0), 2);

            return [
                'member_id' => $member->id,
                'name' => $member->name,
                'total_paid' => $paid,
                'fair_share' => $share,
                'net_balance' => round($paid - $share, 2),
            ];
        })->values()->all();

        return [
            'trip_total' => round((float) $expenses->sum(fn (GoSharedExpense $expense): float => (float) $expense->amount), 2),
            'member_summaries' => $memberSummaries,
        ];
    }
}
