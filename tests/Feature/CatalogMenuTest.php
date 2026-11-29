<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\BusinessSetting;
use App\Models\StaffUser;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use App\Livewire\Catalog\MenuManager;

afterEach(function () {
    Auth::guard('tenant')->logout();
});

beforeEach(function () {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')->firstOrFail();
    $this->cashier = StaffUser::query()
        ->where('email', 'cashier@fancy-coffee.test')->firstOrFail();
    \App\Business\BusinessContext::set($this->tenant);
});

it('lets owner manage catalog products with inc vat entry', function () {
    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->set('priceMode', 'inc')
        ->call('startProduct')
        ->set('productNameEn', 'Test Mocha')
        ->set('productNameAr', 'موكا تجريبي')
        ->set('productPriceInput', '23.00')
        ->set('productVatRate', 15)
        ->call('saveProduct');

    $product = Product::query()
        ->where('name_en', 'Test Mocha')
        ->first();

    expect($product)->not->toBeNull()
        ->and((float) $product->price_ex_vat)->toBe(20.0);

    if (\App\Support\Catalog\ProductStorefrontVisibility::columnsExist()) {
        expect($product->show_on_menu)->toBeTrue()
            ->and($product->show_on_homepage)->toBeFalse();
    }
});

it('forbids cashier from catalog route', function () {
    expect($this->cashier->can('inventory.manage'))->toBeFalse();
});

it('creates categories via livewire', function () {
    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startCategory')
        ->set('categoryNameEn', 'Pastries')
        ->call('saveCategory');

    expect(ProductCategory::query()
        ->where('name_en', 'Pastries')
        ->exists())->toBeTrue();
});

it('toggles product homepage and menu visibility switches', function () {
    $product = Product::query()->firstOrFail();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('toggleProductShowOnHomepage', $product->id);

    expect($product->fresh()->show_on_homepage)->toBeTrue();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('toggleProductShowOnMenu', $product->id);

    expect($product->fresh()->show_on_menu)->toBeFalse();
});

it('opens and closes ingredients modal with close button state', function () {
    $product = Product::query()->firstOrFail();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->assertSet('showIngredientsModal', false)
        ->call('openProductIngredients', $product->id)
        ->assertSet('showIngredientsModal', true)
        ->assertSeeHtml('data-testid="close-ingredients-modal"')
        ->set('showIngredientsModal', false)
        ->assertSet('showIngredientsModal', false);
});

it('supports uploading and removing product images in catalog modal', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $file = \Illuminate\Http\UploadedFile::fake()->image('latte-art.webp', 600, 600);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startProduct')
        ->set('productNameEn', 'Caramel Macchiato')
        ->set('productNameAr', 'كراميل ماكياتو')
        ->set('productPriceInput', '25.00')
        ->set('productImageUpload', $file)
        ->call('saveProduct');

    $product = Product::query()->where('name_en', 'Caramel Macchiato')->firstOrFail();
    expect($product->image_url)->toStartWith('images/products/');

    // Test removing image
    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startProduct', $product->id)
        ->assertSet('productImageUrl', $product->image_url)
        ->call('removeProductImage')
        ->assertSet('productImageUrl', null)
        ->call('saveProduct');

    expect($product->fresh()->image_url)->toBeNull();
});
