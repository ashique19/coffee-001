<?php

namespace App\Livewire\Catalog;

use App\Enums\ProductItemType;
use App\Livewire\Concerns\DispatchesToasts;
use App\Livewire\Concerns\ValidatesFieldsLive;
use App\Support\Validation\FieldValidationRules;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductIngredient;
use App\Models\ProductModifier;
use App\Support\Inventory\IngredientInventorySchema;
use App\Models\BusinessSetting;
use App\Support\Catalog\CatalogI18n;
use App\Support\Catalog\ProductStorefrontVisibility;
use App\Support\VatPricing;
use App\Business\BusinessContext;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Livewire\Concerns\ResolvesBusinessContext;

#[Layout('layouts.pos')]
class MenuManager extends Component
{
    use ResolvesBusinessContext;
    use AuthorizesRequests;
    use DispatchesToasts;
    use ValidatesFieldsLive;
    use WithFileUploads;


    public string $tab = 'products';

    /** @var 'ex'|'inc' */
    public string $priceMode = 'ex';

    public bool $showCategoryForm = false;

    public ?int $editingCategoryId = null;

    public string $categoryNameEn = '';

    public string $categoryNameAr = '';

    public string $categoryNameBn = '';

    public string $categoryDescriptionEn = '';

    public string $categoryDescriptionAr = '';

    public string $categoryDescriptionBn = '';

    public string $categoryIconKey = 'cup';

    public bool $categoryActive = true;

    public bool $showProductForm = false;

    public ?int $editingProductId = null;

    public string $productSku = '';

    public string $productNameEn = '';

    public string $productNameAr = '';

    public string $productNameBn = '';

    public string $productDescriptionEn = '';

    public string $productDescriptionAr = '';

    public string $productDescriptionBn = '';

    public ?int $productCategoryId = null;

    public string $productImageUrl = '';

    public $productImageUpload = null;

    public string $productPriceInput = '';

    public string $productCostInput = '';

    public bool $productPriceIncVat = true;

    public float $productVatRate = 15.0;

    public string $productCalories = '';

    public bool $productActive = true;

    public bool $productShowOnHomepage = false;

    public bool $productShowOnMenu = true;

    /** @var 'item'|'service'|'part' */
    public string $productItemType = 'item';

    /** @var list<int> */
    public array $productModifierIds = [];

    /** @var array<int|string, string> */
    public array $productModifierPrices = [];

    /** @var array<int, string> */
    public array $productModifierCosts = [];

    public bool $showModifierForm = false;

    public ?int $editingModifierId = null;

    public string $modifierNameEn = '';

    public string $modifierNameAr = '';

    public string $modifierPriceInput = '';

    public float $modifierVatRate = 15.0;

    public bool $modifierActive = true;

    public bool $showIngredientsModal = false;

    public ?int $ingredientsProductId = null;

  /** @var list<array{ingredient_id: int|string, quantity_per_unit: string}> */
    public array $ingredientLines = [];

    public string $quickIngredientNameEn = '';

    public string $quickIngredientUnit = 'g';

    public bool $showGoogleMapsModal = false;

    /** @var list<array{account_name: string, location_name: string, title: string, store_code: ?string}> */
    public array $googleLocations = [];

    public string $selectedGoogleLocation = '';

    public ?string $googleMapsError = null;

