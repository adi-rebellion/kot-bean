@php
    $avatarTones = ['bg-teal-600', 'bg-amber-500', 'bg-sky-600', 'bg-rose-500', 'bg-violet-600', 'bg-emerald-700'];
    $memberCount = $members->count();
    $expenseCount = $expenses->count();
@endphp

<div class="space-y-4 sm:space-y-6">
    <a href="{{ route('go-expenses') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-teal-800">
        ← All trips
    </a>

    <section class="go-expenses-hero overflow-hidden rounded-[1.75rem] p-5 text-white shadow-xl shadow-emerald-950/15 sm:p-7">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-100/80">{{ $trip->name }}</p>
                <p class="mt-2 text-4xl font-bold tracking-tight sm:text-5xl">₹{{ number_format($summary['trip_total'], 2) }}</p>
                <p class="mt-2 text-sm text-emerald-50/80">Everyone’s spend, split fairly.</p>
            </div>
            <div class="shrink-0 rounded-2xl bg-white/10 px-3 py-2 text-right ring-1 ring-white/15">
                <p class="text-lg font-bold leading-none">{{ $memberCount }}</p>
                <p class="mt-1 text-[11px] uppercase tracking-wide text-emerald-50/75">{{ $memberCount === 1 ? 'person' : 'people' }}</p>
            </div>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-2">
            <div class="rounded-2xl bg-black/15 px-3 py-3 ring-1 ring-white/10">
                <p class="text-[11px] uppercase tracking-wide text-emerald-50/70">Bills</p>
                <p class="mt-1 text-lg font-semibold">{{ $expenseCount }}</p>
            </div>
            <div class="rounded-2xl bg-black/15 px-3 py-3 ring-1 ring-white/10">
                <p class="text-[11px] uppercase tracking-wide text-emerald-50/70">Share this trip</p>
                <p class="mt-1 text-sm font-medium text-amber-100">Same link for all</p>
            </div>
        </div>
    </section>

    @if ($members->isEmpty())
        <section id="people" class="scroll-mt-28 rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Trip members</h2>
            <p class="mt-1 text-sm text-slate-500">Add everyone who might pay or share costs on this trip.</p>

            <form wire:submit="addMember" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="newMemberName" class="mb-1.5 block text-sm font-medium text-slate-700">Name</label>
                    <input
                        id="newMemberName"
                        wire:model="newMemberName"
                        type="text"
                        autocomplete="name"
                        enterkeyhint="done"
                        placeholder="e.g. Aditya"
                        class="go-expenses-input"
                    >
                    @error('newMemberName')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="go-expenses-btn-primary sm:w-auto" wire:loading.attr="disabled" wire:target="addMember">
                    <span wire:loading.remove wire:target="addMember">Add member</span>
                    <span wire:loading wire:target="addMember">Adding…</span>
                </button>
            </form>

            <p class="mt-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900">Add at least one member before recording expenses.</p>
        </section>
    @endif

    <section id="balances" class="scroll-mt-28 rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Dashboard</h2>
            <p class="mt-1 text-sm text-slate-500">Total trip spend and each person’s balance.</p>
        </div>

        @if ($summary['member_summaries'] !== [])
            <ul class="mt-4 space-y-3 md:hidden">
                @foreach ($summary['member_summaries'] as $row)
                    @php $tone = $avatarTones[$row['member_id'] % count($avatarTones)]; @endphp
                    <li wire:key="summary-card-{{ $row['member_id'] }}" class="rounded-2xl border border-slate-100 bg-slate-50/80 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white {{ $tone }}">{{ strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <p class="truncate font-semibold text-slate-900">{{ $row['name'] }}</p>
                            </div>
                            <div @class([
                                'shrink-0 text-right',
                                'text-emerald-700' => $row['net_balance'] > 0,
                                'text-rose-600' => $row['net_balance'] < 0,
                                'text-slate-500' => $row['net_balance'] == 0,
                            ])>
                                @if ($row['net_balance'] > 0)
                                    <p class="font-bold">+₹{{ number_format($row['net_balance'], 2) }}</p>
                                    <p class="text-xs font-normal text-slate-500">others owe them</p>
                                @elseif ($row['net_balance'] < 0)
                                    <p class="font-bold">−₹{{ number_format(abs($row['net_balance']), 2) }}</p>
                                    <p class="text-xs font-normal text-slate-500">they owe group</p>
                                @else
                                    <p class="font-semibold">settled</p>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                            <div class="rounded-xl bg-white px-3 py-2">
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Paid</p>
                                <p class="font-semibold text-slate-800">₹{{ number_format($row['total_paid'], 2) }}</p>
                            </div>
                            <div class="rounded-xl bg-white px-3 py-2">
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Fair share</p>
                                <p class="font-semibold text-slate-800">₹{{ number_format($row['fair_share'], 2) }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6 hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Person</th>
                            <th class="px-3 py-2 text-right">Paid</th>
                            <th class="px-3 py-2 text-right">Fair share</th>
                            <th class="px-3 py-2 text-right">Net</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($summary['member_summaries'] as $row)
                            <tr wire:key="summary-{{ $row['member_id'] }}">
                                <td class="px-3 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-3 py-3 text-right text-slate-600">₹{{ number_format($row['total_paid'], 2) }}</td>
                                <td class="px-3 py-3 text-right text-slate-600">₹{{ number_format($row['fair_share'], 2) }}</td>
                                <td @class([
                                    'px-3 py-3 text-right font-semibold',
                                    'text-emerald-700' => $row['net_balance'] > 0,
                                    'text-rose-600' => $row['net_balance'] < 0,
                                    'text-slate-500' => $row['net_balance'] == 0,
                                ])>
                                    @if ($row['net_balance'] > 0)
                                        +₹{{ number_format($row['net_balance'], 2) }} <span class="block text-xs font-normal text-slate-500">others owe them</span>
                                    @elseif ($row['net_balance'] < 0)
                                        −₹{{ number_format(abs($row['net_balance']), 2) }} <span class="block text-xs font-normal text-slate-500">they owe group</span>
                                    @else
                                        settled
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-slate-400">Net = what they paid minus their equal share of every expense they were on.</p>
        @else
            <p class="mt-4 text-sm text-slate-500">Balances appear after you add people and expenses.</p>
        @endif
    </section>

    @if ($members->isNotEmpty())
        <section id="add-expense" class="scroll-mt-28 rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">New expense</h2>
            <p class="mt-1 text-sm text-slate-500">Who paid, what it was for, and who should split it.</p>

            <form wire:submit="saveExpense" class="mt-5 space-y-4">
                <div>
                    <label for="expenseDescription" class="mb-1.5 block text-sm font-medium text-slate-700">What was this for?</label>
                    <input
                        id="expenseDescription"
                        wire:model.live="description"
                        type="text"
                        enterkeyhint="next"
                        placeholder="Dinner, cab, hotel…"
                        class="go-expenses-input"
                    >
                    @error('description')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="expenseAmount" class="mb-1.5 block text-sm font-medium text-slate-700">Amount (₹)</label>
                        <input
                            id="expenseAmount"
                            wire:model.live="amount"
                            type="number"
                            inputmode="decimal"
                            step="0.01"
                            min="0.01"
                            placeholder="0.00"
                            class="go-expenses-input text-lg font-semibold"
                        >
                        @error('amount')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="paidByMember" class="mb-1.5 block text-sm font-medium text-slate-700">Paid by</label>
                        <select id="paidByMember" wire:model.live="paid_by_member_id" class="go-expenses-input">
                            <option value="">Select…</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                        @error('paid_by_member_id')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium text-slate-700">Split between</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($members as $member)
                            <label
                                wire:key="participant-{{ $member->id }}"
                                class="flex min-h-12 cursor-pointer items-center gap-2 rounded-2xl border px-3 py-2.5 text-sm font-medium transition
                                    {{ in_array($member->id, array_map('intval', $participant_member_ids), true)
                                        ? 'border-teal-500 bg-teal-50 text-teal-950 shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700' }}"
                            >
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                    value="{{ $member->id }}"
                                    wire:model.live="participant_member_ids"
                                >
                                <span class="truncate">{{ $member->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('participant_member_ids')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="go-expenses-btn-primary" wire:loading.attr="disabled" wire:target="saveExpense">
                    <span wire:loading.remove wire:target="saveExpense">Add expense</span>
                    <span wire:loading wire:target="saveExpense">Saving…</span>
                </button>
            </form>
        </section>
    @endif

    <section id="history" class="scroll-mt-28 rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900">All expenses</h2>

        @if ($expenses->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                <p class="text-sm font-medium text-slate-700">No expenses yet.</p>
                <p class="mt-1 text-sm text-slate-500">Add a bill after everyone is on the trip.</p>
            </div>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($expenses as $expense)
                    @php
                        $splitCount = max(1, $expense->participants->count());
                        $eachShare = round((float) $expense->amount / $splitCount, 2);
                        $payerName = $expense->paidBy?->name ?? '—';
                        $payerTone = $avatarTones[($expense->paid_by_member_id ?? 0) % count($avatarTones)];
                    @endphp
                    <li wire:key="expense-{{ $expense->id }}" class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white {{ $payerTone }}">{{ strtoupper(mb_substr($payerName, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="min-w-0 font-semibold text-slate-900">{{ $expense->description }}</p>
                                    <p class="shrink-0 text-base font-bold text-teal-700">₹{{ number_format((float) $expense->amount, 2) }}</p>
                                </div>
                                <p class="mt-1 text-sm leading-5 text-slate-500">
                                    Paid by {{ $payerName }}
                                </p>
                                <p class="mt-1 text-sm leading-5 text-slate-500">
                                    Split: {{ $expense->participants->pluck('name')->join(', ') ?: '—' }}
                                </p>
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <p class="text-xs leading-4 text-slate-400">₹{{ number_format($eachShare, 2) }} each · {{ $splitCount }} {{ $splitCount === 1 ? 'person' : 'people' }}</p>
                                    <button
                                        wire:click="deleteExpense({{ $expense->id }})"
                                        wire:confirm="Delete this expense?"
                                        type="button"
                                        class="min-h-10 shrink-0 rounded-full px-3 text-sm font-semibold text-rose-600 hover:bg-rose-50"
                                    >Delete</button>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($members->isNotEmpty())
        <section id="people" class="scroll-mt-28 rounded-[1.75rem] border border-white/70 bg-white/90 p-4 shadow-sm shadow-emerald-950/5 backdrop-blur sm:p-6">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Trip members</h2>
            <p class="mt-1 text-sm text-slate-500">Add everyone who might pay or share costs on this trip.</p>

            <form wire:submit="addMember" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="newMemberName" class="mb-1.5 block text-sm font-medium text-slate-700">Name</label>
                    <input
                        id="newMemberName"
                        wire:model="newMemberName"
                        type="text"
                        autocomplete="name"
                        enterkeyhint="done"
                        placeholder="e.g. Aditya"
                        class="go-expenses-input"
                    >
                    @error('newMemberName')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="go-expenses-btn-primary sm:w-auto" wire:loading.attr="disabled" wire:target="addMember">
                    <span wire:loading.remove wire:target="addMember">Add member</span>
                    <span wire:loading wire:target="addMember">Adding…</span>
                </button>
            </form>

            <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach ($members as $member)
                    @php $tone = $avatarTones[$member->id % count($avatarTones)]; @endphp
                    <li wire:key="member-{{ $member->id }}" class="flex min-h-12 items-center gap-2 rounded-2xl border border-slate-200/80 bg-slate-50 py-1 pl-1 pr-1.5 text-sm font-medium text-slate-800">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white {{ $tone }}">{{ strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $member->name }}</span>
                        <button
                            wire:click="removeMember({{ $member->id }})"
                            wire:confirm="Remove {{ $member->name }}? Their expenses will be deleted too."
                            type="button"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-lg leading-none text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                            aria-label="Remove {{ $member->name }}"
                        >&times;</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <nav class="go-expenses-dock safe-bottom sm:hidden" aria-label="Trip sections">
        <a href="#balances" class="go-expenses-dock-link">Balances</a>
        <a href="{{ $members->isNotEmpty() ? '#add-expense' : '#people' }}" class="go-expenses-dock-add">Add</a>
        <a href="#history" class="go-expenses-dock-link">Bills</a>
        <a href="#people" class="go-expenses-dock-link">People</a>
    </nav>
</div>
