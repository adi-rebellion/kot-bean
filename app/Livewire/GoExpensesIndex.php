<?php

namespace App\Livewire;

use App\Models\GoTrip;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.go-expenses')]
#[Title('Go Expenses')]
class GoExpensesIndex extends Component
{
    public string $tripName = '';

    public function createTrip(): void
    {
        $this->validate([
            'tripName' => ['required', 'string', 'max:100'],
        ]);

        $trip = GoTrip::create([
            'name' => trim($this->tripName),
        ]);

        $this->redirectRoute('go-expenses.trip', $trip, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.go-expenses-index', [
            'trips' => GoTrip::query()
                ->withCount(['members', 'expenses'])
                ->withSum('expenses', 'amount')
                ->latest()
                ->get(),
        ]);
    }
}