    public function mount(): void
    {
        $this->resolveBusiness();
        BusinessContext::set($this->tenant);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['categories', 'products', 'modifiers'], true)) {
            $this->tab = $tab;
        }
    }

    public function startCategory(?int $id = null): void
    {
        $this->authorizeCatalogWrite();
        $this->resetCategoryForm();
        $this->showCategoryForm = true;
        if ($id !== null) {
            $cat = $this->categoryQuery()->findOrFail($id);
            $this->editingCategoryId = $cat->id;
            $this->categoryNameEn = $cat->name_en;
            $this->categoryNameAr = (string) $cat->name_ar;
            $this->categoryNameBn = CatalogI18n::columnsExist() ? (string) ($cat->name_bn ?? '') : '';
            $this->categoryDescriptionEn = CatalogI18n::columnsExist() ? (string) ($cat->description_en ?? '') : '';
            $this->categoryDescriptionAr = CatalogI18n::columnsExist() ? (string) ($cat->description_ar ?? '') : '';
            $this->categoryDescriptionBn = CatalogI18n::columnsExist() ? (string) ($cat->description_bn ?? '') : '';
            $this->categoryIconKey = (string) ($cat->icon_key ?: 'cup');
            $this->categoryActive = (bool) $cat->is_active;
        }
    }

    public function saveCategory(): void
    {
        $this->authorizeCatalogWrite();
        $validated = $this->validate([
            'categoryNameEn' => ['required', 'string', 'max:120'],
            'categoryNameAr' => ['nullable', 'string', 'max:120'],
            'categoryNameBn' => ['nullable', 'string', 'max:120'],
            'categoryDescriptionEn' => ['nullable', 'string', 'max:2000'],
            'categoryDescriptionAr' => ['nullable', 'string', 'max:2000'],
            'categoryDescriptionBn' => ['nullable', 'string', 'max:2000'],
            'categoryIconKey' => ['nullable', 'string', 'max:40'],
            'categoryActive' => ['boolean'],
        ]);

        $payload = [
            'name_en' => $validated['categoryNameEn'],
            'name_ar' => $validated['categoryNameAr'] ?: null,
            'icon_key' => $validated['categoryIconKey'] ?: null,
            'is_active' => $validated['categoryActive'],
        ];

        if (CatalogI18n::columnsExist()) {
            $payload['name_bn'] = $validated['categoryNameBn'] ?: null;
            $payload['description_en'] = $validated['categoryDescriptionEn'] ?: null;
            $payload['description_ar'] = $validated['categoryDescriptionAr'] ?: null;
            $payload['description_bn'] = $validated['categoryDescriptionBn'] ?: null;
        }

        if ($this->editingCategoryId) {
            $cat = $this->categoryQuery()->findOrFail($this->editingCategoryId);
            $cat->update($payload);
            $this->toastSuccess(__('catalog.saved_category'));
        } else {
            $this->categoryQuery()->create($payload);
            $this->toastSuccess(__('catalog.created_category'));
        }

        $this->showCategoryForm = false;
        $this->resetCategoryForm();
    }

    public function deleteCategory(int $id): void
    {
        $this->authorizeCatalogWrite();
        $this->categoryQuery()->findOrFail($id)->delete();
        $this->toastSuccess(__('catalog.deleted_category'));
    }

    public function startProduct(?int $id = null): void
    {
        $this->authorizeCatalogWrite();
        $this->resetProductForm();
        $this->showProductForm = true;
        if ($id !== null) {
            $product = $this->productQuery()->with('modifiers')->findOrFail($id);
            $this->editingProductId = $product->id;
            $this->productSku = (string) $product->sku;
            $this->productNameEn = $product->name_en;
            $this->productNameAr = (string) $product->name_ar;
            $this->productNameBn = CatalogI18n::columnsExist() ? (string) ($product->name_bn ?? '') : '';
            $this->productDescriptionEn = CatalogI18n::columnsExist() ? (string) ($product->description_en ?? '') : '';
            $this->productDescriptionAr = CatalogI18n::columnsExist() ? (string) ($product->description_ar ?? '') : '';
            $this->productDescriptionBn = CatalogI18n::columnsExist() ? (string) ($product->description_bn ?? '') : '';
            $this->productCategoryId = $product->product_category_id;
            $this->productImageUrl = (string) $product->image_url;
            $this->productVatRate = (float) $product->vat_rate;
            $this->productCalories = $product->calories !== null ? (string) $product->calories : '';
            $this->productPriceIncVat = true;
            $this->productActive = (bool) $product->is_active;
            $this->productShowOnHomepage = ProductStorefrontVisibility::columnsExist()
                ? (bool) $product->show_on_homepage
                : false;
            $this->productShowOnMenu = ProductStorefrontVisibility::columnsExist()
                ? (bool) $product->show_on_menu
                : true;
            $this->productModifierIds = $product->modifiers->pluck('id')->map(fn ($v) => (int) $v)->all();
            $this->productModifierPrices = [];
            $this->productModifierCosts = [];
            foreach ($product->modifiers as $mod) {
                $pivotEx = $mod->pivot?->price_ex_vat !== null
                    ? (float) $mod->pivot->price_ex_vat
                    : (float) $product->price_ex_vat;
                $this->productModifierPrices[$mod->id] = number_format(
                    VatPricing::incFromEx($pivotEx, $this->productVatRate),
                    2,
                    '.',
                    ''
                );
                $this->productModifierCosts[$mod->id] = $mod->pivot?->cost_per_unit !== null
                    ? number_format((float) $mod->pivot->cost_per_unit, 2, '.', '')
                    : '';
            }
            $this->productPriceInput = number_format(
                VatPricing::incFromEx((float) $product->price_ex_vat, $this->productVatRate),
                2,
                '.',
                ''
            );
            $this->productCostInput = $product->cost_per_unit !== null
                ? number_format((float) $product->cost_per_unit, 2, '.', '')
                : '';
            $this->productItemType = $product->itemType()->value;
        }
    }

    public function updatedProductPriceIncVat(bool $value): void
    {
        if ($this->productPriceInput !== '' && is_numeric($this->productPriceInput)) {
            $current = (float) $this->productPriceInput;
            $converted = $value
                ? VatPricing::incFromEx($current, (float) $this->productVatRate)
                : VatPricing::exFromInc($current, (float) $this->productVatRate);

            $this->productPriceInput = number_format($converted, 2, '.', '');
        }

        foreach ($this->productModifierPrices as $modId => $rawPrice) {
            if ($rawPrice === '' || ! is_numeric($rawPrice)) {
                continue;
            }
            $current = (float) $rawPrice;
            $converted = $value
                ? VatPricing::incFromEx($current, (float) $this->productVatRate)
                : VatPricing::exFromInc($current, (float) $this->productVatRate);
            $this->productModifierPrices[$modId] = number_format($converted, 2, '.', '');
        }
    }

    public function saveProduct(): void
    {
        $this->authorizeCatalogWrite();
        $selectedModIds = array_values(array_unique(array_map('intval', $this->productModifierIds)));
        $hasModifiers = count($selectedModIds) > 0;

        $rules = [
            'productSku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($this->editingProductId)],
            'productNameEn' => ['required', 'string', 'max:160'],
            'productNameAr' => ['required', 'string', 'max:160'],
            'productNameBn' => ['nullable', 'string', 'max:160'],
            'productDescriptionEn' => ['nullable', 'string', 'max:2000'],
            'productDescriptionAr' => ['nullable', 'string', 'max:2000'],
            'productDescriptionBn' => ['nullable', 'string', 'max:2000'],
            'productCategoryId' => ['nullable', 'integer'],
            'productImageUrl' => ['nullable', 'string', 'max:255'],
            'productImageUpload' => ['nullable', 'image', 'max:5120'],
            'productPriceInput' => $hasModifiers ? ['nullable', 'numeric', 'min:0'] : ['required', 'numeric', 'min:0'],
            'productPriceIncVat' => ['boolean'],
            'productVatRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'productCalories' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'productActive' => ['boolean'],
            'productShowOnHomepage' => ['boolean'],
            'productShowOnMenu' => ['boolean'],
            'productModifierIds' => ['array'],
            'productCostInput' => ['nullable', 'numeric', 'min:0'],
            'productItemType' => ['required', Rule::in(array_map(fn (ProductItemType $t) => $t->value, ProductItemType::cases()))],
        ];

        foreach ($selectedModIds as $modId) {
            $rules["productModifierPrices.{$modId}"] = ['required', 'numeric', 'min:0'];
            $rules["productModifierCosts.{$modId}"] = ['nullable', 'numeric', 'min:0'];
        }

        $validated = $this->validate($rules);

        if ($this->productImageUpload !== null) {
            $dir = public_path('images/products');
            if (! \Illuminate\Support\Facades\File::isDirectory($dir)) {
                \Illuminate\Support\Facades\File::makeDirectory($dir, 0755, true, true);
            }
            $ext = strtolower($this->productImageUpload->getClientOriginalExtension() ?: 'webp');
            if (! in_array($ext, ['webp', 'png', 'jpg', 'jpeg'], true)) {
                $ext = 'webp';
            }
            $filename = 'prod-' . substr(hash('sha256', $this->productImageUpload->getRealPath() . microtime(true)), 0, 12) . '.' . $ext;
            $contents = file_get_contents($this->productImageUpload->getRealPath());
            \Illuminate\Support\Facades\File::put($dir . DIRECTORY_SEPARATOR . $filename, $contents);
            $validated['productImageUrl'] = 'images/products/' . $filename;
        }

        $vatRate = (float) $validated['productVatRate'];
        $syncData = [];
        $hasModifierCostCol = \Illuminate\Support\Facades\Schema::hasColumn('product_product_modifier', 'cost_per_unit');

        if ($hasModifiers) {
            $exPrices = [];
            foreach ($selectedModIds as $modId) {
                $raw = (float) ($this->productModifierPrices[$modId] ?? 0);
                $modEx = $this->productPriceIncVat ? VatPricing::exFromInc($raw, $vatRate) : $raw;
                $pivotRow = ['price_ex_vat' => $modEx];
                if ($hasModifierCostCol) {
                    $rawCost = $this->productModifierCosts[$modId] ?? null;
                    $pivotRow['cost_per_unit'] = ($rawCost !== null && $rawCost !== '') ? (float) $rawCost : null;
                }
                $syncData[$modId] = $pivotRow;
                $exPrices[] = $modEx;
            }
            $priceEx = min($exPrices);
        } else {
            $priceEx = $this->productPriceIncVat
                ? VatPricing::exFromInc((float) $validated['productPriceInput'], $vatRate)
                : (float) $validated['productPriceInput'];
        }

        $payload = [
            'sku' => $validated['productSku'] ?: null,
            'name_en' => $validated['productNameEn'],
            'name_ar' => $validated['productNameAr'],
            'product_category_id' => $validated['productCategoryId'] ?: null,
            'image_url' => $validated['productImageUrl'] ?: null,
            'price_ex_vat' => $priceEx,
            'vat_rate' => $vatRate,
            'calories' => $validated['productCalories'] !== null && $validated['productCalories'] !== '' ? (int) $validated['productCalories'] : null,
            'is_active' => $validated['productActive'],
            'item_type' => $validated['productItemType'],
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'cost_per_unit')) {
            $payload['cost_per_unit'] = (! $hasModifiers && $validated['productCostInput'] !== null && $validated['productCostInput'] !== '')
                ? (float) $validated['productCostInput']
                : null;
        }

        if (ProductStorefrontVisibility::columnsExist()) {
            $payload['show_on_homepage'] = $validated['productShowOnHomepage'];
            $payload['show_on_menu'] = $validated['productShowOnMenu'];
        }

        if (CatalogI18n::columnsExist()) {
            $payload['name_bn'] = $validated['productNameBn'] ?: null;
            $payload['description_en'] = $validated['productDescriptionEn'] ?: null;
            $payload['description_ar'] = $validated['productDescriptionAr'] ?: null;
            $payload['description_bn'] = $validated['productDescriptionBn'] ?: null;
        }

        if ($this->editingProductId) {
            $product = $this->productQuery()->findOrFail($this->editingProductId);
            $product->update($payload);
            $product->modifiers()->sync($syncData);
            $this->toastSuccess(__('catalog.saved_product'));
        } else {
            $product = $this->productQuery()->create(array_merge(ProductStorefrontVisibility::defaultsForNewProduct(), $payload));
            $product->modifiers()->sync($syncData);
            $this->toastSuccess(__('catalog.created_product'));
        }

        $this->showProductForm = false;
        $this->resetProductForm();
    }

    public function deleteProduct(int $id): void
    {
        $this->authorizeCatalogWrite();
        $this->productQuery()->findOrFail($id)->delete();
        $this->toastSuccess(__('catalog.deleted_product'));
    }

    public function toggleProductShowOnHomepage(int $id): void
    {
        $this->authorizeCatalogWrite();
        if (! ProductStorefrontVisibility::columnsExist()) {
            return;
        }
        $product = $this->productQuery()->findOrFail($id);
        $product->update(['show_on_homepage' => ! $product->show_on_homepage]);
        $this->toastSuccess(__('catalog.saved_product'));
    }

    public function toggleProductShowOnMenu(int $id): void
    {
        $this->authorizeCatalogWrite();
        if (! ProductStorefrontVisibility::columnsExist()) {
            return;
        }
        $product = $this->productQuery()->findOrFail($id);
        $product->update(['show_on_menu' => ! $product->show_on_menu]);
        $this->toastSuccess(__('catalog.saved_product'));
    }

    public function removeProductImage(): void
    {
        $this->productImageUrl = '';
        $this->productImageUpload = null;
    }

    public function startModifier(?int $id = null): void
    {
        $this->authorizeCatalogWrite();
        $this->resetModifierForm();
        $this->showModifierForm = true;
        if ($id !== null) {
            $mod = $this->modifierQuery()->findOrFail($id);
            $this->editingModifierId = $mod->id;
            $this->modifierNameEn = $mod->name_en;
            $this->modifierNameAr = (string) $mod->name_ar;
            $this->modifierVatRate = (float) $mod->vat_rate;
            $this->modifierActive = (bool) $mod->is_active;
            $this->modifierPriceInput = $this->formatPriceForMode((float) $mod->price_ex_vat, $this->modifierVatRate);
        }
    }

    public function saveModifier(): void
    {
        $this->authorizeCatalogWrite();
        $validated = $this->validate([
            'modifierNameEn' => ['required', 'string', 'max:120'],
            'modifierNameAr' => ['nullable', 'string', 'max:120'],
            'modifierActive' => ['boolean'],
        ]);

        $payload = [
            'name_en' => $validated['modifierNameEn'],
            'name_ar' => $validated['modifierNameAr'] ?: null,
            'price_ex_vat' => 0,
            'vat_rate' => 15.0,
            'is_active' => $validated['modifierActive'],
        ];

        if ($this->editingModifierId) {
            $this->modifierQuery()->findOrFail($this->editingModifierId)->update($payload);
            $this->toastSuccess(__('catalog.saved_modifier'));
        } else {
            $this->modifierQuery()->create($payload);
            $this->toastSuccess(__('catalog.created_modifier'));
        }

        $this->showModifierForm = false;
        $this->resetModifierForm();
    }

    public function deleteModifier(int $id): void
    {
        $this->authorizeCatalogWrite();
        $this->modifierQuery()->findOrFail($id)->delete();
        $this->toastSuccess(__('catalog.deleted_modifier'));
    }

    public function openProductIngredients(int $productId): void
    {
        $this->authorizeCatalogWrite();
        if (! IngredientInventorySchema::productIngredientsReady()) {
            $this->toastError(__('inventory.error_missing_ingredient'));

            return;
        }

        $this->ingredientsProductId = $productId;
        $rows = ProductIngredient::query()
            ->where('product_id', $productId)
            ->get();
        $this->ingredientLines = $rows->map(fn (ProductIngredient $row) => [
            'ingredient_id' => $row->ingredient_id,
            'quantity_per_unit' => (string) $row->quantity_per_unit,
        ])->all() ?: [['ingredient_id' => '', 'quantity_per_unit' => '']];
        $this->showIngredientsModal = true;
    }

    public function addIngredientLine(): void
    {
        $this->ingredientLines[] = ['ingredient_id' => '', 'quantity_per_unit' => ''];
    }

    public function removeIngredientLine(int $index): void
    {
        unset($this->ingredientLines[$index]);
        $this->ingredientLines = array_values($this->ingredientLines);
    }

    public function quickCreateIngredient(): void
    {
        $this->authorizeCatalogWrite();
        if (! IngredientInventorySchema::ingredientsReady()) {
            return;
        }

        $this->validate([
            'quickIngredientNameEn' => ['required', 'string', 'max:160'],
            'quickIngredientUnit' => ['required', 'string', 'max:16'],
        ]);

        $ing = Ingredient::query()->create([
            'branch_id' => null,
            'name_en' => $this->quickIngredientNameEn,
            'unit' => $this->quickIngredientUnit,
            'quantity_on_hand' => 0,
            'reorder_level' => 0,
            'low_stock_threshold' => 0,
            'is_active' => true,
        ]);

        $this->ingredientLines[] = [
            'ingredient_id' => $ing->id,
            'quantity_per_unit' => '1',
        ];
        $this->quickIngredientNameEn = '';
        $this->toastSuccess(__('inventory.created'));
    }

    public function saveProductIngredients(): void
    {
        $this->authorizeCatalogWrite();
        if (! IngredientInventorySchema::productIngredientsReady()) {
            return;
        }

        $validated = $this->validate([
            'ingredientLines' => ['array'],
            'ingredientLines.*.ingredient_id' => ['required', 'integer'],
            'ingredientLines.*.quantity_per_unit' => ['required', 'numeric', 'gt:0'],
        ]);

        $productId = (int) $this->ingredientsProductId;
        $this->productQuery()->findOrFail($productId);

        ProductIngredient::query()->where('product_id', $productId)->delete();
        foreach ($validated['ingredientLines'] as $line) {
            ProductIngredient::query()->create([
                'product_id' => $productId,
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity_per_unit' => $line['quantity_per_unit'],
            ]);
        }

        $this->showIngredientsModal = false;
        $this->toastSuccess(__('inventory.saved'));
    }

    public function openGoogleMapsModal(\App\Services\GoogleMaps\GoogleBusinessProfileService $google): void
    {
        $this->authorizeCatalogWrite();
        $this->googleMapsError = null;
        $this->showGoogleMapsModal = true;
        $tenant = BusinessSetting::singleton();
        $this->selectedGoogleLocation = (string) ($google->selectedLocationName($tenant) ?? '');

        if ($google->isConnected($tenant)) {
            try {
                $this->googleLocations = $google->listLocations($tenant);
            } catch (\Throwable $e) {
                $this->googleMapsError = $e->getMessage();
                $this->googleLocations = [];
            }
        }
    }

    public function saveGoogleLocation(\App\Services\GoogleMaps\GoogleBusinessProfileService $google): void
    {
        $this->authorizeCatalogWrite();
        if ($this->selectedGoogleLocation === '') {
            return;
        }

        $title = $this->selectedGoogleLocation;
        foreach ($this->googleLocations as $loc) {
            if ($loc['location_name'] === $this->selectedGoogleLocation) {
                $title = $loc['title'];
                break;
            }
        }

        $google->selectLocation(BusinessSetting::singleton(), $this->selectedGoogleLocation, $title);
        $this->toastSuccess('Google Maps location saved.');
    }

    public function syncAllToGoogleMaps(\App\Services\GoogleMaps\GoogleBusinessProfileService $google): void
    {
        $this->authorizeCatalogWrite();
        $this->googleMapsError = null;

        try {
            $result = $google->syncMenu(BusinessSetting::singleton());
            $this->toastSuccess("Synced {$result['synced_count']} products to Google Maps.");
        } catch (\Throwable $e) {
            $this->googleMapsError = $e->getMessage();
            $this->toastError($e->getMessage());
        }
    }

    public function syncProductToGoogleMaps(int $productId, \App\Services\GoogleMaps\GoogleBusinessProfileService $google): void
    {
        $this->authorizeCatalogWrite();
        $this->googleMapsError = null;

        try {
            $google->syncMenu(BusinessSetting::singleton(), $productId);
            $this->toastSuccess('Product synced to Google Maps.');
        } catch (\Throwable $e) {
            $this->googleMapsError = $e->getMessage();
            $this->toastError($e->getMessage());
        }
    }

    public function disconnectGoogleMaps(\App\Services\GoogleMaps\GoogleBusinessProfileService $google): void
    {
        $this->authorizeCatalogWrite();
        $google->disconnect(BusinessSetting::singleton());
        $this->googleLocations = [];
        $this->selectedGoogleLocation = '';
        $this->showGoogleMapsModal = false;
        $this->toastSuccess('Google Maps disconnected.');
    }

    public function render(\App\Services\GoogleMaps\GoogleBusinessProfileService $google): View
    {
        $categories = $this->categoryQuery()->orderBy('sort_order')->orderBy('name_en')->get();
        $products = $this->productQuery()->with(['category', 'modifiers'])->orderBy('sort_order')->orderBy('name_en')->get();
        $modifiers = $this->modifierQuery()->orderBy('name_en')->get();
        $tenant = BusinessSetting::singleton();

        return view('livewire.catalog.menu-manager', [
            'categories' => $categories,
            'products' => $products,
            'modifiers' => $modifiers,
            'canWrite' => auth('tenant')->user()?->can('staff.manage') ?? false,
            'storefrontVisibilityReady' => ProductStorefrontVisibility::columnsExist(),
            'catalogI18nReady' => CatalogI18n::columnsExist(),
            'inventoryReady' => IngredientInventorySchema::productIngredientsReady(),
            'ingredientOptions' => IngredientInventorySchema::ingredientsReady()
                ? Ingredient::query()->orderBy('name_en')->get()
                : collect(),
            'googleMapsConfigured' => $google->isConfigured(),
            'googleMapsConnected' => $google->isConnected($tenant),
            'googleMapsLocationTitle' => $google->selectedLocationTitle($tenant),
            'googleMapsLastSyncedAt' => $google->lastSyncedAt($tenant),
            'googleMapsSyncedProducts' => $google->syncedProductsMap($tenant),
        ]);
    }

    private function authorizeCatalogWrite(): void
    {
        abort_unless(auth('tenant')->user()?->can('staff.manage'), 403);
    }

    private function formatPriceForMode(float $exVat, float $vatRate): string
    {
        $value = $this->priceMode === 'inc'
            ? VatPricing::incFromEx($exVat, $vatRate)
            : $exVat;

        return number_format($value, 2, '.', '');
    }

    private function categoryQuery()
    {
        return ProductCategory::query();
    }

    private function productQuery()
    {
        return Product::query();
    }

    private function modifierQuery()
    {
        return ProductModifier::query();
    }

    private function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->categoryNameEn = '';
        $this->categoryNameAr = '';
        $this->categoryNameBn = '';
        $this->categoryDescriptionEn = '';
        $this->categoryDescriptionAr = '';
        $this->categoryDescriptionBn = '';
        $this->categoryIconKey = 'cup';
        $this->categoryActive = true;
    }

    private function resetProductForm(): void
    {
        $this->editingProductId = null;
        $this->productSku = '';
        $this->productNameEn = '';
        $this->productNameAr = '';
        $this->productNameBn = '';
        $this->productDescriptionEn = '';
        $this->productDescriptionAr = '';
        $this->productDescriptionBn = '';
        $this->productCategoryId = null;
        $this->productImageUrl = '';
        $this->productImageUpload = null;
        $this->productPriceInput = '';
        $this->productCostInput = '';
        $this->productPriceIncVat = true;
        $this->productVatRate = 15.0;
        $this->productCalories = '';
        $this->productActive = true;
        $this->productShowOnHomepage = false;
        $this->productShowOnMenu = true;
        $this->productItemType = ProductItemType::Item->value;
        $this->productModifierIds = [];
        $this->productModifierPrices = [];
        $this->productModifierCosts = [];
    }

    private function resetModifierForm(): void
    {
        $this->editingModifierId = null;
        $this->modifierNameEn = '';
        $this->modifierNameAr = '';
        $this->modifierPriceInput = '';
        $this->modifierVatRate = 15.0;
        $this->modifierActive = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function liveValidationRules(): array
    {
        return [
            'categoryNameEn' => ['required', 'string', 'max:120'],
            'categoryNameAr' => ['nullable', 'string', 'max:120'],
            'productNameEn' => ['required', 'string', 'max:160'],
            'productNameAr' => ['required', 'string', 'max:160'],
            'productImageUrl' => ['nullable', 'string', 'max:255'],
            'productPriceInput' => ['required', 'numeric', 'min:0'],
            'productVatRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'productCalories' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'modifierNameEn' => ['required', 'string', 'max:160'],
            'modifierPriceInput' => ['required', 'numeric', 'min:0'],
            'modifierVatRate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
