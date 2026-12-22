<?php

namespace Tests\Unit;

use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Models\GoTrip;
use App\Services\GoExpenseSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoExpenseSettlementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_simplify_settlements_for_two_members(): void
    {
        $settlements = app(GoExpenseSettlementService::class)->simplifySettlements([
            [
                'member_id' => 1,
                'name' => 'Alex',
                'total_paid' => 1000.0,
                'fair_share' => 500.0,
                'net_balance' => 500.0,
            ],
            [
                'member_id' => 2,
                'name' => 'Sam',
                'total_paid' => 0.0,
                'fair_share' => 500.0,
                'net_balance' => -500.0,
            ],
        ]);

        $this->assertCount(1, $settlements);
        $this->assertSame('Sam', $settlements[0]['from_name']);
        $this->assertSame('Alex', $settlements[0]['to_name']);
        $this->assertSame(500.0, $settlements[0]['amount']);
    }

    public function test_dashboard_includes_settlements_after_expenses(): void
    {
        $trip = GoTrip::factory()->create();
        $alex = GoExpenseMember::factory()->create(['go_trip_id' => $trip->id, 'name' => 'Alex']);
        $sam = GoExpenseMember::factory()->create(['go_trip_id' => $trip->id, 'name' => 'Sam']);
        $riya = GoExpenseMember::factory()->create(['go_trip_id' => $trip->id, 'name' => 'Riya']);

        $dinner = GoSharedExpense::factory()->create([
            'go_trip_id' => $trip->id,
            'description' => 'Dinner',
            'amount' => 900,
            'paid_by_member_id' => $alex->id,
        ]);
        $dinner->participants()->sync([$alex->id, $sam->id, $riya->id]);

        $cab = GoSharedExpense::factory()->create([
            'go_trip_id' => $trip->id,
            'description' => 'Cab',
            'amount' => 300,
            'paid_by_member_id' => $sam->id,
        ]);
        $cab->participants()->sync([$alex->id, $sam->id, $riya->id]);

        $summary = app(GoExpenseSettlementService::class)->dashboard($trip)['summary'];

        $this->assertSame(1200.0, $summary['trip_total']);
        $this->assertNotEmpty($summary['settlements']);

        $payerNames = array_column($summary['settlements'], 'from_name');
        $receiverNames = array_column($summary['settlements'], 'to_name');
        $this->assertContains('Riya', $payerNames);
        $this->assertContains('Alex', $receiverNames);
    }
}
