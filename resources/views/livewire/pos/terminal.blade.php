@php
    use App\Support\PosProductImagery;
@endphp
<div class="pos-terminal-rich pb-20 max-md:pb-28 lg:pb-0" x-data="{ cartOpen: @entangle('mobileCartOpen').live }">
    <header class="pos-hero mb-4">
        <p class="relative text-xs font-semibold uppercase tracking-widest text-cafe-cream/80">{{ __('pos.shift_today') }}</p>
        <h1 class="relative text-xl font-bold sm:text-2xl">{{ $branch->name }}</h1>
        <p class="relative text-sm text-cafe-cream/90">
            @if($activeShift)
                {{ __('operations.shift_status_open') }}
                · {{ number_format((float) $activeShift->opening_cash_float, 2) }} SAR
            @else
                {{ __('operations.shift_status_closed') }}
            @endif
        </p>
        <div class="pos-hero__stats relative">
            <div class="pos-hero__stat">
                <span class="block text-[0.65rem] uppercase opacity-80">{{ __('pos.orders_paid') }}</span>
                <span class="text-lg font-bold tabular-nums">{{ $shift['order_count'] }}</span>
            </div>
            <div class="pos-hero__stat">
                <span class="block text-[0.65rem] uppercase opacity-80">{{ __('pos.gross_inc_vat') }}</span>
                <span class="text-lg font-bold tabular-nums">{{ number_format($shift['gross_inc_vat'], 2) }}</span>
            </div>
            <div class="pos-hero__stat col-span-2 sm:col-span-1">
                <span class="block text-[0.65rem] uppercase opacity-80">{{ __('pos.vat') }}</span>
                <span class="text-lg font-bold tabular-nums">{{ number_format($shift['vat_total'], 2) }}</span>
            </div>
        </div>
    </header>

    {{-- High-Priority Undelivered Orders Quick Access Bar --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border px-4 py-2.5 shadow-sm {{ $undeliveredOrders->isNotEmpty() ? 'border-amber-400/70 bg-amber-50 dark:border-amber-700/60 dark:bg-amber-950/30' : 'border-[var(--app-border)] bg-[var(--app-surface)]' }}">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full px-2 text-xs font-extrabold tabular-nums {{ $undeliveredOrders->isNotEmpty() ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}" data-testid="pos-undelivered-count">
                {{ $undeliveredOrders->count() }}
            </span>
            <span class="text-sm font-bold text-[var(--app-text)]">
                Undelivered Paid Orders
            </span>
        </div>
        <button
            type="button"
            wire:click="$set('showUndeliveredDrawer', true)"
            class="tap-action-muted inline-flex min-h-9 items-center gap-1.5 px-3 text-xs font-bold"
            data-testid="pos-open-undelivered-btn"
        >
            <span>Open Queue</span>
            <span aria-hidden="true">→</span>
        </button>
    </div>

    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[1fr_22rem] lg:gap-5">
        <section class="app-card border-0 bg-transparent p-0 shadow-none lg:order-1">
            @if ($tradesCatalog)
                <div class="app-section-tabs mb-3 w-full flex-wrap" role="tablist" aria-label="{{ __('pos.job_catalog_filter') }}">
                    <button type="button" wire:click="selectCatalogKind('service')" role="tab"
                        @class(['app-segment-tab', 'app-segment-tab--active' => $catalogKind === 'service'])>
                        {{ __('pos.catalog_services') }}
                    </button>
                    <button type="button" wire:click="selectCatalogKind('part')" role="tab"
                        @class(['app-segment-tab', 'app-segment-tab--active' => $catalogKind === 'part'])>
                        {{ __('pos.catalog_parts') }}
                    </button>
                </div>
            @else
            <div class="flex gap-2 overflow-x-auto pb-2 [-webkit-overflow-scrolling:touch]" role="tablist">
                @foreach($categories as $cat)
                    @php
                        $icon = PosProductImagery::iconForCategory($cat->icon_key, $cat->name_en);
                        $chipClass = str_contains(strtolower($cat->name_en), 'cold') ? 'pos-chip--cold' : (str_contains(strtolower($cat->name_en), 'bite') ? 'pos-chip--bites' : 'pos-chip--hot');
                    @endphp
                    <button type="button" wire:click="selectCategory({{ $cat->id }})" role="tab"
                        wire:loading.attr="disabled" wire:target="selectCategory({{ $cat->id }})"
                        class="app-chip inline-flex items-center gap-1.5 {{ $categoryId === $cat->id ? 'app-chip--active '.$chipClass : '' }}">
                        <span class="pos-chip-icon"><x-app.icon :name="$icon" class="h-3.5 w-3.5" /></span>
                        {{ app()->getLocale() === 'ar' && $cat->name_ar ? $cat->name_ar : $cat->name_en }}
                    </button>
                @endforeach
            </div>
            @endif
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-3" wire:loading.class="opacity-60" aria-live="polite">
                @forelse($products as $product)
                    @php
                        $img = PosProductImagery::imageForSku($product->sku, $product->image_url);
                        $stock = $stockStates[$product->id] ?? null;
                        $out = $stock === 'out';
                        $low = $stock === 'low';
                    @endphp
                    @php
                        $cardModPrices = $product->modifiers
                            ->map(fn ($m) => \App\Support\VatPricing::incFromEx(
                                $m->pivot?->price_ex_vat !== null ? (float) $m->pivot->price_ex_vat : (float) $product->price_ex_vat,
                                (float) $product->vat_rate
                            ));
                        $badgePrice = $cardModPrices->isNotEmpty()
                            ? ($cardModPrices->min() < $cardModPrices->max()
                                ? number_format($cardModPrices->min(), 0).'-'.number_format($cardModPrices->max(), 0)
                                : number_format($cardModPrices->min(), 2))
                            : number_format(\App\Support\VatPricing::incFromEx((float) $product->price_ex_vat, (float) $product->vat_rate), 2);
                    @endphp
                    <article class="pos-product-card--rich" wire:key="product-{{ $product->id }}">
                        <div class="pos-product-media relative">
                            @if($img)
                                <img src="{{ $img }}" alt="" loading="lazy" decoding="async">
                            @else
                                <span class="flex h-full items-center justify-center text-3xl font-bold opacity-40">{{ mb_substr($product->displayName(), 0, 1) }}</span>
                            @endif
                            <span class="pos-price-badge">{{ $badgePrice }}</span>
                            @if($low)
                                <span class="absolute start-2 top-2 rounded-full bg-amber-500 px-2 py-0.5 text-[0.6rem] font-bold uppercase text-white">{{ __('inventory.pos_low_stock') }}</span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-3">
                            <strong class="text-sm leading-snug">{{ $product->displayName() }}</strong>
                            @if($product->modifiers->isNotEmpty())
                                <p class="text-[11px] font-medium text-[var(--app-muted)]">
                                    {{ $product->modifiers->pluck('name_en')->implode(' · ') }}
                                </p>
                            @endif
                            <div class="pos-stepper mt-auto">
                                @if($out)
                                    <span class="flex min-h-11 flex-1 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-center text-xs font-semibold text-rose-800">
                                        {{ __('inventory.out_of_stock') }}
                                    </span>
                                @elseif($product->modifiers->isNotEmpty())
                                    <button type="button" data-testid="pos-product-add" class="pos-product-add tap-action-primary flex-1 text-sm" wire:click="openModifierModal({{ $product->id }})" wire:loading.attr="disabled" wire:loading.class="opacity-60" wire:target="openModifierModal({{ $product->id }})">
                                        {{ __('pos.add') }}
                                    </button>
                                @else
                                    <button type="button" data-testid="pos-product-add" class="pos-product-add tap-action-primary flex-1 text-sm" wire:click="addProduct({{ $product->id }})" wire:loading.attr="disabled" wire:loading.class="opacity-60" wire:target="addProduct({{ $product->id }})">
                                        {{ __('pos.add') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <x-app.empty-state class="col-span-full"><p>{{ __('pos.empty_catalog') }}</p></x-app.empty-state>
                @endforelse
            </div>
        </section>

        <aside
            class="pos-cart-glass self-start max-lg:fixed max-lg:inset-x-0 max-lg:bottom-[calc(4.25rem+env(safe-area-inset-bottom))] max-lg:z-50 max-lg:overflow-y-auto max-lg:rounded-t-3xl max-lg:transition-transform max-lg:duration-300 md:max-lg:mx-3 md:max-lg:max-h-[min(70vh,32rem)] max-md:mx-0 max-md:max-h-[calc(100dvh-4.75rem-4.25rem-env(safe-area-inset-bottom)-0.75rem)] max-md:overscroll-contain max-md:rounded-b-none max-md:p-0 lg:order-2 lg:sticky lg:top-20 lg:mx-0 lg:max-h-none lg:overflow-visible lg:rounded-2xl"
            data-pos-cart-sheet
            :class="cartOpen ? 'max-lg:block max-lg:translate-y-0' : 'max-lg:hidden'"
            role="region"
            aria-label="{{ __('pos.cart_sheet') }}"
        >
            @include('livewire.pos.partials.cart-panel', ['order' => $order])
        </aside>
    </div>

    {{-- Tablet (md to lg): unchanged "View cart" bar. --}}
    <div class="fixed inset-x-0 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 hidden px-3 md:block lg:hidden">
        <button type="button" data-testid="pos-tablet-cart-open" class="pos-pay-gradient flex min-h-14 w-full items-center justify-between gap-3 rounded-2xl px-4 shadow-lg" @click="cartOpen = true">
            <span class="font-semibold">{{ __('pos.open_cart') }}</span>
            <span class="tabular-nums text-lg">{{ number_format($order->total_inc_vat, 2) }} SAR</span>
        </button>
    </div>

    {{-- Phones: compact summary bar above the bottom nav. Tap to expand the order sheet; Pay pays with the chosen method. --}}
    @php
        $cartCount = (int) collect($order->line_items)->sum(fn ($l) => max(1, (int) floor((float) ($l['quantity'] ?? 1))));
    @endphp
    @if ($order->line_items !== [])
        <div class="fixed inset-x-0 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 px-3 md:hidden" x-show="!cartOpen" data-pos-cart-bar>
            <div class="pos-pay-gradient flex min-h-16 items-center gap-2 rounded-2xl p-1.5 shadow-lg">
                <button type="button" data-testid="pos-mobile-cart-open" class="flex min-h-12 min-w-0 flex-1 items-center gap-3 rounded-xl px-2 text-start focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" @click="cartOpen = true" aria-label="{{ __('pos.mobile_cart.expand') }}" :aria-expanded="cartOpen.toString()">
                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/></svg>
                        <span class="absolute -end-1 -top-1 min-w-5 rounded-full bg-white px-1 text-center text-[0.7rem] font-bold leading-5 text-[var(--cafe-espresso,#2c1810)] tabular-nums">{{ $cartCount }}</span>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-xs font-medium opacity-90" data-pos-cart-bar-count>{{ trans_choice('pos.mobile_cart.items', $cartCount, ['count' => $cartCount]) }}</span>
                        <span class="block text-lg font-bold leading-tight tabular-nums" dir="ltr" data-pos-cart-bar-total>{{ number_format($order->total_inc_vat, 2) }} SAR</span>
                    </span>
                    <svg class="ms-auto h-5 w-5 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>
                </button>
                <button type="button" class="flex min-h-12 shrink-0 flex-col items-center justify-center rounded-xl bg-white px-4 text-[var(--cafe-espresso,#2c1810)] shadow-sm active:scale-[0.98] disabled:opacity-60" wire:click="pay" wire:loading.attr="disabled" wire:target="pay" data-pos-cart-bar-pay>
                    <span class="text-base font-bold leading-tight">{{ __('pos.mobile_cart.pay') }}</span>
                    <span class="text-[0.7rem] font-medium leading-tight opacity-75">{{ __('pos.'.$paymentMethod) }}</span>
                </button>
            </div>
        </div>
    @endif

    <div x-show="cartOpen" x-cloak class="app-sheet-backdrop lg:hidden" @click="cartOpen = false"></div>

    @assets
        @vite(['resources/css/invoice-print.css', 'resources/js/receipt.js'])
    @endassets

    @if ($receipt)
        @teleport('body')
            <div
                class="pos-receipt-modal fixed inset-0 z-[90] flex items-end justify-center bg-black/55 sm:items-center sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pos-receipt-modal-title"
                data-pos-receipt-modal
                wire:key="pos-receipt-modal-{{ $receipt['order']->id }}"
                x-data
                x-init="$nextTick(() => { window.renderReceiptGraphics?.(); $refs.print?.focus(); })"
                @keydown.escape.window="$wire.closeReceipt()"
            >
                <style>
                    @media print {
                        body > *:not(.pos-receipt-modal) { display: none !important; }
                        html, body { background: #fff !important; height: auto !important; min-height: 0 !important; overflow: visible !important; }
                        .pos-receipt-modal { position: static !important; display: block !important; background: none !important; padding: 0 !important; }
                        .pos-receipt-modal__panel { position: static !important; display: block !important; width: auto !important; max-width: none !important; max-height: none !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; background: none !important; }
                        .pos-receipt-modal__body { overflow: visible !important; max-height: none !important; padding: 0 !important; background: none !important; }
                        .pos-receipt-modal .no-print { display: none !important; }
                        .pos-receipt-modal .invoice-print-sheet--cash { width: 80mm !important; max-width: 80mm !important; min-width: 0 !important; margin: 0 !important; padding: 4mm !important; box-shadow: none !important; outline: 0 !important; zoom: normal !important; transform: none !important; }
                    }
                </style>
                <div class="pos-receipt-modal__panel flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-3xl bg-[var(--app-bg)] text-[var(--app-text)] shadow-2xl sm:max-h-[90dvh] sm:max-w-lg sm:rounded-3xl">
                    <header class="no-print flex items-center gap-3 border-b border-[var(--app-border)] bg-[var(--app-surface)] px-4 py-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700" data-pos-receipt-paid>{{ __('pos.receipt_preview.paid') }}</p>
                            <h2 id="pos-receipt-modal-title" class="line-clamp-2 break-words text-base font-bold leading-snug">
                                {!! str_replace('%NUM%', '<bdi dir="ltr" class="tabular-nums">'.e($receipt['order']->order_number).'</bdi>', e(__('pos.receipt_preview.title', ['number' => '%NUM%']))) !!}
                            </h2>
                        </div>
                        <button type="button" class="tap-action-muted h-12 w-12 shrink-0 rounded-full p-0" wire:click="closeReceipt" aria-label="{{ __('pos.receipt_preview.close') }}" title="{{ __('pos.receipt_preview.close') }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </header>

                    <div class="pos-receipt-modal__body flex-1 overflow-y-auto overscroll-contain px-2 py-3 sm:px-4" dir="ltr" data-pos-receipt-body>
                        @include('admin.invoices.partials.cash-receipt-sheet', ['t' => $receipt['t'], 'cash' => $receipt['cash'], 'autoPrint' => false])
                    </div>

                    <footer class="no-print grid grid-cols-2 gap-2 border-t border-[var(--app-border)] bg-[var(--app-surface)] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                        <button type="button" class="tap-action-muted min-h-14 w-full text-base" wire:click="closeReceipt" wire:loading.attr="disabled" wire:target="closeReceipt" data-pos-receipt-new-order>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            <span>{{ __('pos.receipt_preview.new_order') }}</span>
                        </button>
                        <button type="button" x-ref="print" class="tap-action-primary min-h-14 w-full text-base" onclick="window.print()" data-pos-receipt-print>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><rect x="2" y="9" width="20" height="9" rx="2"/><path d="M6 14h12v8H6z"/></svg>
                            <span>{{ __('pos.receipt_preview.print') }}</span>
                        </button>
                    </footer>
                </div>
            </div>
        @endteleport
    @endif

    {{-- Modifier & Quantity Selection Modal --}}
    @if($modifierModalProduct)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/45" wire:click="closeModifierModal"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog" data-testid="pos-modifier-modal">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <h2 class="text-base font-bold text-[var(--app-text)]">{{ $modifierModalProduct->displayName() }}</h2>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-sm font-bold" wire:click="closeModifierModal" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <div class="mt-4 space-y-4">
                <div class="space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--app-muted)]">{{ __('catalog.modifiers') }}</p>
                    <div class="grid gap-2">
                        @foreach($modifierModalProduct->modifiers as $mod)
                            @php
                                $modUnitEx = $mod->pivot?->price_ex_vat !== null
                                    ? (float) $mod->pivot->price_ex_vat
                                    : (float) $modifierModalProduct->price_ex_vat + (float) $mod->price_ex_vat;
                                $modUnitInc = \App\Support\VatPricing::incFromEx($modUnitEx, (float) $modifierModalProduct->vat_rate);
                                $isPicked = (int) $modifierModalSelectedId === (int) $mod->id;
                            @endphp
                            <button
                                type="button"
                                wire:click="$set('modifierModalSelectedId', {{ $mod->id }})"
                                @class([
                                    'flex items-center justify-between rounded-xl border px-3.5 py-3 text-sm font-semibold transition cursor-pointer',
                                    'border-emerald-600 bg-emerald-50 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100' => $isPicked,
                                    'border-[var(--app-border)] bg-[var(--app-surface)] text-[var(--app-text)]' => ! $isPicked,
                                ])
                                data-testid="pos-mod-option-{{ $mod->id }}"
                            >
                                <span>{{ $mod->displayName() }}</span>
                                <span class="tabular-nums font-bold">{{ number_format($modUnitInc, 2) }} SAR</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border px-3.5 py-2.5" style="border-color: var(--app-border)">
                    <span class="text-xs font-bold uppercase tracking-wider text-[var(--app-muted)]">Quantity</span>
                    <div class="flex items-center gap-3" dir="ltr">
                        <button type="button" class="tap-action-muted h-9 w-9 rounded-lg p-0 text-base font-bold" wire:click="$set('modifierModalQty', {{ max(1, $modifierModalQty - 1) }})">−</button>
                        <span class="min-w-8 text-center text-base font-extrabold tabular-nums" data-testid="pos-mod-qty">{{ $modifierModalQty }}</span>
                        <button type="button" class="tap-action-muted h-9 w-9 rounded-lg p-0 text-base font-bold" wire:click="$set('modifierModalQty', {{ min(99, $modifierModalQty + 1) }})">+</button>
                    </div>
                </div>

                <x-ui.livewire-action
                    type="button"
                    wire:click="confirmAddWithModifier"
                    target="confirmAddWithModifier"
                    loading="saving"
                    variant="primary"
                    class="tap-action-primary min-h-12 w-full text-sm font-bold"
                    data-testid="pos-mod-confirm-add"
                >
                    {{ __('pos.add') }} ({{ $modifierModalQty }})
                </x-ui.livewire-action>
            </div>
        </div>
    @endif

    {{-- High-Priority Undelivered Paid Orders Queue Modal --}}
    @if($showUndeliveredDrawer)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/45" wire:click="$set('showUndeliveredDrawer', false)"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto p-4 sm:inset-auto sm:start-1/2 sm:top-1/2 sm:w-full sm:max-w-lg sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl" role="dialog" data-testid="pos-undelivered-modal">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--app-border)">
                <div>
                    <h2 class="text-base font-bold text-[var(--app-text)]">Undelivered Paid Orders ({{ $undeliveredOrders->count() }})</h2>
                    <p class="text-xs text-[var(--app-muted)]">Mark orders delivered once handed to the customer.</p>
                </div>
                <button type="button" class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-sm font-bold" wire:click="$set('showUndeliveredDrawer', false)" aria-label="{{ __('catalog.cancel') }}">✕</button>
            </div>
            <div class="mt-4 space-y-3">
                @forelse($undeliveredOrders as $uOrder)
                    <div class="rounded-xl border bg-[var(--app-surface)] p-3.5 shadow-xs space-y-2.5" style="border-color: var(--app-border)" wire:key="undelivered-{{ $uOrder->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-extrabold tabular-nums text-[var(--app-text)]">#{{ $uOrder->order_number }}</p>
                                <p class="text-[11px] text-[var(--app-muted)]">
                                    Paid {{ $uOrder->paid_at?->diffForHumans() ?? '' }} · {{ number_format((float) $uOrder->total_inc_vat, 2) }} SAR
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="markOrderDelivered({{ $uOrder->id }})"
                                wire:loading.attr="disabled"
                                wire:target="markOrderDelivered({{ $uOrder->id }})"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 cursor-pointer"
                                data-testid="mark-delivered-btn-{{ $uOrder->id }}"
                            >
                                <span>✓ Mark Delivered</span>
                            </button>
                        </div>
                        <ul class="space-y-1 border-t pt-2 text-xs text-[var(--app-text)]" style="border-color: var(--app-border)">
                            @foreach((array) $uOrder->line_items as $line)
                                <li class="flex items-center justify-between gap-2">
                                    <span>{{ $line['name'] ?? '' }}</span>
                                    <span class="font-bold tabular-nums">× {{ rtrim(rtrim(number_format((float) ($line['quantity'] ?? 1), 2, '.', ''), '0'), '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed p-6 text-center text-sm text-[var(--app-muted)]" style="border-color: var(--app-border)">
                        All paid orders have been delivered!
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
