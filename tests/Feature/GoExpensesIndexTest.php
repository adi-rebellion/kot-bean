<?php

namespace Tests\Feature;

use App\Livewire\GoExpensesIndex;
use App\Models\GoTrip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoExpensesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_go_expenses_index_is_public(): void
    {
        $this->get(route('go-expenses'))
            ->assertSee('Create a trip');
    }

    public function test_creates_trip_and_opens_it(): void
    {
        $component = Livewire::test(GoExpensesIndex::class)
            ->set('tripName', 'Goa weekend')
            ->call('createTrip')
            ->assertHasNoErrors();

        $trip = GoTrip::query()->where('name', 'Goa weekend')->firstOrFail();

        $component->assertRedirect(route('go-expenses.trip', $trip));
        $this->assertNotSame('', $trip->share_token);
        $this->get(route('go-expenses.trip', $trip))
            ->assertSee('Goa weekend');
    }

    public function test_rejects_trip_without_a_name(): void
    {
        Livewire::test(GoExpensesIndex::class)
            ->set('tripName', '')
            ->call('createTrip')
            ->assertHasErrors(['tripName'])
            ->assertSee('The trip name field is required.');

        $this->assertSame(0, GoTrip::query()->count());
    }
}
