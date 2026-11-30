<div class="p-4" wire:poll.15s>
    <header class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Order tracking</p>
        <h1 class="text-2xl font-bold text-zinc-900">{{ $presentation['order_number'] }}</h1>
        <p class="mt-2 inline-flex rounded-full bg-zinc-100 px-3 py-1 text-sm font-semibold text-zinc-800">{{ $presentation['status_label'] }}</p>
    </header>

    @if($presentation['estimated_ready_at'])
        <div class="mb-4 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-zinc-600">Estimated ready</p>
            <p class="text-lg font-semibold text-zinc-900">
                @if($presentation['estimated_prep_minutes'])
                    ~{{ $presentation['estimated_prep_minutes'] }} min
                @endif
            </p>
        </div>
    @endif

    <div class="mb-6 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-semibold text-zinc-900">Items</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($presentation['items'] as $item)
                <li class="flex justify-between gap-3">
                    <span>{{ $item['quantity'] }}× {{ $item['product_name'] }}</span>
                    <span>₹{{ number_format($item['total'], 2) }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 flex justify-between border-t border-zinc-100 pt-3 font-bold">
            <span>Total</span>
            <span>₹{{ number_format($presentation['total'], 2) }}</span>
        </p>
        <p class="mt-2 text-xs text-amber-800">Pay at the counter when you collect this order.</p>
    </div>

    <div class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-semibold text-zinc-900">Status timeline</h2>
        <ol class="mt-3 space-y-3">
            @foreach ($presentation['timeline'] as $event)
                <li class="flex gap-3 text-sm">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-zinc-400"></span>
                    <div>
                        <p class="font-medium text-zinc-900">{{ $event['label'] }}</p>
                        @if($event['at'])
                            <p class="text-xs text-zinc-500">{{ \Carbon\Carbon::parse($event['at'])->timezone($restaurant->resolvedTimezone())->format('M j, g:i A') }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <p class="mt-6 text-sm text-zinc-600">{{ $presentation['pickup_instructions'] }}</p>
</div>