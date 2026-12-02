<div class="max-w-full overflow-x-clip pb-24 lg:pb-8 space-y-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="app-page-title">VAT Returns (ZATCA Form-1)</h1>
            <p class="app-page-lead">Synced with Z-Heart VAT Return API v1 — track filing progress, enter Box 7/10/11 purchases, and export PDF/CSV packs.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($selectedPeriodKey !== '')
                <a
                    href="{{ route('admin.vat-returns.pack-pdf', ['periodKey' => $selectedPeriodKey]) }}"
                    class="tap-action-muted inline-flex items-center gap-2 text-xs font-semibold"
                    data-testid="vat-download-pdf-btn"
                >
                    <x-app.icon name="document" class="h-4 w-4 shrink-0" />
                    <span>Download Pack PDF</span>
                </a>
                <a
                    href="{{ route('admin.vat-returns.sales-register-csv', ['periodKey' => $selectedPeriodKey]) }}"
                    class="tap-action-muted inline-flex items-center gap-2 text-xs font-semibold"
                    data-testid="vat-download-csv-btn"
                >
                    <x-app.icon name="clipboard" class="h-4 w-4 shrink-0" />
                    <span>Sales Register CSV</span>
                </a>
            @endif
            <button
                type="button"
                wire:click="loadPeriods"
                class="tap-action-muted inline-flex items-center gap-2 text-xs font-semibold"
            >
                <span>Refresh</span>
            </button>
        </div>
    </header>

    @if($errorMessage || session('error'))
        <div class="rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
            {{ $errorMessage ?? session('error') }}
        </div>
    @endif

    {{-- Period Selector --}}
    @if(count($periods) > 0)
        <div class="app-section-tabs flex-wrap">
            @foreach($periods as $period)
                @php
                    $key = (string) ($period['period_key'] ?? $period['key'] ?? $period['id'] ?? '');
                    $label = (string) ($period['label'] ?? $key);
                @endphp
                <button
                    type="button"
                    wire:click="selectPeriod('{{ $key }}')"
                    @class(['app-chip', 'app-chip--active' => $selectedPeriodKey === $key])
                    data-testid="vat-period-{{ $key }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- 5-Step Z-Heart Progress Tracker --}}
    <section class="app-card p-4 sm:p-5">
        <h2 class="text-sm font-bold uppercase tracking-wider text-[var(--app-muted)] mb-4">Z-Heart Filing Progress</h2>
        <ol class="grid gap-3 sm:grid-cols-5">
            @foreach($this->progressSteps as $step)
                @php
                    $isDone = in_array($step['status'], ['completed', 'done'], true);
                    $isCurrent = in_array($step['status'], ['current', 'in_progress', 'active'], true);
                @endphp
                <li @class([
                    'rounded-xl border p-3 transition',
                    'border-emerald-500/50 bg-emerald-50/70 dark:bg-emerald-950/30' => $isDone,
                    'border-amber-500/60 bg-amber-50/70 dark:bg-amber-950/30' => $isCurrent && ! $isDone,
                    'border-[var(--app-border)] bg-[var(--app-surface)]' => ! $isDone && ! $isCurrent,
                ])>
                    <div class="flex items-center gap-2">
                        <span @class([
                            'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                            'bg-emerald-600 text-white' => $isDone,
                            'bg-amber-500 text-white' => $isCurrent && ! $isDone,
                            'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' => ! $isDone && ! $isCurrent,
                        ])>
                            {{ $isDone ? '✓' : $step['step'] }}
                        </span>
                        <span class="text-xs font-bold text-[var(--app-text)] leading-tight">{{ $step['title'] }}</span>
                    </div>
                    @if($step['description'] !== '')
                        <p class="mt-1.5 text-[11px] text-[var(--app-muted)]">{{ $step['description'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Manual Box 7 / 10 / 11 Purchase Input Form --}}
        <section class="app-card p-4 sm:p-5 lg:col-span-5">
            <h2 class="text-base font-bold text-[var(--app-text)]">Purchase Inputs (Box 7, 10, 11)</h2>
            <p class="mt-1 text-xs text-[var(--app-muted)]">Enter manual purchase totals for {{ $selectedPeriodKey ?: 'the selected period' }} and sync to Z-Heart.</p>

            <form wire:submit="saveInputs" class="mt-4 space-y-4">
                <div class="rounded-xl border p-3 space-y-2.5" style="border-color: var(--app-border)">
                    <p class="text-xs font-bold text-[var(--app-text)]">Box 7 — Standard-Rated Domestic Purchases (15%)</p>
                    <div class="grid gap-2.5 sm:grid-cols-3">
                        <x-form.input type="number" step="0.01" min="0" label="Amount (SAR)" name="box7Amount" wire:model="box7Amount" required />
                        <x-form.input type="number" step="0.01" label="Adjustment" name="box7Adjustment" wire:model="box7Adjustment" />
                        <x-form.input type="number" step="0.01" min="0" label="VAT (SAR)" name="box7Vat" wire:model="box7Vat" required />
                    </div>
                </div>

                <div class="rounded-xl border p-3 space-y-2.5" style="border-color: var(--app-border)">
                    <p class="text-xs font-bold text-[var(--app-text)]">Box 10 — Zero-Rated Purchases</p>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <x-form.input type="number" step="0.01" min="0" label="Amount (SAR)" name="box10Amount" wire:model="box10Amount" required />
                        <x-form.input type="number" step="0.01" label="Adjustment" name="box10Adjustment" wire:model="box10Adjustment" />
                    </div>
                </div>

                <div class="rounded-xl border p-3 space-y-2.5" style="border-color: var(--app-border)">
                    <p class="text-xs font-bold text-[var(--app-text)]">Box 11 — Exempt Purchases</p>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <x-form.input type="number" step="0.01" min="0" label="Amount (SAR)" name="box11Amount" wire:model="box11Amount" required />
                        <x-form.input type="number" step="0.01" label="Adjustment" name="box11Adjustment" wire:model="box11Adjustment" />
                    </div>
                </div>

                <x-form.textarea label="Notes (optional)" name="inputNotes" wire:model="inputNotes" />

                <x-ui.livewire-action
                    type="submit"
                    target="saveInputs"
                    loading="saving"
                    variant="primary"
                    class="tap-action-primary w-full"
                    :disabled="$selectedPeriodKey === ''"
                >
                    Sync Inputs to Z-Heart
                </x-ui.livewire-action>
            </form>
        </section>

        {{-- 16-Box Form-1 Summary --}}
        <section class="app-card overflow-hidden p-0 lg:col-span-7">
            <div class="border-b px-4 py-3.5 sm:px-5" style="border-color: var(--app-border)">
                <h2 class="text-base font-bold text-[var(--app-text)]">16-Box ZATCA Form-1 Summary</h2>
                @if($selectedPeriodKey !== '')
                    <p class="text-xs text-[var(--app-muted)]">Period: {{ $selectedPeriodKey }}</p>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead class="border-b bg-slate-50/80 text-[11px] uppercase tracking-wider text-[var(--app-muted)] dark:bg-white/[0.03]" style="border-color: var(--app-border)">
                        <tr>
                            <th class="px-3 py-2.5 text-start">Box</th>
                            <th class="px-3 py-2.5 text-start">Description</th>
                            <th class="px-3 py-2.5 text-end">Amount</th>
                            <th class="px-3 py-2.5 text-end">Adj.</th>
                            <th class="px-3 py-2.5 text-end">VAT (SAR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--app-border)">
                        @foreach($this->form1Boxes as $row)
                            @php
                                $isTotal = in_array($row['box'], [6, 12, 13, 16], true);
                            @endphp
                            <tr @class([
                                'bg-amber-50/50 font-bold dark:bg-amber-950/20' => $row['box'] === 16,
                                'bg-slate-50/60 font-semibold dark:bg-white/[0.02]' => $isTotal && $row['box'] !== 16,
                            ])>
                                <td class="px-3 py-2 tabular-nums font-bold text-[var(--app-muted)]">{{ $row['box'] }}</td>
                                <td class="px-3 py-2 text-[var(--app-text)]">{{ $row['label'] }}</td>
                                <td class="px-3 py-2 text-end tabular-nums">{{ number_format($row['amount'], 2) }}</td>
                                <td class="px-3 py-2 text-end tabular-nums">{{ number_format($row['adjustment'], 2) }}</td>
                                <td class="px-3 py-2 text-end tabular-nums font-semibold">{{ number_format($row['vat'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
