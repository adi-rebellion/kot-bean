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
     *         }>,
     *         settlements: list<array{
     *             from_member_id: int,
     *             from_name: string,
     *             to_member_id: int,
     *             to_name: string,
     *             amount: float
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
     *     }>,
     *     settlements: list<array{
     *         from_member_id: int,
     *         from_name: string,
     *         to_member_id: int,
     *         to_name: string,
     *         amount: float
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
     *     }>,
     *     settlements: list<array{
     *         from_member_id: int,
     *         from_name: string,
     *         to_member_id: int,
     *         to_name: string,
     *         amount: float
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
            'settlements' => $this->simplifySettlements($memberSummaries),
        ];
    }

    /**
     * @param  list<array{
     *     member_id: int,
     *     name: string,
     *     total_paid: float,
     *     fair_share: float,
     *     net_balance: float
     * }>  $memberSummaries
     * @return list<array{
     *     from_member_id: int,
     *     from_name: string,
     *     to_member_id: int,
     *     to_name: string,
     *     amount: float
     * }>
     */
    public function simplifySettlements(array $memberSummaries): array
    {
        $creditors = [];
        $debtors = [];

        foreach ($memberSummaries as $row) {
            $net = round((float) $row['net_balance'], 2);

            if ($net > 0) {
                $creditors[] = [
                    'member_id' => $row['member_id'],
                    'name' => $row['name'],
                    'balance' => $net,
                ];
            } elseif ($net < 0) {
                $debtors[] = [
                    'member_id' => $row['member_id'],
                    'name' => $row['name'],
                    'balance' => abs($net),
                ];
            }
        }

        usort($creditors, fn (array $left, array $right): int => $right['balance'] <=> $left['balance']);
        usort($debtors, fn (array $left, array $right): int => $right['balance'] <=> $left['balance']);

        $settlements = [];
        $creditorIndex = 0;
        $debtorIndex = 0;
        $creditorCount = count($creditors);
        $debtorCount = count($debtors);

        while ($creditorIndex < $creditorCount && $debtorIndex < $debtorCount) {
            $amount = round(min($creditors[$creditorIndex]['balance'], $debtors[$debtorIndex]['balance']), 2);

            if ($amount <= 0) {
                break;
            }

            $settlements[] = [
                'from_member_id' => $debtors[$debtorIndex]['member_id'],
                'from_name' => $debtors[$debtorIndex]['name'],
                'to_member_id' => $creditors[$creditorIndex]['member_id'],
                'to_name' => $creditors[$creditorIndex]['name'],
                'amount' => $amount,
            ];

            $creditors[$creditorIndex]['balance'] = round($creditors[$creditorIndex]['balance'] - $amount, 2);
            $debtors[$debtorIndex]['balance'] = round($debtors[$debtorIndex]['balance'] - $amount, 2);

            if ($creditors[$creditorIndex]['balance'] <= 0) {
                $creditorIndex++;
            }

            if ($debtors[$debtorIndex]['balance'] <= 0) {
                $debtorIndex++;
            }
        }

        return $settlements;
    }
}
