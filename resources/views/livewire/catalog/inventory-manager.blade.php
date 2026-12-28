<div class="catalog-admin pb-24 lg:pb-8 space-y-6">
    <!-- Header -->
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="app-page-title">{{ __('inventory.title') }}</h1>
            <p class="app-page-lead">{{ __('inventory.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <!-- View Mode Switcher -->
            <div class="inline-flex rounded-xl p-1 border shadow-xs" style="border-color: var(--app-border); background: var(--app-surface-2, rgba(255,255,255,0.7))">
                <button type="button"
                        class="px-2.5 py-1 text-xs font-semibold rounded-lg transition flex items-center gap-1.5 {{ $viewMode === 'grid' ? 'bg-amber-600 text-white shadow-xs' : 'text-[var(--app-muted)] hover:text-[var(--app-text)]' }}"
                        wire:click="setViewMode('grid')"
                        title="{{ __('inventory.view_grid') }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>{{ __('inventory.view_grid') }}</span>
                </button>
                <button type="button"
                        class="px-2.5 py-1 text-xs font-semibold rounded-lg transition flex items-center gap-1.5 {{ $viewMode === 'table' ? 'bg-amber-600 text-white shadow-xs' : 'text-[var(--app-muted)] hover:text-[var(--app-text)]' }}"
                        wire:click="setViewMode('table')"
                        title="{{ __('inventory.view_table') }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span>{{ __('inventory.view_table') }}</span>
                </button>
            </div>

            @if($canManage)
                <button
                    type="button"
                    wire:click="startCreate"
                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border px-3 py-2 text-xs font-bold shadow-xs transition hover:bg-[var(--app-surface-hover,#f8fafc)] cursor-pointer"
                    style="border-color: var(--app-border); background: var(--app-surface); color: var(--app-text);"
                    data-testid="inventory-add-btn"
                >
                    <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    <span>{{ __('inventory.add') }}</span>
                </button>
            @endif
        </div>
    </header>

    <!-- KPI Dashboard Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total -->
        <button type="button"
                wire:click="setFilter('all')"
                class="app-card text-start p-3 sm:p-4 rounded-2xl transition hover:shadow-md cursor-pointer border {{ $filter === 'all' ? 'ring-2 ring-amber-500/70 border-amber-400' : '' }}"
                style="border-color: var(--app-border)">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[var(--app-muted)]">{{ __('inventory.kpi_total') }}</span>
                <span class="p-1.5 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tabular-nums text-[var(--app-text)]">{{ $totalCount }}</p>
            <p class="mt-0.5 text-[11px] text-[var(--app-muted)]">{{ __('inventory.filter_all') }}</p>
        </button>

        <!-- Healthy -->
        <button type="button"
                wire:click="setFilter('healthy')"
                class="app-card text-start p-3 sm:p-4 rounded-2xl transition hover:shadow-md cursor-pointer border {{ $filter === 'healthy' ? 'ring-2 ring-emerald-500/70 border-emerald-400' : '' }}"
                style="border-color: var(--app-border)">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[var(--app-muted)]">{{ __('inventory.kpi_healthy') }}</span>
                <span class="p-1.5 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $healthyStockCount }}</p>
            <p class="mt-0.5 text-[11px] text-[var(--app-muted)]">{{ __('inventory.health_healthy') }}</p>
        </button>

        <!-- Low Stock -->
        <button type="button"
                wire:click="setFilter('low')"
                class="app-card text-start p-3 sm:p-4 rounded-2xl transition hover:shadow-md cursor-pointer border {{ $filter === 'low' ? 'ring-2 ring-amber-500/70 border-amber-400' : '' }} {{ $lowStockCount > 0 ? 'bg-amber-50/40 dark:bg-amber-950/20' : '' }}"
                style="border-color: var(--app-border)">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-amber-800 dark:text-amber-300">{{ __('inventory.kpi_low') }}</span>
                <span class="p-1.5 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $lowStockCount }}</p>
            <p class="mt-0.5 text-[11px] text-[var(--app-muted)]">{{ __('inventory.health_low') }}</p>
        </button>

        <!-- Out of Stock -->
        <button type="button"
                wire:click="setFilter('out')"
                class="app-card text-start p-3 sm:p-4 rounded-2xl transition hover:shadow-md cursor-pointer border {{ $filter === 'out' ? 'ring-2 ring-rose-500/70 border-rose-400' : '' }} {{ $outOfStockCount > 0 ? 'bg-rose-50/40 dark:bg-rose-950/20' : '' }}"
                style="border-color: var(--app-border)">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-rose-800 dark:text-rose-300">{{ __('inventory.kpi_out') }}</span>
                <span class="p-1.5 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">{{ $outOfStockCount }}</p>
            <p class="mt-0.5 text-[11px] text-[var(--app-muted)]">{{ __('inventory.health_out') }}</p>
        </button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
        <!-- Search -->
        <div class="relative flex-1 max-w-md">
            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input type="text"
                   wire:model.live.debounce.250ms="search"
                   placeholder="{{ __('inventory.search_placeholder') }}"
                   class="w-full rounded-xl border py-2 ps-9 pe-8 text-sm focus:outline-hidden focus:ring-2 focus:ring-amber-500/50"
                   style="border-color: var(--app-border); background: var(--app-surface, #fff)">
            @if($search !== '')
                <button type="button"
                        wire:click="clearSearch"
                        class="absolute inset-y-0 end-0 flex items-center pe-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold"
                        title="{{ __('inventory.clear_search') }}">✕</button>
            @endif
        </div>

        <!-- Filter Pills -->
        <div class="flex flex-wrap items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
            <button type="button"
                    wire:click="setFilter('all')"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold transition border {{ $filter === 'all' ? 'bg-amber-700 text-white border-amber-700 shadow-xs' : 'bg-transparent text-[var(--app-muted)] hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                    style="border-color: var(--app-border)">
                {{ __('inventory.filter_all') }} ({{ $totalCount }})
            </button>
            <button type="button"
                    wire:click="setFilter('healthy')"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold transition border {{ $filter === 'healthy' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-transparent text-[var(--app-muted)] hover:bg-emerald-50 dark:hover:bg-emerald-950/30' }}"
                    style="border-color: var(--app-border)">
                {{ __('inventory.filter_healthy') }} ({{ $healthyStockCount }})
            </button>
            <button type="button"
                    wire:click="setFilter('low')"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold transition border {{ $filter === 'low' ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-transparent text-[var(--app-muted)] hover:bg-amber-50 dark:hover:bg-amber-950/30' }}"
                    style="border-color: var(--app-border)">
                {{ __('inventory.filter_low') }} ({{ $lowStockCount }})
            </button>
            <button type="button"
                    wire:click="setFilter('out')"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold transition border {{ $filter === 'out' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-transparent text-[var(--app-muted)] hover:bg-rose-50 dark:hover:bg-rose-950/30' }}"
                    style="border-color: var(--app-border)">
                {{ __('inventory.filter_out') }} ({{ $outOfStockCount }})
            </button>
            @if($inactiveCount > 0)
                <button type="button"
                        wire:click="setFilter('inactive')"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold transition border {{ $filter === 'inactive' ? 'bg-slate-700 text-white border-slate-700 shadow-xs' : 'bg-transparent text-[var(--app-muted)] hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        style="border-color: var(--app-border)">
                    {{ __('inventory.filter_inactive') }} ({{ $inactiveCount }})
                </button>
            @endif
        </div>
    </div>

    <!-- Inventory Items Area -->
    @if($viewMode === 'grid')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($ingredients as $ing)
                @php
                    $qty = (float) $ing->quantity_on_hand;
                    $threshold = (float) ($ing->low_stock_threshold ?? $ing->reorder_level ?? 0);
                    $isOut = $qty <= 0;
                    $isLow = ! $isOut && $ing->isLowStock();
                    $isHealthy = ! $isOut && ! $isLow && $ing->is_active;
                    $pct = $threshold > 0 ? min(100, max(0, round(($qty / ($threshold * 2)) * 100))) : ($qty > 0 ? 100 : 0);
                    $gaugeColor = $isOut ? 'bg-rose-500' : ($isLow ? 'bg-amber-500' : 'bg-emerald-500');
                @endphp
                <div class="app-card rounded-2xl p-4 flex flex-col justify-between border shadow-xs transition hover:shadow-md"
                     style="border-color: var(--app-border); background: var(--app-surface, #fff)"
                     wire:key="ing-card-{{ $ing->id }}">
                    <div>
                        <!-- Card Header -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold text-base text-[var(--app-text)] truncate">{{ $ing->displayName() }}</h3>
                                @if($ing->name_ar && app()->getLocale() !== 'ar')
                                    <p class="text-xs text-[var(--app-muted)] truncate" dir="rtl">{{ $ing->name_ar }}</p>
                                @elseif($ing->name_en && app()->getLocale() === 'ar')
                                    <p class="text-xs text-[var(--app-muted)] truncate">{{ $ing->name_en }}</p>
                                @endif
                            </div>
                            <div class="flex-shrink-0 flex items-center gap-1">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-[var(--app-muted)]">
                                    {{ $ing->unit }}
                                </span>
                            </div>
                        </div>

                        <!-- Status Badge -->
                        <div class="mt-2 flex items-center gap-2">
                            @if(! $ing->is_active)
                                <span class="pos-status-pill text-[11px]">{{ __('inventory.inactive') }}</span>
                            @elseif($isOut)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    {{ __('inventory.health_out') }}
                                </span>
                            @elseif($isLow)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    {{ __('inventory.health_low') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('inventory.health_healthy') }}
                                </span>
                            @endif
                        </div>

                        <!-- Stock Level Numbers & Gauge -->
                        <div class="mt-4 space-y-2">
                            <div class="flex items-baseline justify-between">
                                <span class="text-xs text-[var(--app-muted)] font-medium">{{ __('inventory.quantity_on_hand') }}</span>
                                <div class="text-end">
                                    <span class="text-xl font-bold tabular-nums {{ $isOut ? 'text-rose-600 dark:text-rose-400' : ($isLow ? 'text-amber-600 dark:text-amber-400' : 'text-[var(--app-text)]') }}">
                                        {{ number_format($qty, 2) }}
                                    </span>
                                    <span class="text-xs text-[var(--app-muted)] font-normal ms-0.5">{{ $ing->unit }}</span>
                                </div>
                            </div>

                            <!-- Progress Track -->
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full {{ $gaugeColor }} transition-all duration-300 rounded-full"
                                     style="width: {{ $pct }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-[var(--app-muted)] tabular-nums">
                                <span>{{ __('inventory.low_stock_threshold') }}: {{ number_format($threshold, 2) }} {{ $ing->unit }}</span>
                                <span>{{ $pct }}%</span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[var(--app-muted)] tabular-nums">
                                <span>{{ __('Cost per unit') }}</span>
                                <span class="font-semibold text-[var(--app-text)]">{{ number_format((float) ($ing->cost_per_unit ?? 0), 2) }} SAR / {{ $ing->unit }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action Bar -->
                    @if($canManage)
                        <div class="mt-4 pt-3 border-t flex items-center justify-between gap-2" style="border-color: var(--app-border)">
                            <button type="button"
                                    class="tap-action-muted inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border shadow-xs transition hover:bg-[var(--app-accent)]/10"
                                    style="border-color: var(--app-border)"
                                    wire:click="startAdjust({{ $ing->id }})"
                                    data-testid="adjust-ingredient-{{ $ing->id }}">
                                <svg class="h-3.5 w-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                                <span>{{ __('inventory.adjust') }}</span>
                            </button>

                            <div class="flex items-center gap-1">
                                <button type="button"
                                        class="tap-action-muted h-8 w-8 rounded-lg p-0 flex items-center justify-center text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition"
                                        wire:click="startEdit({{ $ing->id }})"
                                        title="{{ __('catalog.edit') }}"
                                        aria-label="{{ __('catalog.edit') }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                <button type="button"
                                        class="tap-action-muted h-8 w-8 rounded-lg p-0 flex items-center justify-center text-rose-500 hover:text-rose-700 transition"
                                        wire:click="delete({{ $ing->id }})"
                                        wire:confirm="{{ __('catalog.confirm_delete') ?? 'Are you sure?' }}"
                                        title="{{ __('catalog.delete') }}"
                                        aria-label="{{ __('catalog.delete') }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full app-empty py-12 text-center rounded-2xl border" style="border-color: var(--app-border)">
                    <p class="text-base font-semibold text-[var(--app-text)]">{{ __('inventory.no_matches') }}</p>
                    <p class="mt-1 text-sm text-[var(--app-muted)]">{{ __('inventory.empty') }}</p>
                    @if($search !== '' || $filter !== 'all')
                        <button type="button"
                                wire:click="$set('filter', 'all'); $set('search', '')"
                                class="mt-3 px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-700 text-white">
                            {{ __('inventory.clear_search') }}
                        </button>
                    @endif
                </div>
            @endforelse
        </div>
    @else
        <!-- Table View -->
        <div class="app-card rounded-2xl overflow-hidden border shadow-xs" style="border-color: var(--app-border)">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b bg-slate-50/50 dark:bg-slate-900/50 text-xs font-semibold text-[var(--app-muted)]" style="border-color: var(--app-border)">
                            <th class="py-3 px-4 text-start">{{ __('catalog.nav') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('inventory.stock_status') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('inventory.quantity_on_hand') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('Cost per unit') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('inventory.low_stock_threshold') }}</th>
                            <th class="py-3 px-4 text-start min-w-32">{{ __('inventory.stock_level') }}</th>
                            @if($canManage)
                                <th class="py-3 px-4 text-end">{{ __('inventory.actions') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--app-border)">
                        @forelse($ingredients as $ing)
                            @php
                                $qty = (float) $ing->quantity_on_hand;
                                $threshold = (float) ($ing->low_stock_threshold ?? $ing->reorder_level ?? 0);
                                $isOut = $qty <= 0;
                                $isLow = ! $isOut && $ing->isLowStock();
                                $pct = $threshold > 0 ? min(100, max(0, round(($qty / ($threshold * 2)) * 100))) : ($qty > 0 ? 100 : 0);
                                $gaugeColor = $isOut ? 'bg-rose-500' : ($isLow ? 'bg-amber-500' : 'bg-emerald-500');
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition" wire:key="ing-row-{{ $ing->id }}">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <div>
                                            <p class="font-bold text-[var(--app-text)]">{{ $ing->displayName() }}</p>
                                            <p class="text-xs text-[var(--app-muted)] font-mono">{{ $ing->unit }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if(! $ing->is_active)
                                        <span class="pos-status-pill text-xs">{{ __('inventory.inactive') }}</span>
                                    @elseif($isOut)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                            {{ __('inventory.health_out') }}
                                        </span>
                                    @elseif($isLow)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            {{ __('inventory.health_low') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            {{ __('inventory.health_healthy') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-end tabular-nums font-bold {{ $isOut ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-[var(--app-text)]') }}">
                                    {{ number_format($qty, 2) }} <span class="text-xs font-normal text-[var(--app-muted)]">{{ $ing->unit }}</span>
                                </td>
                                <td class="py-3 px-4 text-end tabular-nums text-[var(--app-text)]">
                                    {{ number_format((float) ($ing->cost_per_unit ?? 0), 2) }} <span class="text-xs text-[var(--app-muted)]">SAR</span>
                                </td>
                                <td class="py-3 px-4 text-end tabular-nums text-[var(--app-muted)]">
                                    {{ number_format($threshold, 2) }} {{ $ing->unit }}
                                </td>
                                <td class="py-3 px-4 min-w-32">
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div class="h-full {{ $gaugeColor }} rounded-full" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="text-[10px] text-[var(--app-muted)] tabular-nums">{{ $pct }}%</span>
                                </td>
                                @if($canManage)
                                    <td class="py-3 px-4 text-end whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="tap-action-muted px-2 py-1 text-xs font-semibold rounded-md border"
                                                    style="border-color: var(--app-border)"
                                                    wire:click="startAdjust({{ $ing->id }})">
                                                {{ __('inventory.adjust') }}
                                            </button>
                                            <button type="button"
                                                    class="tap-action-muted h-7 w-7 rounded-md p-0 inline-flex items-center justify-center text-slate-500 hover:text-slate-700"
                                                    wire:click="startEdit({{ $ing->id }})"
                                                    title="{{ __('catalog.edit') }}">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    class="tap-action-muted h-7 w-7 rounded-md p-0 inline-flex items-center justify-center text-rose-500 hover:text-rose-700"
                                                    wire:click="delete({{ $ing->id }})"
                                                    wire:confirm="{{ __('catalog.confirm_delete') ?? 'Are you sure?' }}"
                                                    title="{{ __('catalog.delete') }}">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-[var(--app-muted)]">
                                    {{ __('inventory.no_matches') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Recent Movements Audit Log -->
    @if($movements->isNotEmpty())
        <section class="app-card rounded-2xl p-4 sm:p-5 border shadow-xs" style="border-color: var(--app-border)">
            <div class="flex items-center justify-between pb-3 border-b" style="border-color: var(--app-border)">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-300">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-bold text-[var(--app-text)]">{{ __('inventory.recent_movements') }}</h2>
                </div>
                <span class="text-xs text-[var(--app-muted)]">{{ count($movements) }} {{ __('inventory.stock_history') }}</span>
            </div>

            <ul class="mt-3 divide-y text-xs" style="border-color: var(--app-border)">
                @foreach($movements as $move)
                    @php
                        $delta = (float) $move->quantity_delta;
                        $isPositive = $delta > 0;
                        $ingName = $move->ingredient?->displayName() ?? '#' . $move->ingredient_id;
                        $unit = $move->ingredient?->unit ?? '';
                    @endphp
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-6 w-6 rounded-full flex items-center justify-center font-bold text-xs flex-shrink-0 {{ $isPositive ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300' }}">
                                {{ $isPositive ? '+' : '-' }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-[var(--app-text)] truncate">{{ $ingName }}</p>
                                <p class="text-[11px] text-[var(--app-muted)]">
                                    {{ ucfirst($move->reason ?? $move->type) }}
                                    @if($move->created_at)
                                        · {{ $move->created_at->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <span class="tabular-nums font-bold text-sm flex-shrink-0 {{ $isPositive ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ ($isPositive ? '+' : '') . number_format($delta, 2) }} {{ $unit }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- Create / Edit Ingredient Modal -->
    @if($showForm && $canManage)
        <!-- Backdrop with explicit pointer and z-index -->
        <div class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs transition-opacity cursor-pointer"
             wire:click="closeForm"
             aria-hidden="true"></div>

        <!-- Centered Dialog Wrapper -->
        <div class="fixed inset-0 z-50 overflow-y-auto p-4 flex items-end sm:items-center justify-center pointer-events-none"
             role="dialog"
             aria-modal="true"
             wire:keydown.escape.window="closeForm"
             wire:click.self="closeForm">

            <div class="pointer-events-auto w-full max-w-md rounded-2xl border p-5 sm:p-6 shadow-2xl relative"
                 style="border-color: var(--app-border); background: var(--app-surface, #fff)">
                <div class="flex items-center justify-between border-b pb-3 mb-4" style="border-color: var(--app-border)">
                    <h2 class="text-lg font-bold text-[var(--app-text)]">{{ $editingId ? __('inventory.edit') : __('inventory.add') }}</h2>
                    <button type="button"
                            class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 text-lg font-bold transition hover:bg-slate-100 dark:hover:bg-slate-800"
                            wire:click="closeForm"
                            aria-label="{{ __('catalog.cancel') }}"
                            data-testid="close-form-modal">
                        ✕
                    </button>
                </div>
                <form class="space-y-3" wire:submit="save">
                    <x-form.input :label="__('catalog.name_en')" name="nameEn" wire:model="nameEn" required />
                    <x-form.input :label="__('catalog.name_ar')" name="nameAr" wire:model="nameAr" dir="rtl" />
                    <x-form.input :label="__('catalog.name_bn')" name="nameBn" wire:model="nameBn" />
                    <x-form.input :label="__('inventory.unit')" name="unit" wire:model="unit" placeholder="g, ml, pcs, shots..." required />
                    <x-form.input type="number" step="any" min="0" :label="__('inventory.quantity_on_hand')" name="quantityOnHand" wire:model="quantityOnHand" required />
                    <x-form.input type="number" step="0.01" min="0" :label="__('Cost per unit (SAR)')" name="costPerUnit" wire:model="costPerUnit" />
                    <x-form.input type="number" step="any" min="0" :label="__('inventory.low_stock_threshold')" name="lowStockThreshold" wire:model="lowStockThreshold" required />
                    <x-form.toggle wire:model="isActive" name="isActive" :label="__('catalog.active')" />
                    <div class="flex items-center gap-2 pt-2">
                        <button type="button"
                                class="tap-action-muted flex-1 py-2 text-sm font-semibold rounded-xl border transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                style="border-color: var(--app-border)"
                                wire:click="closeForm">
                            {{ __('catalog.cancel') }}
                        </button>
                        <x-ui.livewire-action type="submit" target="save" loading="saving" class="tap-action-primary flex-1" variant="primary">
                            {{ __('catalog.save') }}
                        </x-ui.livewire-action>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Smart Adjust Stock Modal -->
    @if($showAdjust && $canManage)
        <!-- Backdrop with explicit pointer and z-index -->
        <div class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs transition-opacity cursor-pointer"
             wire:click="closeAdjust"
             aria-hidden="true"></div>

        <!-- Centered Dialog Wrapper -->
        <div class="fixed inset-0 z-50 overflow-y-auto p-4 flex items-end sm:items-center justify-center pointer-events-none"
             role="dialog"
             aria-modal="true"
             wire:keydown.escape.window="closeAdjust"
             wire:click.self="closeAdjust">

            <div class="pointer-events-auto w-full max-w-md rounded-2xl border p-5 sm:p-6 shadow-2xl relative"
                 style="border-color: var(--app-border); background: var(--app-surface, #fff)">

                <!-- Modal Header with Close Button -->
                <div class="flex items-center justify-between border-b pb-3 mb-4" style="border-color: var(--app-border)">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--app-text)]">{{ __('inventory.adjust_title') }}</h2>
                        @if($adjustIngredient)
                            <p class="text-xs text-[var(--app-muted)] mt-0.5">
                                {{ $adjustIngredient->displayName() }}
                            </p>
                        @endif
                    </div>
                    <button type="button"
                            class="tap-action-muted h-8 w-8 rounded-full p-0 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 text-lg font-bold transition hover:bg-slate-100 dark:hover:bg-slate-800"
                            wire:click="closeAdjust"
                            aria-label="{{ __('catalog.cancel') }}"
                            data-testid="close-adjust-modal">
                        ✕
                    </button>
                </div>

                <!-- Current Stock Card -->
                @if($adjustIngredient)
                    <div class="rounded-xl p-3 border mb-4 flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/50" style="border-color: var(--app-border)">
                        <span class="text-xs text-[var(--app-muted)] font-medium">{{ __('inventory.current_stock') }}</span>
                        <span class="text-base font-bold tabular-nums text-[var(--app-text)]">
                            {{ number_format((float) $adjustIngredient->quantity_on_hand, 2) }} {{ $adjustIngredient->unit }}
                        </span>
                    </div>
                @endif

                <form class="space-y-4" wire:submit="saveAdjust">
                    <!-- Mode Selector Buttons -->
                    <div>
                        <label class="block text-xs font-semibold text-[var(--app-muted)] mb-1.5 uppercase tracking-wider">
                            {{ __('inventory.adjust_mode') }}
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button"
                                    wire:click="$set('adjustMode', 'add')"
                                    class="py-2 px-3 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition cursor-pointer {{ $adjustMode === 'add' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-[var(--app-surface)] text-[var(--app-muted)] border-[var(--app-border)] hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                <span class="font-bold">+</span>
                                <span>{{ __('inventory.adjust_add') }}</span>
                            </button>
                            <button type="button"
                                    wire:click="$set('adjustMode', 'remove')"
                                    class="py-2 px-3 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition cursor-pointer {{ $adjustMode === 'remove' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-[var(--app-surface)] text-[var(--app-muted)] border-[var(--app-border)] hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                <span class="font-bold">-</span>
                                <span>{{ __('inventory.adjust_remove') }}</span>
                            </button>
                            <button type="button"
                                    wire:click="$set('adjustMode', 'set')"
                                    class="py-2 px-3 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition cursor-pointer {{ $adjustMode === 'set' ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-[var(--app-surface)] text-[var(--app-muted)] border-[var(--app-border)] hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                <span class="font-bold">=</span>
                                <span>{{ __('inventory.adjust_set') }}</span>
                            </button>
                        </div>
                    </div>

                    <x-form.input type="number" step="any" min="0" :label="__('inventory.adjust_amount')" name="adjustAmount" wire:model.live.debounce.150ms="adjustAmount" required />

                    <!-- Live Preview of Result -->
                    @if($projectedStock !== null)
                        <div class="rounded-xl p-3 border bg-amber-500/10 border-amber-500/20 text-xs flex items-center justify-between">
                            <span class="font-medium text-amber-900 dark:text-amber-200">{{ __('inventory.result_preview') }}:</span>
                            <span class="text-sm font-bold tabular-nums text-amber-900 dark:text-amber-200">
                                {{ number_format($projectedStock, 2) }}
                                @if($adjustIngredient)
                                    <span>{{ $adjustIngredient->unit }}</span>
                                @endif
                            </span>
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 pt-2">
                        <button type="button"
                                class="tap-action-muted flex-1 py-2 text-sm font-semibold rounded-xl border transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                style="border-color: var(--app-border)"
                                wire:click="closeAdjust">
                            {{ __('catalog.cancel') }}
                        </button>
                        <x-ui.livewire-action type="submit" target="saveAdjust" loading="saving" class="tap-action-primary flex-1" variant="primary">
                            {{ __('inventory.adjust_submit') }}
                        </x-ui.livewire-action>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
