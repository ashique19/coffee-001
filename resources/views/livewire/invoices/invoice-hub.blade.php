<div class="invoice-hub pb-24 lg:pb-8">
    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="app-page-title">
                {{ $typeFilter === 'credit_note' ? (__('admin_nav.items.sales_returns') ?: __('invoices.type.credit_note')) : __('invoices.title') }}
            </h1>
            <p class="app-page-lead">
                {{ $typeFilter === 'credit_note' ? __('invoices.sales_returns_subtitle') : __('invoices.subtitle') }}
            </p>
        </div>
        @can('invoices.issue')
            <a href="{{ route('admin.invoices.issue.default') }}" class="tap-action-primary min-h-11 text-sm font-semibold" data-testid="issue-invoice">
                {{ __('invoices.issue_submit') }}
            </a>
        @endcan
    </header>

    <section class="app-card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-form.input :label="__('invoices.search')" name="search" wire:model.live.debounce.300ms="search" :hint="__('invoices.search_hint')" autocomplete="off" wrapperClass="sm:col-span-2" />
        <x-form.select :label="__('invoices.type_filter')" name="typeFilter" wire:model.live="typeFilter">
            <option value="all">{{ __('invoices.filter_all') }}</option>
            <option value="simplified">{{ __('invoices.type.simplified') }}</option>
            <option value="credit_note">{{ __('invoices.type.credit_note') }}</option>
            <option value="debit_note">{{ __('invoices.type.debit_note') }}</option>
            <option value="standard">{{ __('invoices.type.standard') }}</option>
        </x-form.select>
    </section>

    <div class="space-y-2">
        @forelse ($invoices as $invoice)
            @php
                $status = $this->submissionStatus($invoice);
                $order = $this->orderFor($invoice);
            @endphp
            <article class="app-list-card" wire:key="inv-{{ $invoice->id }}" data-testid="invoice-row-{{ $invoice->id }}">
                <div>
                    <p class="font-semibold" data-testid="invoice-display-number">{{ $invoice->displayNumber() }}</p>
                    <p class="text-xs text-[var(--app-muted)]">
                        {{ __('invoices.type.'.$invoice->document_type->value) }}
                        · {{ $invoice->issued_at?->format('Y-m-d H:i') ?? '—' }}
                        @if ($invoice->referencedInvoice)
                            · {{ __('invoices.ref') }} {{ $invoice->referencedInvoice->officialOrDocumentNumber() }}
                        @endif
                        @if ($order)
                            · {{ __('invoices.order') }} {{ $order->order_number }}
                        @endif
                    </p>
                    <p class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span
                            @class([
                                'pos-status-pill',
                                'pos-status-pill--paid' => in_array($status['key'], ['accepted', 'submitted', 'signed'], true),
                                'pos-status-pill--refunded' => in_array($status['key'], ['none', 'not_reported', 'sandbox', 'simulation', 'integration_off'], true),
                                'pos-status-pill--open' => $status['key'] === 'retry',
                                'pos-status-pill--cancelled' => $status['key'] === 'rejected',
                            ])
                            data-testid="invoice-submission-status"
                            data-status="{{ $status['key'] }}"
                        >{{ $status['title'] }}</span>

                        @if ($invoice->isCancelled())
                            <span class="pos-status-pill pos-status-pill--cancelled" data-testid="invoice-payment-status-cancelled">{{ __('invoices.cancelled') }}</span>
                        @elseif ($invoice->isPaid())
                            <span class="pos-status-pill pos-status-pill--paid" data-testid="invoice-payment-status-paid">{{ __('invoices.paid') }}</span>
                        @elseif ($invoice->isUnpaid())
                            <span class="pos-status-pill pos-status-pill--open border border-amber-400 bg-amber-50 text-amber-800 font-semibold" data-testid="invoice-payment-status-unpaid">{{ __('invoices.unpaid') }}</span>
                        @endif

                        @if ($invoice->document_type->value === 'credit_note')
                            <span class="pos-status-pill pos-status-pill--cancelled">{{ __('invoices.credit_badge') }}</span>
                        @endif
                    </p>
                    @if (filled($status['detail']))
                        <p class="mt-1 text-xs text-[var(--app-muted)]" data-testid="invoice-submission-detail">{{ $status['detail'] }}</p>
                    @endif
                    @if ($status['show_simplified_correction_guidance'])
                        <p class="mt-2 text-xs" data-testid="invoice-simplified-correction-guidance">{{ __('invoices.correction.simplified_guidance') }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($order)
                        <a class="tap-action-muted min-h-11 px-4 text-sm" href="{{ route('admin.pos.history', [$order->branch_id]) }}">{{ __('invoices.view_order') }}</a>
                    @endif

                    @can('invoices.issue')
                        @if ($invoice->isUnpaid())
                            <button
                                type="button"
                                class="tap-action-primary min-h-11 px-4 text-sm font-semibold"
                                wire:click="openPayModal({{ $invoice->id }})"
                                data-testid="invoice-pay-btn-{{ $invoice->id }}"
                            >{{ __('invoices.pay') }}</button>
                        @endif
                    @endcan

                    @can('invoices.issue')
                        @if ($status['can_resubmit'])
                            <button
                                type="button"
                                class="tap-action-primary min-h-11 px-4 text-sm"
                                wire:click="resubmit({{ $invoice->id }})"
                                wire:loading.attr="disabled"
                                data-testid="invoice-resubmit"
                            >{{ __('invoices.resubmit') }}</button>
                        @endif
                        @if ($status['can_correct'] && $status['show_simplified_correction_guidance'])
                            <button
                                type="button"
                                class="tap-action-primary min-h-11 px-4 text-sm"
                                wire:click="issueCorrectiveCreditNote({{ $invoice->id }})"
                                wire:loading.attr="disabled"
                                data-testid="invoice-correct-credit"
                            >{{ __('invoices.correction.issue_credit') }}</button>
                            <button
                                type="button"
                                class="tap-action-muted min-h-11 px-4 text-sm"
                                wire:click="issueCorrectedInvoice({{ $invoice->id }})"
                                wire:loading.attr="disabled"
                                data-testid="invoice-correct-new"
                            >{{ __('invoices.correction.issue_new') }}</button>
                        @elseif ($status['can_correct'])
                            <button
                                type="button"
                                class="tap-action-primary min-h-11 px-4 text-sm"
                                wire:click="issueCorrectedInvoice({{ $invoice->id }})"
                                wire:loading.attr="disabled"
                                data-testid="invoice-correct-new"
                            >{{ __('invoices.correction.issue_new') }}</button>
                        @endif
                    @endcan

                    {{-- "..." Dropdown Menu on All Invoices --}}
                    <div class="relative inline-block text-start" x-data="{ menuOpen: false }" @click.outside="menuOpen = false" @keydown.escape.window="menuOpen = false">
                        <button
                            type="button"
                            class="tap-action-muted min-h-11 px-3 text-sm inline-flex items-center justify-center font-bold"
                            @click="menuOpen = !menuOpen"
                            :aria-expanded="menuOpen"
                            aria-haspopup="true"
                            data-testid="invoice-more-menu-{{ $invoice->id }}"
                            title="{{ __('invoices.action_more') }}"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                            <span class="sr-only">{{ __('invoices.action_more') }}</span>
                        </button>
                        <div
                            x-show="menuOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute end-0 z-50 mt-1 w-56 origin-top-right rounded-xl border border-[var(--app-border)] bg-[var(--app-surface)] p-1.5 shadow-xl text-sm"
                            role="menu"
                        >
                            {{-- View --}}
                            <a
                                href="{{ route('admin.invoices.print', [$invoice]) }}"
                                target="_blank"
                                rel="noopener"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                role="menuitem"
                                data-testid="menu-view-{{ $invoice->id }}"
                                @click="menuOpen = false"
                            >
                                <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <span>{{ __('invoices.view') }}</span>
                            </a>

                            {{-- Print --}}
                            <a
                                href="{{ route('admin.invoices.print', [$invoice]) }}"
                                target="_blank"
                                rel="noopener"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                role="menuitem"
                                data-testid="menu-print-{{ $invoice->id }}"
                                @click="menuOpen = false"
                            >
                                <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                <span>{{ __('invoices.action_print') }}</span>
                            </a>

                            {{-- PDF --}}
                            @php
                                $safePdfNum = preg_replace('/[^A-Za-z0-9._-]+/', '-', $invoice->document_number ?: $invoice->displayNumber()) ?: 'invoice';
                            @endphp
                            <a
                                href="{{ route('admin.invoices.pdf', ['invoice' => $invoice, 'locale' => app()->getLocale()]) }}"
                                target="_blank"
                                rel="noopener"
                                download="invoice-{{ $safePdfNum }}.pdf"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                role="menuitem"
                                data-testid="menu-pdf-{{ $invoice->id }}"
                                @click="menuOpen = false"
                            >
                                <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <span>{{ __('invoices.action_download_pdf') }}</span>
                            </a>

                            @can('invoices.issue')
                                @if ($invoice->isUnpaid())
                                    <div class="my-1 border-t border-[var(--app-border)]"></div>
                                    <div class="px-3 py-1 text-xs font-semibold text-[var(--app-muted)] uppercase tracking-wider">
                                        {{ __('invoices.pay') }}
                                    </div>
                                    @foreach (['cash', 'card', 'mada', 'other'] as $m)
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                            role="menuitem"
                                            wire:click="openPayModal({{ $invoice->id }}, '{{ $m }}')"
                                            @click="menuOpen = false"
                                            data-testid="menu-pay-{{ $m }}-{{ $invoice->id }}"
                                        >
                                            <span class="flex items-center gap-2">
                                                <svg class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                                <span>{{ __('invoices.payment_methods.'.$m) }}</span>
                                            </span>
                                            <span class="text-xs text-[var(--app-muted)]">+ note</span>
                                        </button>
                                    @endforeach
                                @endif

                                @if (! $invoice->isCancelled())
                                    <div class="my-1 border-t border-[var(--app-border)]"></div>
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-red-600 hover:bg-red-50"
                                        role="menuitem"
                                        wire:click="openCancelModal({{ $invoice->id }})"
                                        @click="menuOpen = false"
                                        data-testid="menu-cancel-{{ $invoice->id }}"
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                        <span>{{ __('invoices.cancelled') }}</span>
                                    </button>
                                @endif

                                @if ($invoice->document_type->value !== 'credit_note' && (! $invoice->isCancelled() || ($invoice->isReportedToZatca() && ! $invoice->hasCreditNote())))
                                    <div class="my-1 border-t border-[var(--app-border)]"></div>
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-[var(--app-surface-hover,#f1f5f9)]"
                                        role="menuitem"
                                        wire:click="issueCreditNote({{ $invoice->id }})"
                                        wire:confirm="{{ __('invoices.confirm_issue_credit_note', ['number' => $invoice->displayNumber()]) }}"
                                        @click="menuOpen = false"
                                        data-testid="invoice-issue-credit-{{ $invoice->id }}"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h18M3 14h18"/><path d="M12 3v18"/></svg>
                                        <span>{{ __('invoices.action_issue_credit_note') }}</span>
                                    </button>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <p class="app-card p-6 text-center text-sm text-[var(--app-muted)]">{{ __('invoices.empty') }}</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>

    {{-- Pay Modal --}}
    @if ($payingInvoiceId !== null)
        @php
            $payingInvoice = \App\Models\Invoice::find($payingInvoiceId);
        @endphp
        @if ($payingInvoice)
            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4" data-testid="pay-modal">
                <div class="app-card w-full max-w-md p-6 shadow-2xl space-y-4" @click.outside="$wire.closePayModal()">
                    <div class="flex items-center justify-between border-b pb-3 border-[var(--app-border)]">
                        <h3 class="text-lg font-bold">{{ __('invoices.pay_invoice') }}</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 text-lg font-bold" wire:click="closePayModal()">✕</button>
                    </div>
                    <div>
                        <p class="text-sm font-semibold">{{ $payingInvoice->displayNumber() }}</p>
                        <p class="text-xs text-[var(--app-muted)]">{{ __('invoices.type.'.$payingInvoice->document_type->value) }}</p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-sm font-medium">{{ __('invoices.pay_method') }}</label>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach (['cash', 'card', 'mada', 'other'] as $m)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model="payMethod" value="{{ $m }}" class="peer sr-only" data-testid="pay-method-radio-{{ $m }}">
                                    <span class="flex min-h-11 items-center justify-center rounded-xl border border-[var(--app-border)] bg-[var(--app-surface)] text-center text-sm font-semibold peer-checked:border-[var(--cafe-espresso,#2c1810)] peer-checked:bg-[var(--cafe-espresso,#2c1810)] peer-checked:text-[var(--cafe-cream,#faf6f0)]">
                                        {{ __('invoices.payment_methods.'.$m) }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="pay-note-input" class="block text-sm font-medium">{{ __('invoices.pay_note') }}</label>
                        <input id="pay-note-input" type="text" wire:model="payNote" placeholder="{{ __('invoices.pay_note') }}" class="field-touch mt-1 w-full" autocomplete="off" data-testid="pay-note-input" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="tap-action-muted min-h-11 px-4 text-sm" wire:click="closePayModal()" data-testid="cancel-pay-btn">
                            {{ __('invoices.cancel') }}
                        </button>
                        <button type="button" class="tap-action-primary min-h-11 px-5 text-sm font-semibold" wire:click="confirmPay" data-testid="confirm-pay-btn">
                            {{ __('invoices.pay') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Cancel Modal --}}
    @if ($cancellingInvoiceId !== null)
        @php
            $cancellingInvoice = \App\Models\Invoice::find($cancellingInvoiceId);
        @endphp
        @if ($cancellingInvoice)
            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4" data-testid="cancel-modal">
                <div class="app-card w-full max-w-md p-6 shadow-2xl space-y-4" @click.outside="$wire.closeCancelModal()">
                    <div class="flex items-center justify-between border-b pb-3 border-[var(--app-border)]">
                        <h3 class="text-lg font-bold text-red-600">{{ __('invoices.cancel_invoice') }}</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 text-lg font-bold" wire:click="closeCancelModal()">✕</button>
                    </div>
                    <div>
                        <p class="text-sm font-semibold">{{ $cancellingInvoice->displayNumber() }}</p>
                        <p class="text-xs text-[var(--app-muted)]">{{ __('invoices.cancel_confirm', ['number' => $cancellingInvoice->displayNumber()]) }}</p>
                    </div>

                    @if ($cancellingInvoice->isReportedToZatca())
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800" data-testid="cancel-zatca-notice">
                            {{ __('invoices.cancel_zatca_notice') }}
                        </div>
                    @endif

                    <div>
                        <label for="cancel-note-input" class="block text-sm font-medium">{{ __('invoices.cancel_note') }}</label>
                        <textarea id="cancel-note-input" wire:model="cancelNote" rows="3" placeholder="{{ __('invoices.cancel_note') }}" class="field-touch mt-1 w-full" autocomplete="off" data-testid="cancel-note-input"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="tap-action-muted min-h-11 px-4 text-sm" wire:click="closeCancelModal()" data-testid="dismiss-cancel-btn">
                            {{ __('invoices.cancel') }}
                        </button>
                        <button type="button" class="tap-action-primary min-h-11 px-5 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white" wire:click="confirmCancel" data-testid="confirm-cancel-btn">
                            {{ __('invoices.cancelled') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
