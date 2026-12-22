<div class="space-y-4 sm:space-y-6">
    <section class="go-expenses-hero overflow-hidden rounded-[1.75rem] p-5 text-white shadow-xl shadow-emerald-950/15 sm:p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-100/80">Start here</p>
        <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Create a trip</h2>
        <p class="mt-2 max-w-xl text-sm text-emerald-50/80">Name the trip, share the link, then add people and bills for that trip only.</p>

        <form wire:submit="createTrip" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="tripName" class="mb-1.5 block text-sm font-medium text-emerald-50">Trip name</label>
                <input
                    id="tripName"
                    wire:model="tripName"
                    type="text"
                    enterkeyhint="done"
                    placeholder="Goa weekend, office offsite…"
                    class="go-expenses-input"
                >
                @error('tripName')
                    <p class="mt-1.5 text-sm text-amber-200">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-amber-300 px-5 text-sm font-bold text-stone-900 sm:w-auto" wire:loading.attr="disabled" wire:target="createTrip">
                <span wire:loading.remove wire:target="createTrip">Create trip</span>
                <span wire:loading wire:target="createTrip">Creating…</span>
            </button>
        </form>
    </section>

    <section class="rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900">Your trips</h2>
        <p class="mt-1 text-sm text-slate-500">Open a trip to add members and bills.</p>

        @if ($trips->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                <p class="text-sm font-medium text-slate-700">No trips yet.</p>
                <p class="mt-1 text-sm text-slate-500">Create a trip above to start splitting costs.</p>
            </div>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($trips as $trip)
                    <li wire:key="trip-{{ $trip->id }}">
                        <a href="{{ route('go-expenses.trip', $trip) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/80 p-4 transition hover:border-teal-200 hover:bg-white">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">{{ $trip->name }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $trip->members_count }} {{ $trip->members_count === 1 ? 'person' : 'people' }}
                                    · {{ $trip->expenses_count }} {{ $trip->expenses_count === 1 ? 'bill' : 'bills' }}
                                </p>
                                @if ($trip->created_at)
                                    <p class="mt-1 text-xs text-slate-400">
                                        <time datetime="{{ $trip->created_at->toIso8601String() }}" title="{{ $trip->created_at->format('D, M j Y · g:i A') }}">
                                            Created {{ $trip->created_at->diffForHumans() }}
                                        </time>
                                    </p>
                                @endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-bold text-teal-700">₹{{ number_format((float) ($trip->expenses_sum_amount ?? 0), 2) }}</p>
                                <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Open</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
