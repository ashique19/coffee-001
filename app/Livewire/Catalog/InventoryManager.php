<?php

namespace App\Livewire\Catalog;

use App\Livewire\Concerns\DispatchesToasts;
use App\Livewire\Concerns\ValidatesFieldsLive;
use App\Models\Branch;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Livewire\Concerns\ResolvesBusinessContext;
use App\Services\Inventory\IngredientStockService;
use App\Support\Inventory\IngredientInventorySchema;
use App\Business\BusinessContext;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.pos')]
class InventoryManager extends Component
{
    use AuthorizesRequests;
    use DispatchesToasts;
    use ResolvesBusinessContext;
    use ValidatesFieldsLive;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $nameEn = '';

    public string $nameAr = '';

    public string $nameBn = '';

    public string $unit = 'g';

    public string $quantityOnHand = '0';

    public string $costPerUnit = '0';

    public string $lowStockThreshold = '0';

    public bool $isActive = true;

    public bool $showAdjust = false;

    public ?int $adjustId = null;

    /** @var 'add'|'remove'|'set' */
    public string $adjustMode = 'add';

    public string $adjustAmount = '';

    public string $search = '';

    /** @var 'all'|'healthy'|'low'|'out'|'inactive' */
    public string $filter = 'all';

    /** @var 'grid'|'table' */
    public string $viewMode = 'grid';

    public bool $schemaReady = true;

    public function mount(): void
    {
        $this->resolveBusiness();
        $this->schemaReady = IngredientInventorySchema::ingredientsReady();
        BusinessContext::set($this->tenant);
    }

