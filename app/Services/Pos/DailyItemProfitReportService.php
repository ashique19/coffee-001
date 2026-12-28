<?php

namespace App\Services\Pos;

use App\Enums\PosOrderStatus;
use App\Models\Branch;
use App\Models\Ingredient;
use App\Models\PosOrder;
use App\Services\Inventory\IngredientStockService;
use App\Support\VatPricing;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DailyItemProfitReportService
{
    public function __construct(private readonly IngredientStockService $stock) {}

    /**
     * @return array{
     *     days: list<array{
     *         date: string,
     *         items: list<array{name: string, qty: int, revenue: float, cost: float, profit: float}>,
     *         totals: array{qty: int, revenue: float, cost: float, profit: float}
     *     }>,
     *     cumulative: list<array{name: string, qty: int, revenue: float, cost: float, profit: float}>,
     *     grand: array{qty: int, revenue: float, cost: float, profit: float}
     * }
     */
    public function build(?Branch $branch, Carbon $from, Carbon $to): array
    {
        $tz = config('app.timezone');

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

        $modifierCosts = [];
        if (Schema::hasTable('product_product_modifier') && Schema::hasColumn('product_product_modifier', 'cost_per_unit')) {
            $rows = \Illuminate\Support\Facades\DB::table('product_product_modifier')
                ->whereNotNull('cost_per_unit')
                ->get(['product_id', 'product_modifier_id', 'cost_per_unit']);

            foreach ($rows as $r) {
                $modifierCosts[(int) $r->product_id][(int) $r->product_modifier_id] = (float) $r->cost_per_unit;
            }
        }

        $productCosts = (Schema::hasTable('products') && Schema::hasColumn('products', 'cost_per_unit'))
            ? \Illuminate\Support\Facades\DB::table('products')
                ->whereNotNull('cost_per_unit')
                ->pluck('cost_per_unit', 'id')
                ->map(fn ($v) => (float) $v)
                ->all()
            : [];

        $unitCostCache = [];
        $byDay = [];

        foreach ($orders as $order) {
            $dayKey = ($order->paid_at?->timezone($tz) ?? $from)->toDateString();
            $byDay[$dayKey] ??= [];

            foreach ($order->line_items ?? [] as $line) {
                $productId = isset($line['product_id']) ? (int) $line['product_id'] : null;
                $modifierIds = array_values(array_map('intval', $line['modifier_ids'] ?? []));
                $name = (string) ($line['name'] ?? 'Item');
                $qty = (int) ($line['quantity'] ?? 1);
                $unitEx = (float) ($line['unit_price_ex_vat'] ?? 0);
                $vatRate = (float) ($line['vat_rate'] ?? 15);

                $amounts = VatPricing::lineAmountsFromUnitEx($unitEx, $qty, $vatRate);
                $revenue = (float) $amounts['line_inc'];

                $unitCost = null;
                if ($productId !== null && $modifierIds !== []) {
                    $modCostSum = 0.0;
                    $hasAnyModCost = false;
                    foreach ($modifierIds as $modId) {
                        if (isset($modifierCosts[$productId][$modId])) {
                            $modCostSum += $modifierCosts[$productId][$modId];
                            $hasAnyModCost = true;
                        }
                    }
                    if ($hasAnyModCost) {
                        $unitCost = $modCostSum;
                    }
                }

                if ($unitCost === null && $productId !== null && isset($productCosts[$productId])) {
                    $unitCost = $productCosts[$productId];
                }

                if ($unitCost === null) {
                    $unitCost = 0.0;
                    if ($productId !== null) {
                        if (! array_key_exists($productId, $unitCostCache)) {
                            $bom = $this->stock->billOfMaterials($productId);
                            $sum = 0.0;
                            foreach ($bom as $bomLine) {
                                $ingId = (int) $bomLine['ingredient_id'];
                                $sum += (float) $bomLine['quantity_per_unit'] * ($ingredientCosts[$ingId] ?? 0.0);
                            }
                            $unitCostCache[$productId] = $sum;
                        }
                        $unitCost = $unitCostCache[$productId];
                    }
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
}
