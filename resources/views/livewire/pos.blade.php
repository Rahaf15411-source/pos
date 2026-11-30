<div class="flex h-screen">

    {{-- ============ Products ============ --}}
    <section class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center gap-4 border-b bg-white px-6 py-4">
            <div class="flex items-center gap-2">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">P</div>
                <h1 class="text-xl font-bold">Point of Sale</h1>
            </div>

            <div class="relative max-w-xl flex-1">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       wire:keydown.enter="scan"
                       autofocus
                       placeholder="Search by name, SKU or scan barcode..."
                       class="w-full rounded-xl border-0 bg-slate-100 py-3 pl-11 pr-4 text-sm ring-1 ring-slate-200 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <svg class="absolute left-4 top-3.5 h-5 w-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/></svg>
            </div>

            <div class="ml-auto flex items-center gap-4 text-sm">
                <span class="text-slate-500">{{ auth()->user()->name }}</span>
                <a href="/admin" class="rounded-lg px-3 py-2 font-medium text-indigo-600 hover:bg-indigo-50">Admin</a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6">
            @if ($this->products->isEmpty())
                <div class="flex h-full flex-col items-center justify-center text-slate-400">
                    <svg class="mb-3 h-14 w-14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                    No products found
                </div>
            @else
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @foreach ($this->products as $product)
                        @php $out = $product->stock_quantity <= 0; @endphp
                        <button type="button"
                                wire:key="product-{{ $product->id }}"
                                wire:click="addToCart({{ $product->id }})"
                                @disabled($out)
                                class="group flex flex-col overflow-hidden rounded-2xl bg-white text-left shadow-sm ring-1 ring-slate-200 transition
                                       {{ $out ? 'cursor-not-allowed opacity-50' : 'hover:-translate-y-0.5 hover:shadow-md hover:ring-indigo-400 active:scale-95' }}">
                            <div class="flex h-32 items-center justify-center bg-gradient-to-br from-indigo-50 to-slate-100">
                                @if ($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                                @else
                                    <span class="text-4xl font-bold text-indigo-300">{{ strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-4">
                                <h3 class="line-clamp-2 text-sm font-semibold">{{ $product->name }}</h3>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $product->sku }}</p>
                                <div class="mt-auto flex items-end justify-between pt-3">
                                    <span class="text-lg font-bold text-indigo-600">{{ number_format($product->price, 2) }}</span>
                                    @if ($out)
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-600">Out of stock</span>
                                    @elseif ($product->isLowStock())
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">{{ $product->stock_quantity }} left</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">{{ $product->stock_quantity }} in stock</span>
                                    @endif
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Cart ============ --}}
    <aside class="flex w-full max-w-md flex-col border-l bg-white shadow-xl">
        <div class="flex items-center justify-between border-b px-6 py-4">
            <h2 class="text-lg font-bold">Current Order
                <span class="ml-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs text-indigo-700">{{ $this->items->sum('qty') }}</span>
            </h2>
            @if ($this->items->isNotEmpty())
                <button wire:click="clearCart" class="text-sm font-medium text-red-500 hover:text-red-600">Clear</button>
            @endif
        </div>

        @if ($lastOrder)
            <div class="mx-6 mt-4 flex items-center gap-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                Order <strong>{{ $lastOrder }}</strong> created successfully.
            </div>
        @endif

        @error('cart')
            <div class="mx-6 mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-600 ring-1 ring-red-200">{{ $message }}</div>
        @enderror

        {{-- Items --}}
        <div class="flex-1 space-y-3 overflow-y-auto p-6">
            @forelse ($this->items as $id => $item)
                <div wire:key="cart-{{ $id }}" class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $item['product']->name }}</p>
                        <p class="text-xs text-slate-400">{{ number_format($item['product']->price, 2) }} each</p>
                    </div>

                    <div class="flex items-center rounded-lg bg-white ring-1 ring-slate-200">
                        <button wire:click="decrement({{ $id }})" class="h-8 w-8 rounded-l-lg text-lg hover:bg-slate-100">−</button>
                        <span class="w-8 text-center text-sm font-semibold">{{ $item['qty'] }}</span>
                        <button wire:click="increment({{ $id }})" class="h-8 w-8 rounded-r-lg text-lg hover:bg-slate-100">+</button>
                    </div>

                    <div class="w-20 text-right text-sm font-bold">{{ number_format($item['total'], 2) }}</div>

                    <button wire:click="remove({{ $id }})" class="text-slate-300 hover:text-red-500" title="Remove">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @empty
                <div class="flex h-full flex-col items-center justify-center text-slate-300">
                    <svg class="mb-3 h-16 w-16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.4a1 1 0 0 1 .96.73L5.1 6m0 0 1.4 6.3a1 1 0 0 0 .98.78h9.2a1 1 0 0 0 .97-.76L19.5 6H5.1ZM9 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm8.25 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                    <p>Cart is empty</p>
                    <p class="text-xs">Click a product to add it</p>
                </div>
            @endforelse
        </div>

        {{-- Checkout --}}
        <div class="space-y-4 border-t bg-slate-50 p-6">
            <input type="text" wire:model="customerName" placeholder="Customer name (optional)"
                   class="w-full rounded-lg border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">

            {{-- Discount --}}
            <div class="flex gap-2">
                <input type="number" min="0" step="0.01" wire:model.live.debounce.400ms="discountValue" placeholder="Discount"
                       class="min-w-0 flex-1 rounded-lg border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <select wire:model.live="discountType"
                        class="rounded-lg border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <option value="fixed">SAR</option>
                    <option value="percent">%</option>
                </select>
            </div>
            @error('discountValue') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

            {{-- Payment method --}}
            <div class="grid grid-cols-3 gap-2">
                @foreach (['cash' => 'Cash', 'card' => 'Card', 'transfer' => 'Transfer'] as $value => $label)
                    <button type="button" wire:click="$set('paymentMethod', '{{ $value }}')"
                            class="rounded-lg py-2.5 text-sm font-medium transition
                                   {{ $paymentMethod === $value ? 'bg-indigo-600 text-white shadow' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- Totals --}}
            <dl class="space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-500">
                    <dt>Subtotal</dt><dd>{{ number_format($this->subtotal, 2) }}</dd>
                </div>
                <div class="flex justify-between text-slate-500">
                    <dt>Discount</dt><dd class="text-red-500">− {{ number_format($this->discountAmount, 2) }}</dd>
                </div>
                <div class="flex justify-between border-t pt-2 text-lg font-bold">
                    <dt>Total</dt><dd class="text-indigo-600">SAR {{ number_format($this->total, 2) }}</dd>
                </div>
            </dl>

            <button wire:click="checkout"
                    wire:loading.attr="disabled"
                    wire:target="checkout"
                    @disabled($this->items->isEmpty())
                    class="w-full rounded-xl bg-indigo-600 py-3.5 text-base font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                <span wire:loading.remove wire:target="checkout">Checkout</span>
                <span wire:loading wire:target="checkout">Processing...</span>
            </button>
        </div>
    </aside>
</div>
