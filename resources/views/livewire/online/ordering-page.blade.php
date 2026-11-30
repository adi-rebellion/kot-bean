<div class="flex min-h-screen flex-col pb-24">
    <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white/95 px-4 py-4 backdrop-blur">
        <div class="flex items-center gap-3">
            @if($restaurant->logoUrl())
                <img src="{{ $restaurant->logoUrl() }}" alt="" class="h-10 w-10 rounded-xl object-cover">
            @endif
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Pickup</p>
                <h1 class="text-lg font-bold text-zinc-900">{{ $restaurant->name }}</h1>
            </div>
        </div>
    </header>

    @if ($errorMessage)
        <div class="mx-4 mt-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">{{ $errorMessage }}</div>
    @endif
    @if ($successMessage)
        <div class="mx-4 mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ $successMessage }}</div>
    @endif

    @if ($step === 'menu')
        <div class="space-y-6 p-4">
            @foreach ($categories as $category)
                <section wire:key="cat-{{ $category->id }}">
                    <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-zinc-500">{{ $category->name }}</h2>
                    <div class="grid gap-3">
                        @foreach ($category->products as $product)
                            <article wire:key="product-{{ $product->id }}" class="flex gap-3 rounded-2xl border border-zinc-200 bg-white p-3 shadow-sm">
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-semibold text-zinc-900">{{ $product->name }}</h3>
                                    @if($product->description)
                                        <p class="mt-1 line-clamp-2 text-sm text-zinc-600">{{ $product->description }}</p>
                                    @endif
                                    <p class="mt-2 text-sm font-bold" style="color: var(--brand)">₹{{ number_format((float) $product->effective_price, 0) }}</p>
                                </div>
                                <button type="button" wire:click="addProduct({{ $product->id }})" class="shrink-0 rounded-xl px-3 py-2 text-sm font-bold text-zinc-950" style="background: var(--brand)">
                                    Add
                                </button>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @elseif ($step === 'cart')
        <div class="space-y-3 p-4">
            @forelse ($cart['items'] as $item)
                <div wire:key="cart-{{ $item['line_key'] }}" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $item['product_name'] }} @if($item['variant_name'])<span class="text-zinc-500">({{ $item['variant_name'] }})</span>@endif</p>
                            @if(!empty($item['modifiers']))
                                <p class="mt-1 text-xs text-zinc-500">{{ collect($item['modifiers'])->pluck('name')->implode(', ') }}</p>
                            @endif
                            @if(!empty($item['notes']))
                                <p class="mt-1 text-xs italic text-zinc-500">{{ $item['notes'] }}</p>
                            @endif
                            <p class="mt-2 text-sm text-zinc-600">₹{{ number_format($item['line_total'], 2) }}</p>
                        </div>
                        <button type="button" wire:click="removeCartLine('{{ $item['line_key'] }}')" class="text-xs font-medium text-red-600">Remove</button>
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <button type="button" wire:click="updateCartQuantity('{{ $item['line_key'] }}', {{ max(0, $item['quantity'] - 1) }})" class="flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-300 text-lg font-bold">−</button>
                        <span class="min-w-[2rem] text-center text-sm font-semibold">{{ $item['quantity'] }}</span>
                        <button type="button" wire:click="updateCartQuantity('{{ $item['line_key'] }}', {{ $item['quantity'] + 1 }})" class="flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-300 text-lg font-bold">+</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-600">Your cart is empty.</p>
            @endforelse

            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-zinc-200">
                <label class="text-sm font-medium text-zinc-700">Promo code</label>
                <div class="mt-2 flex gap-2">
                    <input wire:model="promoCode" type="text" class="w-full rounded-xl border-zinc-300 text-sm" placeholder="Optional">
                    <button type="button" wire:click="applyPromo" class="rounded-xl border border-zinc-300 px-3 text-sm font-semibold">Apply</button>
                </div>
                <dl class="mt-4 space-y-1 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-600">Subtotal</dt><dd>₹{{ number_format($cart['subtotal'], 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-600">Tax</dt><dd>₹{{ number_format($cart['tax_amount'], 2) }}</dd></div>
                    <div class="flex justify-between font-bold"><dt>Total</dt><dd>₹{{ number_format($cart['total'], 2) }}</dd></div>
                </dl>
            </div>
        </div>
    @elseif ($step === 'checkout')
        <div class="space-y-4 p-4">
            <p class="text-sm text-zinc-600">{{ $pickupInstructions }}</p>
            <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900">Pay at the counter when you pick up your order.</p>

            <div class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-zinc-200">
                <div>
                    <label class="text-sm font-medium">Your name</label>
                    <input wire:model="customerName" type="text" class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium">Email</label>
                    <input wire:model="customerEmail" type="email" class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                </div>
                @unless($verified)
                    <button type="button" wire:click="sendOtp" class="w-full rounded-xl py-2.5 text-sm font-bold text-zinc-950" style="background: var(--brand)">Send verification code</button>
                    <div>
                        <label class="text-sm font-medium">6-digit code</label>
                        <input wire:model="otpCode" type="text" inputmode="numeric" maxlength="6" class="mt-1 w-full rounded-xl border-zinc-300 text-sm tracking-widest">
                    </div>
                    <button type="button" wire:click="verifyOtp" class="w-full rounded-xl border border-zinc-300 py-2.5 text-sm font-semibold">Verify email</button>
                @else
                    <p class="text-sm text-emerald-700">Verified as {{ $verified['email'] }}</p>
                @endunless
            </div>

            <div>
                <label class="text-sm font-medium">Order notes (optional)</label>
                <textarea wire:model="orderNotes" rows="2" class="mt-1 w-full rounded-xl border-zinc-300 text-sm"></textarea>
            </div>

            @if($verified)
                <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" class="w-full rounded-xl py-3 text-sm font-bold text-zinc-950 disabled:opacity-50" style="background: var(--brand)">
                    Place pickup order
                </button>
            @endif
        </div>
    @elseif ($step === 'confirmed' && $placedOrder)
        <div class="space-y-4 p-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-zinc-200">
                <p class="text-sm text-zinc-500">Order number</p>
                <p class="text-2xl font-bold">{{ $placedOrder['order_number'] }}</p>
                <p class="mt-3 text-sm text-zinc-600">Total ₹{{ number_format($placedOrder['total'], 2) }}</p>
                @if($placedOrder['estimated_prep_minutes'])
                    <p class="mt-1 text-sm font-medium text-zinc-900">Ready in about {{ $placedOrder['estimated_prep_minutes'] }} minutes</p>
                @endif
            </div>
            @if($trackingUrl)
                <a href="{{ $trackingUrl }}" class="block w-full rounded-xl py-3 text-center text-sm font-bold text-zinc-950" style="background: var(--brand)">Track your order</a>
            @endif
        </div>
    @endif

    @if ($showCustomizeModal && $customizeProduct)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-900/50 p-4 sm:items-center">
            <div class="max-h-[85dvh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl">
                <h2 class="text-lg font-bold text-zinc-900">{{ $customizeProduct->name }}</h2>
                @if ($customizeProduct->has_variants && $customizeProduct->variants->where('is_available', true)->isNotEmpty())
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Choose size</p>
                    <div class="mt-2 grid gap-2">
                        @foreach ($customizeProduct->variants->where('is_available', true) as $variant)
                            <button
                                wire:key="v-{{ $variant->id }}"
                                type="button"
                                wire:click="$set('selectedVariantId', {{ $variant->id }})"
                                class="flex items-center justify-between rounded-xl border px-3 py-2 text-sm {{ $selectedVariantId === $variant->id ? 'border-amber-500 bg-amber-50' : 'border-zinc-200' }}"
                            >
                                <span>{{ $variant->name }}</span>
                                <span class="font-bold">₹{{ number_format((float) $variant->price, 0) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @if ($customizeProduct->addons->where('is_available', true)->isNotEmpty())
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Add-ons</p>
                    <div class="mt-2 grid gap-2">
                        @foreach ($customizeProduct->addons->where('is_available', true) as $addon)
                            <button
                                wire:key="a-{{ $addon->id }}"
                                type="button"
                                wire:click="toggleAddon({{ $addon->id }})"
                                class="flex items-center justify-between rounded-xl border px-3 py-2 text-sm {{ in_array($addon->id, $selectedAddonIds, true) ? 'border-amber-500 bg-amber-50' : 'border-zinc-200' }}"
                            >
                                <span>{{ $addon->name }}</span>
                                @if ((float) $addon->price > 0)
                                    <span class="font-bold">+₹{{ number_format((float) $addon->price, 0) }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="mt-4">
                    <label class="text-sm font-medium text-zinc-700">Note (optional)</label>
                    <input wire:model="customizeNotes" type="text" class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                </div>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" wire:click="cancelCustomize" class="rounded-xl border border-zinc-300 py-3 text-sm font-semibold">Cancel</button>
                    <button type="button" wire:click="confirmCustomize" class="rounded-xl py-3 text-sm font-bold text-zinc-950" style="background: var(--brand)">Add to cart</button>
                </div>
            </div>
        </div>
    @endif

    @if ($step !== 'confirmed')
        <footer class="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur">
            <div class="mx-auto flex max-w-lg gap-2">
                @if($step === 'menu')
                    <button type="button" wire:click="goToCart" class="flex-1 rounded-xl py-3 text-sm font-bold text-zinc-950" style="background: var(--brand)">
                        Cart ({{ count($cart['items']) }}) · ₹{{ number_format($cart['total'], 0) }}
                    </button>
                @elseif($step === 'cart')
                    <button type="button" wire:click="$set('step','menu')" class="rounded-xl border border-zinc-300 px-4 py-3 text-sm font-semibold">Menu</button>
                    <button type="button" wire:click="beginCheckout" class="flex-1 rounded-xl py-3 text-sm font-bold text-zinc-950" style="background: var(--brand)">Checkout</button>
                @else
                    <button type="button" wire:click="$set('step','cart')" class="flex-1 rounded-xl border border-zinc-300 py-3 text-sm font-semibold">Back to cart</button>
                @endif
            </div>
        </footer>
    @endif
</div>