    public function startCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->showForm = true;
    }

    public function startEdit(int $id): void
    {
        $this->authorizeManage();
        $ing = $this->query()->findOrFail($id);
        $this->editingId = $ing->id;
        $this->nameEn = (string) ($ing->name_en ?: (IngredientInventorySchema::hasLegacyNameColumn() ? ($ing->getAttribute('name') ?? '') : ''));
        $this->nameAr = (string) ($ing->name_ar ?? '');
        $this->nameBn = (string) ($ing->name_bn ?? '');
        $this->unit = (string) $ing->unit;
        $this->quantityOnHand = (string) $ing->quantity_on_hand;
        $this->costPerUnit = (string) ($ing->cost_per_unit ?? 0);
        $this->lowStockThreshold = IngredientInventorySchema::hasLowStockThreshold()
            ? (string) ($ing->low_stock_threshold ?? 0)
            : (string) ($ing->reorder_level ?? 0);
        $this->isActive = (bool) ($ing->is_active ?? true);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();

        $validated = $this->validate([
            'nameEn' => ['required', 'string', 'max:160'],
            'nameAr' => ['nullable', 'string', 'max:160'],
            'nameBn' => ['nullable', 'string', 'max:160'],
            'unit' => ['required', 'string', 'max:16'],
            'quantityOnHand' => ['required', 'numeric', 'min:0'],
            'costPerUnit' => ['nullable', 'numeric', 'min:0'],
            'lowStockThreshold' => ['required', 'numeric', 'min:0'],
            'isActive' => ['boolean'],
        ]);

        $payload = [
            'name_en' => $validated['nameEn'],
            'name_ar' => $validated['nameAr'] ?: null,
            'unit' => $validated['unit'],
            'quantity_on_hand' => $validated['quantityOnHand'],
            'reorder_level' => $validated['lowStockThreshold'],
            'is_active' => $validated['isActive'],
            'branch_id' => null,
        ];

        if (Schema::hasColumn('ingredients', 'cost_per_unit')) {
            $payload['cost_per_unit'] = $validated['costPerUnit'] !== null && $validated['costPerUnit'] !== ''
                ? $validated['costPerUnit']
                : 0;
        }

        if (IngredientInventorySchema::hasI18nColumns()) {
            $payload['name_bn'] = $validated['nameBn'] ?: null;
        }
        if (IngredientInventorySchema::hasLegacyNameColumn()) {
            $payload['name'] = $validated['nameEn'];
        }
        if (IngredientInventorySchema::hasLowStockThreshold()) {
            $payload['low_stock_threshold'] = $validated['lowStockThreshold'];
        }

        if ($this->editingId) {
            $this->query()->findOrFail($this->editingId)->update($payload);
            $this->toastSuccess(__('inventory.saved'));
        } else {
            $this->query()->create($payload);
            $this->toastSuccess(__('inventory.created'));
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();
        $this->query()->findOrFail($id)->delete();
        $this->toastSuccess(__('inventory.deleted'));
    }

    public function startAdjust(int $id): void
    {
        $this->authorizeManage();
        $this->adjustId = $id;
        $this->adjustMode = 'add';
        $this->adjustAmount = '';
        $this->showAdjust = true;
    }

    public function saveAdjust(IngredientStockService $stock): void
    {
        $this->authorizeManage();

        if ($this->adjustId === null) {
            return;
        }

        $validated = $this->validate([
            'adjustMode' => ['required', 'in:add,remove,set'],
            'adjustAmount' => ['required', 'numeric', 'min:0'],
            'adjustId' => ['required', 'integer'],
        ]);

        $ingredient = $this->query()->findOrFail($this->adjustId);
        $user = auth('tenant')->user();
        abort_unless($user !== null, 403);

        $branch = $user->branch ?? Branch::query()->first();
        $stock->adjustStock(
            $ingredient,
            (float) $validated['adjustAmount'],
            $validated['adjustMode'],
            $user,
            $branch,
        );

        $this->showAdjust = false;
        $this->adjustId = null;
        $this->toastSuccess(__('inventory.adjusted'));
    }

    public function closeAdjust(): void
    {
        $this->showAdjust = false;
        $this->adjustId = null;
        $this->adjustAmount = '';
        $this->adjustMode = 'add';
        $this->resetValidation(['adjustAmount', 'adjustMode']);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'healthy', 'low', 'out', 'inactive'], true) ? $filter : 'all';
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['grid', 'table'], true) ? $mode : 'grid';
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function render(IngredientStockService $stock): View
    {
        $ingredientQuery = $this->query();
        if ($this->schemaReady) {
            foreach (IngredientInventorySchema::orderByColumns() as $column) {
                $ingredientQuery->orderBy($column);
            }
        }
        $allIngredients = $this->schemaReady ? $ingredientQuery->get() : collect();

        $totalCount = $allIngredients->count();
        $outOfStockCount = $allIngredients->filter(fn (Ingredient $i) => (float) $i->quantity_on_hand <= 0)->count();
        $lowStockCount = $allIngredients->filter(fn (Ingredient $i) => (float) $i->quantity_on_hand > 0 && $i->isLowStock())->count();
        $healthyStockCount = $allIngredients->filter(fn (Ingredient $i) => $i->is_active && ! $i->isLowStock() && (float) $i->quantity_on_hand > 0)->count();
        $inactiveCount = $allIngredients->filter(fn (Ingredient $i) => ! $i->is_active)->count();

        $filtered = $allIngredients;

        if ($this->filter === 'healthy') {
            $filtered = $filtered->filter(fn (Ingredient $i) => $i->is_active && ! $i->isLowStock() && (float) $i->quantity_on_hand > 0);
        } elseif ($this->filter === 'low') {
            $filtered = $filtered->filter(fn (Ingredient $i) => (float) $i->quantity_on_hand > 0 && $i->isLowStock());
        } elseif ($this->filter === 'out') {
            $filtered = $filtered->filter(fn (Ingredient $i) => (float) $i->quantity_on_hand <= 0);
        } elseif ($this->filter === 'inactive') {
            $filtered = $filtered->filter(fn (Ingredient $i) => ! $i->is_active);
        }

        if (trim($this->search) !== '') {
            $term = mb_strtolower(trim($this->search));
            $filtered = $filtered->filter(function (Ingredient $i) use ($term) {
                return str_contains(mb_strtolower((string) $i->name_en), $term)
                    || str_contains(mb_strtolower((string) ($i->name_ar ?? '')), $term)
                    || str_contains(mb_strtolower((string) ($i->name_bn ?? '')), $term)
                    || str_contains(mb_strtolower((string) $i->unit), $term);
            });
        }

        $movements = IngredientInventorySchema::movementsReady()
            ? InventoryMovement::query()
                ->with('ingredient')
                ->latest('id')
                ->limit(20)
                ->get()
            : collect();

        $adjustIngredient = ($this->showAdjust && $this->adjustId)
            ? $this->query()->find($this->adjustId)
            : null;

        $projectedStock = null;
        if ($adjustIngredient && $this->adjustAmount !== '' && is_numeric($this->adjustAmount)) {
            $cur = (float) $adjustIngredient->quantity_on_hand;
            $amt = (float) $this->adjustAmount;
            $projectedStock = match ($this->adjustMode) {
                'add' => $cur + $amt,
                'remove' => max(0, $cur - $amt),
                'set' => max(0, $amt),
                default => $cur,
            };
        }

        return view('livewire.catalog.inventory-manager', [
            'ingredients' => $filtered->values(),
            'totalCount' => $totalCount,
            'healthyStockCount' => $healthyStockCount,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'inactiveCount' => $inactiveCount,
            'movements' => $movements,
            'canManage' => auth('tenant')->user()?->can('inventory.manage') ?? false,
            'lowStock' => $this->schemaReady ? $stock->lowStockForTenant() : [],
            'schemaReady' => $this->schemaReady,
            'adjustIngredient' => $adjustIngredient,
            'projectedStock' => $projectedStock,
        ])->layout('layouts.pos', ['pageTitle' => __('inventory.title')]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function liveValidationRules(): array
    {
        return [
            'adjustMode' => 'required|in:add,remove,set',
            'adjustAmount' => 'nullable|numeric|min:0',
            'nameEn' => 'required|string|max:160',
            'nameAr' => 'nullable|string|max:160',
            'nameBn' => 'nullable|string|max:160',
            'unit' => 'required|string|max:16',
            'quantityOnHand' => 'nullable|numeric|min:0',
            'costPerUnit' => 'nullable|numeric|min:0',
            'lowStockThreshold' => 'nullable|numeric|min:0',
        ];
    }

    private function query()
    {
        $branch = auth('tenant')->user()?->branch;

        return Ingredient::query()->where(function ($q) use ($branch) {
            $q->whereNull('branch_id');
            if ($branch !== null) {
                $q->orWhere('branch_id', $branch->id);
            }
        });
    }

    private function authorizeManage(): void
    {
        abort_unless(auth('tenant')->user()?->can('inventory.manage'), 403);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->nameEn = '';
        $this->nameAr = '';
        $this->nameBn = '';
        $this->unit = 'g';
        $this->quantityOnHand = '0';
        $this->costPerUnit = '0';
        $this->lowStockThreshold = '0';
        $this->isActive = true;
    }
}
