<?php

namespace App\Livewire\Reports;

use App\Enums\PosOrderStatus;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Ingredient;
use App\Models\PosOrder;
use App\Services\Inventory\IngredientStockService;
use App\Services\Pos\PosAnalyticsService;
use App\Support\AppShellNav;
use App\Support\VatPricing;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\ResolvesBusinessContext;

#[Layout('layouts.pos')]
class OwnerAnalytics extends Component
{
    use ResolvesBusinessContext;

    #[Url(as: 'branch')]
    public ?int $branchId = null;

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    #[Url]
    public string $granularity = 'day';

    #[Url]
    public string $preset = 'today';

    public function mount(): void
    {
        $this->resolveBusiness();

        if ($this->dateFrom === '' || $this->dateTo === '') {
            $this->applyPreset($this->preset);
        }
    }

    public function updatedPreset(string $value): void
    {
        $this->applyPreset($value);
    }

    public function updatedDateFrom(): void
    {
        $this->preset = 'custom';
    }

    public function updatedDateTo(): void
    {
        $this->preset = 'custom';
    }

    public function applyPreset(string $preset): void
    {
        $this->preset = $preset;

        if ($preset === 'custom') {
            return;
        }

        $tz = config('app.timezone');
        $now = Carbon::now($tz);

        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '30d' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            '90d' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };

        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(PosAnalyticsService $analytics): array
    {
        $tz = config('app.timezone');
        $from = Carbon::parse($this->dateFrom, $tz)->startOfDay();
        $to = Carbon::parse($this->dateTo, $tz)->endOfDay();
        $branch = $this->resolveBranch();

        $granularity = in_array($this->granularity, ['day', 'week', 'month'], true)
            ? $this->granularity
            : 'day';

        return $analytics->report($this->tenant, $branch, $from, $to, $granularity);
    }

