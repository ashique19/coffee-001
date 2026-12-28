@php
    $summary = $report['summary'];
    $trend = $summary['trend_gross_pct'];
    $trendUp = $trend >= 0;
@endphp
<div class="owner-analytics pb-24 lg:pb-8">
    @vite(['resources/css/analytics-dashboard.css', 'resources/js/analytics-dashboard.js'])

    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="app-page-title">{{ __('reports.title') }}</h1>
            <p class="app-page-lead">{{ __('reports.subtitle') }}</p>
        </div>
        <a
            href="{{ route('admin.reports.export', [
                'tenant' => $tenant,
                'from' => $dateFrom,
                'to' => $dateTo,
                'granularity' => $granularity,
                'branch' => $branchId,
            ]) }}"
            class="tap-action-muted inline-flex min-h-11 items-center justify-center gap-2 px-4 text-sm"
        >
            <x-app.icon name="external" class="h-4 w-4" />
            {{ __('reports.export_csv') }}
        </a>
    </header>

    <section class="app-card flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end">
        <div class="app-section-tabs flex-wrap">
            @foreach ([
                'today' => __('Today'),
                'yesterday' => __('Yesterday'),
                '7d' => __('reports.preset_7d'),
                '30d' => __('reports.preset_30d'),
                'month' => __('reports.preset_month'),
                'last_month' => __('Last month'),
                'custom' => __('Custom'),
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="applyPreset('{{ $key }}')"
                    @class([
                        'app-segment-tab',
                        'app-segment-tab--active' => $preset === $key,
                    ])
                >{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex flex-1 flex-wrap gap-2">
            <label class="form-field min-w-[9rem] flex-1">
                <span class="form-field__label">{{ __('reports.from') }}</span>
                <input type="date" wire:model.live="dateFrom" class="form-field__control">
            </label>
            <label class="form-field min-w-[9rem] flex-1">
                <span class="form-field__label">{{ __('reports.to') }}</span>
                <input type="date" wire:model.live="dateTo" class="form-field__control">
            </label>
            <label class="form-field min-w-[9rem] flex-1">
                <span class="form-field__label">{{ __('reports.granularity') }}</span>
                <select wire:model.live="granularity" class="form-field__control">
                    <option value="day">{{ __('reports.grain_day') }}</option>
                    <option value="week">{{ __('reports.grain_week') }}</option>
                    <option value="month">{{ __('reports.grain_month') }}</option>
                </select>
            </label>
            <label class="form-field min-w-[9rem] flex-1">
                <span class="form-field__label">{{ __('reports.branch_filter') }}</span>
                <select wire:model.live="branchId" class="form-field__control">
                    <option value="">{{ __('reports.all_branches') }}</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </section>

    <div class="app-kpi-grid mt-4">
        <x-app.stat-card :label="__('reports.orders')" :value="(string) $summary['order_count']" icon="clipboard" />
        <x-app.stat-card :label="__('reports.gross')" :value="number_format($summary['gross_inc_vat'], 2).' SAR'" icon="chart" />
        <x-app.stat-card :label="__('reports.vat_collected')" :value="number_format($summary['vat_total'], 2).' SAR'" icon="shield" />
        <x-app.stat-card :label="__('reports.aov')" :value="number_format($summary['avg_order_value'], 2).' SAR'" icon="clock" />
    </div>

    <section class="app-card mt-4 p-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('Orders by Day — Item Breakdown') }}</h2>
                <p class="text-xs text-[var(--app-muted)]">{{ __('Item quantity, revenue, ingredient cost, and profit per day.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.reports.item-breakdown.excel', [
                        'from' => $dateFrom,
                        'to' => $dateTo,
                        'branch' => $branchId,
                    ]) }}"
                    class="tap-action-muted inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold"
                    style="border-color: var(--app-border)"
                >
                    <span>{{ __('Download Excel') }}</span>
                </a>
                <a
                    href="{{ route('admin.reports.item-breakdown.pdf', [
                        'from' => $dateFrom,
                        'to' => $dateTo,
                        'branch' => $branchId,
                    ]) }}"
                    class="tap-action-muted inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold"
                    style="border-color: var(--app-border)"
                >
                    <span>{{ __('Download PDF') }}</span>
                </a>
            </div>
        </div>
        @if (count($dailyBreakdown['days']) > 0)
            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs tabular-nums">
                <span class="text-[var(--app-muted)]">{{ __('Total Qty') }}: <strong class="text-[var(--app-text)]">{{ $dailyBreakdown['grand']['qty'] }}</strong></span>
                <span class="text-[var(--app-muted)]">{{ __('Revenue') }}: <strong class="text-[var(--app-text)]">{{ number_format($dailyBreakdown['grand']['revenue'], 2) }} SAR</strong></span>
                <span class="text-[var(--app-muted)]">{{ __('Cost') }}: <strong class="text-[var(--app-text)]">{{ number_format($dailyBreakdown['grand']['cost'], 2) }} SAR</strong></span>
                <span class="text-[var(--app-muted)]">{{ __('Profit') }}:
                    <strong class="{{ $dailyBreakdown['grand']['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        {{ number_format($dailyBreakdown['grand']['profit'], 2) }} SAR
                    </strong>
                </span>
            </div>
        @endif

        @if (count($dailyBreakdown['days']) === 0)
            <p class="mt-4 py-6 text-center text-sm text-[var(--app-muted)]">{{ __('No paid orders in the selected date range.') }}</p>
        @else
            <div class="mt-4 space-y-4">
                @foreach ($dailyBreakdown['days'] as $day)
                    <div class="overflow-hidden rounded-xl border" style="border-color: var(--app-border)">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 px-3 py-2 text-xs font-semibold dark:bg-slate-900/50">
                            <span class="text-[var(--app-text)]">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M Y') }}</span>
                            <div class="flex flex-wrap items-center gap-3 tabular-nums text-[var(--app-muted)]">
                                <span>{{ __('Qty') }}: <strong class="text-[var(--app-text)]">{{ $day['totals']['qty'] }}</strong></span>
                                <span>{{ __('Revenue') }}: <strong class="text-[var(--app-text)]">{{ number_format($day['totals']['revenue'], 2) }}</strong></span>
                                <span>{{ __('Cost') }}: <strong class="text-[var(--app-text)]">{{ number_format($day['totals']['cost'], 2) }}</strong></span>
                                <span>{{ __('Profit') }}:
                                    <strong class="{{ $day['totals']['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ number_format($day['totals']['profit'], 2) }} SAR
                                    </strong>
                                </span>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-start text-sm">
                                <thead>
                                    <tr class="border-y text-xs font-semibold text-[var(--app-muted)]" style="border-color: var(--app-border)">
                                        <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                                        <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                                        <th class="px-3 py-2 text-end">{{ __('Revenue') }}</th>
                                        <th class="px-3 py-2 text-end">{{ __('Cost') }}</th>
                                        <th class="px-3 py-2 text-end">{{ __('Profit') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--app-border)">
                                    @foreach ($day['items'] as $row)
                                        <tr>
                                            <td class="px-3 py-2 font-medium text-[var(--app-text)]">{{ $row['name'] }}</td>
                                            <td class="px-3 py-2 text-end tabular-nums text-[var(--app-text)]">{{ $row['qty'] }}</td>
                                            <td class="px-3 py-2 text-end tabular-nums text-[var(--app-text)]">{{ number_format($row['revenue'], 2) }}</td>
                                            <td class="px-3 py-2 text-end tabular-nums text-[var(--app-muted)]">{{ number_format($row['cost'], 2) }}</td>
                                            <td class="px-3 py-2 text-end tabular-nums font-semibold {{ $row['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                {{ number_format($row['profit'], 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <div class="overflow-hidden rounded-xl border-2 border-amber-500/40 bg-amber-50/30 dark:bg-amber-950/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-500/10 px-3 py-2 text-xs font-bold">
                        <span class="text-[var(--app-text)]">
                            {{ __('Period Cumulative Report') }}
                            <span class="font-normal text-[var(--app-muted)]">({{ $dateFrom }} → {{ $dateTo }})</span>
                        </span>
                        <span class="tabular-nums text-[var(--app-muted)]">
                            {{ count($dailyBreakdown['days']) }} {{ \Illuminate\Support\Str::plural(__('day'), count($dailyBreakdown['days'])) }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-sm">
                            <thead>
                                <tr class="border-y text-xs font-semibold text-[var(--app-muted)]" style="border-color: var(--app-border)">
                                    <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                                    <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                                    <th class="px-3 py-2 text-end">{{ __('Revenue') }}</th>
                                    <th class="px-3 py-2 text-end">{{ __('Cost') }}</th>
                                    <th class="px-3 py-2 text-end">{{ __('Profit') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--app-border)">
                                @foreach ($dailyBreakdown['cumulative'] as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-[var(--app-text)]">{{ $row['name'] }}</td>
                                        <td class="px-3 py-2 text-end tabular-nums text-[var(--app-text)]">{{ $row['qty'] }}</td>
                                        <td class="px-3 py-2 text-end tabular-nums text-[var(--app-text)]">{{ number_format($row['revenue'], 2) }}</td>
                                        <td class="px-3 py-2 text-end tabular-nums text-[var(--app-muted)]">{{ number_format($row['cost'], 2) }}</td>
                                        <td class="px-3 py-2 text-end tabular-nums font-semibold {{ $row['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ number_format($row['profit'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 bg-slate-50/80 font-bold dark:bg-slate-900/60" style="border-color: var(--app-border)">
                                    <td class="px-3 py-2.5 text-start text-[var(--app-text)]">{{ __('Period Total') }}</td>
                                    <td class="px-3 py-2.5 text-end tabular-nums text-[var(--app-text)]">{{ $dailyBreakdown['grand']['qty'] }}</td>
                                    <td class="px-3 py-2.5 text-end tabular-nums text-[var(--app-text)]">{{ number_format($dailyBreakdown['grand']['revenue'], 2) }} SAR</td>
                                    <td class="px-3 py-2.5 text-end tabular-nums text-[var(--app-muted)]">{{ number_format($dailyBreakdown['grand']['cost'], 2) }} SAR</td>
                                    <td class="px-3 py-2.5 text-end tabular-nums {{ $dailyBreakdown['grand']['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ number_format($dailyBreakdown['grand']['profit'], 2) }} SAR
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </section>

    @php
        $analyticsPayload = [
            'report' => $report,
            'theme' => $chartTheme,
            'rtl' => $isRtl,
            'labels' => [
                'sales' => __('reports.chart_sales'),
                'sar' => __('reports.sar'),
                'categories' => __('reports.chart_categories'),
                'payments' => __('reports.chart_payments'),
                'branches' => __('reports.chart_branches'),
                'cashiers' => __('reports.chart_cashiers'),
                'topProducts' => __('reports.top_products'),
                'dow' => [
                    __('reports.dow_mon'),
                    __('reports.dow_tue'),
                    __('reports.dow_wed'),
                    __('reports.dow_thu'),
                    __('reports.dow_fri'),
                    __('reports.dow_sat'),
                    __('reports.dow_sun'),
                ],
            ],
            'paymentLabels' => [
                'cash' => __('pos.cash'),
                'card' => __('pos.card'),
                'mada' => __('pos.mada'),
                'other' => __('pos.other'),
            ],
        ];
    @endphp
    <script type="application/json" id="analytics-payload">{!! json_encode($analyticsPayload, JSON_UNESCAPED_UNICODE) !!}</script>

    <div class="mt-4 grid gap-4 lg:grid-cols-2" wire:ignore id="analytics-charts-root">
        <section class="app-card p-3 lg:col-span-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.sales_over_time') }}</h2>
            <div id="chart-sales-series" class="analytics-chart mt-2"></div>
        </section>
        <section class="app-card p-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.sales_by_hour') }}</h2>
            <div id="chart-heatmap" class="analytics-chart analytics-chart--tall mt-2"></div>
        </section>
        <section class="app-card p-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.category_mix') }}</h2>
            <div id="chart-category-donut" class="analytics-chart mt-2"></div>
        </section>
        <section class="app-card p-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.payment_split') }}</h2>
            <div id="chart-payment-donut" class="analytics-chart mt-2"></div>
        </section>
        <section class="app-card p-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.top_products') }}</h2>
            <div id="chart-top-products" class="analytics-chart mt-2"></div>
        </section>
        @if (count($report['branch_comparison']) > 0)
            <section class="app-card p-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.branch_comparison') }}</h2>
                <div id="chart-branches" class="analytics-chart mt-2"></div>
            </section>
        @endif
        <section class="app-card p-3 lg:col-span-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('reports.cashier_performance') }}</h2>
            <div id="chart-cashiers" class="analytics-chart mt-2"></div>
        </section>
    </div>
</div>
