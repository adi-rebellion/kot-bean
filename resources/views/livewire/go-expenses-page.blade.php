<div class="space-y-8">
    <section class="rounded-2xl border border-emerald-200/80 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900">Trip members</h2>
        <p class="mt-1 text-sm text-slate-500">Add everyone who might pay or share costs on this trip.</p>

        <form wire:submit="addMember" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="newMemberName" class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input
                    id="newMemberName"
                    wire:model="newMemberName"
                    type="text"
                    placeholder="e.g. Aditya"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                @error('newMemberName')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Add member</button>
        </form>

        @if ($members->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member->id }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm font-medium text-slate-800">
                        {{ $member->name }}
                        <button
                            wire:click="removeMember({{ $member->id }})"
                            wire:confirm="Remove {{ $member->name }}? Their expenses will be deleted too."
                            type="button"
                            class="text-slate-400 hover:text-red-600"
                            aria-label="Remove {{ $member->name }}"
                        >&times;</button>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 text-sm text-slate-500">Add at least one member before recording expenses.</p>
        @endif
    </section>

    @if ($members->isNotEmpty())
        <section class="rounded-2xl border border-emerald-200/80 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900">New expense</h2>
            <p class="mt-1 text-sm text-slate-500">Who paid, what it was for, and who should split it.</p>

            <form wire:submit="saveExpense" class="mt-5 space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">What was this for?</label>
                    <input
                        wire:model="description"
                        type="text"
                        placeholder="Dinner, cab, hotel…"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Amount (₹)</label>
                        <input
                            wire:model="amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="0.00"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Paid by</label>
                        <select wire:model="paid_by_member_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Select…</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                        @error('paid_by_member_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium text-slate-700">Split between</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($members as $member)
                            <label
                                wire:key="participant-{{ $member->id }}"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition
                                    {{ in_array($member->id, $participant_member_ids, true)
                                        ? 'border-emerald-500 bg-emerald-50 text-emerald-900'
                                        : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}"
                            >
                                <input
                                    type="checkbox"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    value="{{ $member->id }}"
                                    wire:model="participant_member_ids"
                                >
                                {{ $member->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('participant_member_ids')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Add expense</button>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-emerald-200/80 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Dashboard</h2>
                <p class="mt-1 text-sm text-slate-500">Total trip spend and each person’s balance.</p>
            </div>
            <p class="text-2xl font-bold text-emerald-700">₹{{ number_format($summary['trip_total'], 2) }}</p>
        </div>

        @if ($summary['member_summaries'] !== [])
            <div class="mt-6 overflow-x-auto">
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
                                    'text-red-600' => $row['net_balance'] < 0,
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
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900">All expenses</h2>

        @if ($expenses->isEmpty())
            <p class="mt-3 text-sm text-slate-500">No expenses yet.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($expenses as $expense)
                    <li wire:key="expense-{{ $expense->id }}" class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $expense->description }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    Paid by {{ $expense->paidBy?->name ?? '—' }}
                                    · Split: {{ $expense->participants->pluck('name')->join(', ') ?: '—' }}
                                </p>
                                @php
                                    $splitCount = max(1, $expense->participants->count());
                                    $eachShare = round((float) $expense->amount / $splitCount, 2);
                                @endphp
                                <p class="mt-1 text-xs text-slate-400">₹{{ number_format($eachShare, 2) }} per person ({{ $splitCount }} people)</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <p class="text-lg font-bold text-emerald-700">₹{{ number_format((float) $expense->amount, 2) }}</p>
                                <button
                                    wire:click="deleteExpense({{ $expense->id }})"
                                    wire:confirm="Delete this expense?"
                                    type="button"
                                    class="text-sm font-medium text-red-600 hover:text-red-700"
                                >Delete</button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>