    /**
     * @return array{days: list<array{date: string, items: list<array{name: string, qty: int, revenue: float, cost: float, profit: float}>, totals: array{qty: int, revenue: float, cost: float, profit: float}}>, grand: array{qty: int, revenue: float, cost: float, profit: float}}
     */
    private function buildDailyItemBreakdown(IngredientStockService $stock): array
    {
        $tz = config('app.timezone');
        $from = Carbon::parse($this->dateFrom, $tz)->startOfDay();
        $to = Carbon::parse($this->dateTo, $tz)->endOfDay();
        $branch = $this->resolveBranch();

        $query = PosOrder::query()
            ->withoutGlobalScopes()
            ->where('status', PosOrderStatus::Paid)
            ->whereBetween('paid_at', [$from, $to])
            ->orderByDesc('paid_at');

        if ($branch !== null) {
            $query->where('branch_id', $branch->id);
        }

        $orders = $query->get();

        $ingredientCosts = (Schema::hasTable('ingredients') && Schema::hasColumn('ingredients', 'cost_per_unit'))
            ? Ingredient::query()->pluck('cost_per_unit', 'id')->map(fn ($v) => (float) $v)->all()
            : [];

        $unitCostCache = [];
        $byDay = [];

        foreach ($orders as $order) {
            $dayKey = ($order->paid_at?->timezone($tz) ?? $from)->toDateString();
            $byDay[$dayKey] ??= [];

            foreach ($order->line_items ?? [] as $line) {
                $productId = isset($line['product_id']) ? (int) $line['product_id'] : null;
                $name = (string) ($line['name'] ?? 'Item');
                $qty = (int) ($line['quantity'] ?? 1);
                $unitEx = (float) ($line['unit_price_ex_vat'] ?? 0);
                $vatRate = (float) ($line['vat_rate'] ?? 15);

                $amounts = VatPricing::lineAmountsFromUnitEx($unitEx, $qty, $vatRate);
                $revenue = (float) $amounts['line_inc'];

                $unitCost = 0.0;
                if ($productId !== null) {
                    if (! array_key_exists($productId, $unitCostCache)) {
                        $bom = $stock->billOfMaterials($productId);
                        $sum = 0.0;
                        foreach ($bom as $bomLine) {
                            $ingId = (int) $bomLine['ingredient_id'];
                            $sum += (float) $bomLine['quantity_per_unit'] * ($ingredientCosts[$ingId] ?? 0.0);
                        }
                        $unitCostCache[$productId] = $sum;
                    }
                    $unitCost = $unitCostCache[$productId];
                }

                $cost = $unitCost * $qty;
                $itemKey = ($productId ?? 'custom').'|'.$name;

                if (! isset($byDay[$dayKey][$itemKey])) {
                    $byDay[$dayKey][$itemKey] = [
                        'name' => $name,
                        'qty' => 0,
                        'revenue' => 0.0,
                        'cost' => 0.0,
                        'profit' => 0.0,
                    ];
                }

                $byDay[$dayKey][$itemKey]['qty'] += $qty;
                $byDay[$dayKey][$itemKey]['revenue'] += $revenue;
                $byDay[$dayKey][$itemKey]['cost'] += $cost;
                $byDay[$dayKey][$itemKey]['profit'] += ($revenue - $cost);
            }
        }

        krsort($byDay);

        $days = [];
        $cumulativeMap = [];
        $grand = ['qty' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0];

        foreach ($byDay as $date => $itemsMap) {
            foreach ($itemsMap as $itemKey => $rawItem) {
                if (! isset($cumulativeMap[$itemKey])) {
                    $cumulativeMap[$itemKey] = [
                        'name' => $rawItem['name'],
                        'qty' => 0,
                        'revenue' => 0.0,
                        'cost' => 0.0,
                        'profit' => 0.0,
                    ];
                }
                $cumulativeMap[$itemKey]['qty'] += $rawItem['qty'];
                $cumulativeMap[$itemKey]['revenue'] += $rawItem['revenue'];
                $cumulativeMap[$itemKey]['cost'] += $rawItem['cost'];
            }

            $items = array_values($itemsMap);
            usort($items, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']);

            $dayTotals = ['qty' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0];
            foreach ($items as &$item) {
                $item['revenue'] = round($item['revenue'], 2);
                $item['cost'] = round($item['cost'], 2);
                $item['profit'] = round($item['revenue'] - $item['cost'], 2);

                $dayTotals['qty'] += $item['qty'];
                $dayTotals['revenue'] += $item['revenue'];
                $dayTotals['cost'] += $item['cost'];
            }
            unset($item);

            $dayTotals['revenue'] = round($dayTotals['revenue'], 2);
            $dayTotals['cost'] = round($dayTotals['cost'], 2);
            $dayTotals['profit'] = round($dayTotals['revenue'] - $dayTotals['cost'], 2);

            $grand['qty'] += $dayTotals['qty'];
            $grand['revenue'] += $dayTotals['revenue'];
            $grand['cost'] += $dayTotals['cost'];

            $days[] = [
                'date' => $date,
                'items' => $items,
                'totals' => $dayTotals,
            ];
        }

        $cumulative = array_values($cumulativeMap);
        usort($cumulative, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']);
        foreach ($cumulative as &$row) {
            $row['revenue'] = round($row['revenue'], 2);
            $row['cost'] = round($row['cost'], 2);
            $row['profit'] = round($row['revenue'] - $row['cost'], 2);
        }
        unset($row);

        $grand['revenue'] = round($grand['revenue'], 2);
        $grand['cost'] = round($grand['cost'], 2);
        $grand['profit'] = round($grand['revenue'] - $grand['cost'], 2);

        return [
            'days' => $days,
            'cumulative' => $cumulative,
            'grand' => $grand,
        ];
    }

    private function resolveBranch(): ?Branch
    {
        if ($this->branchId === null) {
            return null;
        }

        return Branch::query()
            ->withoutGlobalScopes()
            ->whereKey($this->branchId)
            ->first();
    }

    public function render(PosAnalyticsService $analytics, IngredientStockService $stock): View
    {
        $report = $this->buildReport($analytics);
        $dailyBreakdown = $this->buildDailyItemBreakdown($stock);
        $branches = AppShellNav::branchesForSwitcher($this->tenant);

        $colors = $this->tenant->themeColors();

        return view('livewire.reports.owner-analytics', [
            'report' => $report,
            'dailyBreakdown' => $dailyBreakdown,
            'branches' => $branches,
            'chartTheme' => [
                'primary' => $colors['caramel'] ?? '#C68B59',
                'accent' => $colors['accent'] ?? '#D4A574',
                'espresso' => $colors['espresso'] ?? '#2C1810',
                'latte' => $colors['latte'] ?? '#E8D4C4',
                'mocha' => $colors['mocha'] ?? '#5C3D2E',
            ],
            'isRtl' => config('locales.supported.'.app()->getLocale().'.dir', 'ltr') === 'rtl',
        ]);
    }
}
