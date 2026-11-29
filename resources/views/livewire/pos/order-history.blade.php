<div>
    <header class="mb-4">
        <h1 class="app-page-title">{{ __('pos.history') }}</h1>
        <p class="app-page-lead">{{ $branch->name }}</p>
    </header>
    <div class="app-filter-bar">
        <input type="search" wire:model.live.debounce.300ms="search" class="field-touch flex-1" placeholder="{{ __('pos.search_orders') }}" />
        <select wire:model.live="statusFilter" class="field-touch sm:max-w-[10rem]">
            <option value="all">{{ __('pos.filter_all') }}</option>
            <option value="paid">{{ __('pos.filter_paid') }}</option>
            <option value="refunded">{{ __('pos.filter_refunded') }}</option>
            <option value="cancelled">{{ __('pos.filter_cancelled') }}</option>
        </select>
    </div>
    <div class="grid gap-3 md:hidden">
        @forelse($orders as $order)
            @php
                $gross = round(((float) $order->subtotal_ex_vat + (float) $order->discount_ex_vat) * 1.15, 2);
                $discount = round((float) $order->discount_ex_vat * 1.15, 2);
            @endphp
            <article class="app-card p-4 text-sm" wire:key="order-card-{{ $order->id }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-base">#{{ $order->order_number }}</p>
                        <p class="text-xs text-[var(--app-muted)] mt-0.5">{{ $order->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</p>
                    </div>
                    <span class="pos-status-pill pos-status-pill--{{ $order->status->value }}">{{ $order->status->value }}</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-[var(--app-border)] pt-2.5">
                    <div>
                        <span class="text-xs text-[var(--app-muted)] block">{{ __('pos.total_inc_vat') }}</span>
                        <span class="tabular-nums font-bold text-base">{{ number_format($order->total_inc_vat, 2) }} <span class="text-xs font-normal">SAR</span></span>
                    </div>
                    @if ($discount > 0)
                        <div>
                            <span class="text-xs text-[var(--app-muted)] block">{{ __('pos.discount') }}</span>
                            <span class="tabular-nums font-semibold text-rose-600 text-base">-{{ number_format($discount, 2) }} <span class="text-xs font-normal">SAR</span></span>
                        </div>
                    @else
                        <div>
                            <span class="text-xs text-[var(--app-muted)] block">{{ __('pos.subtotal') }}</span>
                            <span class="tabular-nums font-medium text-base">{{ number_format($gross, 2) }} <span class="text-xs font-normal">SAR</span></span>
                        </div>
                    @endif
                </div>
                <div class="mt-3 pt-2 border-t border-[var(--app-border)] flex items-center justify-between">
                    <span class="text-xs text-[var(--app-muted)]">{{ __('pos.payment_method') }}: <span class="font-medium text-[var(--app-ink)] capitalize">{{ $order->payment_method ?? '—' }}</span></span>
                    
                    {{-- Dropdown toggler for mobile --}}
                    <div class="relative inline-block text-start" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button
                            type="button"
                            class="tap-action-muted h-9 w-9 p-0 inline-flex items-center justify-center rounded-lg border border-[var(--app-border)] hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                            @click="open = !open"
                            :aria-expanded="open"
                            aria-haspopup="true"
                            data-testid="order-actions-mobile-{{ $order->id }}"
                            title="{{ __('pos.more_actions') }}"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                            <span class="sr-only">{{ __('pos.more_actions') }}</span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute end-0 bottom-full z-50 mb-1 w-48 origin-bottom-right rounded-xl border border-[var(--app-border)] bg-[var(--app-surface)] p-1.5 shadow-xl text-sm"
                            role="menu"
                        >
                            @if ($order->invoice_id)
                                <a
                                    href="{{ route('admin.pos.receipt', [$order]) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                    role="menuitem"
                                    @click="open = false"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <span>{{ __('pos.view_receipt') }}</span>
                                </a>
                                <a
                                    href="{{ route('admin.pos.receipt', [$order, 'autoprint' => 1]) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                    role="menuitem"
                                    @click="open = false"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                    <span>{{ __('pos.print_receipt') }}</span>
                                </a>
                                <a
                                    href="{{ route('admin.invoices.pdf', ['invoice' => $order->invoice_id, 'locale' => app()->getLocale()]) }}"
                                    target="_blank"
                                    rel="noopener"
                                    download="invoice-{{ $order->order_number }}.pdf"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                    role="menuitem"
                                    @click="open = false"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    <span>{{ __('pos.download_pdf') }}</span>
                                </a>
                            @endif
                            @if ($order->status->value === 'paid')
                                @if ($order->invoice_id)
                                    <div class="my-1 border-t border-[var(--app-border)]"></div>
                                @endif
                                <button
                                    type="button"
                                    wire:click="openRefundModal({{ $order->id }})"
                                    wire:target="openRefundModal({{ $order->id }})"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-rose-50 text-rose-600 dark:hover:bg-rose-950/30"
                                    role="menuitem"
                                    @click="open = false"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h10a5 5 0 0 1 5 5v2"/><polyline points="7 6 3 10 7 14"/></svg>
                                    <span>{{ __('pos.refund') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <x-app.empty-state>{{ __('pos.empty_orders') }}</x-app.empty-state>
        @endforelse
    </div>
    <div class="app-table-wrap hidden md:block overflow-visible">
        <table class="app-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('pos.order_number') }}</th>
                    <th scope="col">{{ __('pos.date_time') }}</th>
                    <th scope="col">{{ __('pos.status') }}</th>
                    <th scope="col">{{ __('pos.gross') }}</th>
                    <th scope="col">{{ __('pos.discount') }}</th>
                    <th scope="col">{{ __('pos.total_inc_vat') }}</th>
                    <th scope="col">{{ __('pos.payment_method') }}</th>
                    <th scope="col" class="text-end"><span class="sr-only">{{ __('pos.row_actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    @php
                        $gross = round(((float) $order->subtotal_ex_vat + (float) $order->discount_ex_vat) * 1.15, 2);
                        $discount = round((float) $order->discount_ex_vat * 1.15, 2);
                    @endphp
                    <tr wire:key="order-row-{{ $order->id }}">
                        <td class="font-mono text-xs font-semibold">#{{ $order->order_number }}</td>
                        <td class="text-xs text-[var(--app-muted)] whitespace-nowrap">{{ $order->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</td>
                        <td><span class="pos-status-pill pos-status-pill--{{ $order->status->value }}">{{ $order->status->value }}</span></td>
                        <td class="tabular-nums">{{ number_format($gross, 2) }}</td>
                        <td class="tabular-nums">
                            @if($discount > 0)
                                <span class="text-rose-600 font-semibold">-{{ number_format($discount, 2) }}</span>
                            @else
                                <span class="text-[var(--app-muted)]">—</span>
                            @endif
                        </td>
                        <td class="tabular-nums font-bold">{{ number_format($order->total_inc_vat, 2) }} <span class="text-xs font-normal text-[var(--app-muted)]">SAR</span></td>
                        <td class="capitalize">{{ $order->payment_method ?? '—' }}</td>
                        <td class="app-table__actions text-end whitespace-nowrap">
                            <div class="relative inline-block text-start" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                                <button
                                    type="button"
                                    class="tap-action-muted h-9 w-9 p-0 inline-flex items-center justify-center rounded-lg border border-[var(--app-border)] hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                    @click="open = !open"
                                    :aria-expanded="open"
                                    aria-haspopup="true"
                                    data-testid="order-actions-{{ $order->id }}"
                                    title="{{ __('pos.more_actions') }}"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                                    <span class="sr-only">{{ __('pos.more_actions') }}</span>
                                </button>
                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="transform opacity-0 scale-95"
                                    x-transition:enter-end="transform opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="transform opacity-100 scale-100"
                                    x-transition:leave-end="transform opacity-0 scale-95"
                                    class="absolute end-0 z-50 mt-1 w-48 origin-top-right rounded-xl border border-[var(--app-border)] bg-[var(--app-surface)] p-1.5 shadow-xl text-sm"
                                    role="menu"
                                >
                                    @if($order->invoice_id)
                                        <a
                                            href="{{ route('admin.pos.receipt', [$order]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                            role="menuitem"
                                            data-testid="menu-receipt-{{ $order->id }}"
                                            @click="open = false"
                                        >
                                            <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>{{ __('pos.view_receipt') }}</span>
                                        </a>
                                        <a
                                            href="{{ route('admin.pos.receipt', [$order, 'autoprint' => 1]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                            role="menuitem"
                                            data-testid="menu-print-{{ $order->id }}"
                                            @click="open = false"
                                        >
                                            <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                            <span>{{ __('pos.print_receipt') }}</span>
                                        </a>
                                        <a
                                            href="{{ route('admin.invoices.pdf', ['invoice' => $order->invoice_id, 'locale' => app()->getLocale()]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            download="invoice-{{ $order->order_number }}.pdf"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)] text-[var(--app-ink)]"
                                            role="menuitem"
                                            data-testid="menu-pdf-{{ $order->id }}"
                                            @click="open = false"
                                        >
                                            <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                            <span>{{ __('pos.download_pdf') }}</span>
                                        </a>
                                    @endif
                                    @if($order->status->value === 'paid')
                                        @if($order->invoice_id)
                                            <div class="my-1 border-t border-[var(--app-border)]"></div>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="openRefundModal({{ $order->id }})"
                                            wire:target="openRefundModal({{ $order->id }})"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-rose-50 text-rose-600 dark:hover:bg-rose-950/30"
                                            role="menuitem"
                                            data-testid="menu-refund-{{ $order->id }}"
                                            @click="open = false"
                                        >
                                            <svg class="h-4 w-4 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h10a5 5 0 0 1 5 5v2"/><polyline points="7 6 3 10 7 14"/></svg>
                                            <span>{{ __('pos.refund') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>

    @if ($showRefundModal)
        <div class="app-sheet-backdrop fixed inset-0 z-40 bg-black/40" wire:click="cancelRefundModal"></div>
        <div class="app-sheet fixed inset-x-0 bottom-0 z-50 max-h-[85dvh] overflow-y-auto rounded-t-2xl p-4 shadow-xl lg:left-auto lg:right-4 lg:bottom-4 lg:max-w-md lg:rounded-2xl" role="dialog" aria-modal="true" aria-labelledby="refund-modal-title">
            <h2 id="refund-modal-title" class="text-lg font-semibold">{{ __('pos.refund_confirm_title') }}</h2>
            <p class="mt-1 text-sm text-[var(--app-muted)]">{{ __('pos.refund_confirm_lead', ['number' => $refundOrderNumber, 'amount' => $refundAmount]) }}</p>
            <form class="mt-4 space-y-3" wire:submit="confirmRefund">
                <x-form.textarea :label="__('pos.refund_reason')" name="refundReason" wire:model="refundReason" rows="3" required />
                <div class="flex flex-wrap gap-2">
                    <x-ui.livewire-action type="submit" target="confirmRefund" loading="refund" class="min-h-11 flex-1">{{ __('pos.refund_confirm') }}</x-ui.livewire-action>
                    <button type="button" class="tap-action-muted min-h-11 flex-1" wire:click="cancelRefundModal">{{ __('catalog.cancel') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
