<?php

use App\Business\BusinessContext;
use App\Livewire\Catalog\MenuManager;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductModifier;
use App\Models\StaffUser;
use App\Services\GoogleMaps\GoogleBusinessProfileService;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

afterEach(function (): void {
    Auth::guard('tenant')->logout();
});

beforeEach(function (): void {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')
        ->firstOrFail();
    BusinessContext::set($this->tenant);

    config([
        'google_maps.client_id' => 'test-google-client-id',
        'google_maps.client_secret' => 'test-google-client-secret',
    ]);
});

test('Google Maps OAuth redirect and callback store encrypted tokens and auto-select single location', function (): void {
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'ya29.test-access-token',
            'refresh_token' => '1//test-refresh-token',
            'expires_in' => 3600,
        ], 200),
        'https://mybusinessaccountmanagement.googleapis.com/v1/accounts' => Http::response([
            'accounts' => [
                ['name' => 'accounts/123456'],
            ],
        ], 200),
        'https://mybusinessbusinessinformation.googleapis.com/v1/accounts/123456/locations*' => Http::response([
            'locations' => [
                ['name' => 'locations/999', 'title' => 'Healthy Brew Riyadh', 'storeCode' => 'HB-01'],
            ],
        ], 200),
    ]);

    $redirect = $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.google-maps.connect'));

    $redirect->assertRedirect();
    expect($redirect->headers->get('Location'))->toContain('accounts.google.com/o/oauth2/v2/auth');

    $state = session('google_maps_oauth_state');
    expect($state)->not->toBeEmpty();

    $callback = $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.google-maps.callback', ['code' => 'auth-code-123', 'state' => $state]));

    $callback->assertRedirect(route('admin.catalog'));

    $service = app(GoogleBusinessProfileService::class);
    $fresh = BusinessSetting::singleton();

    expect($service->isConnected($fresh))->toBeTrue();
    expect($service->selectedLocationName($fresh))->toBe('accounts/123456/locations/999');
    expect($service->selectedLocationTitle($fresh))->toBe('Healthy Brew Riyadh');
});

test('MenuManager syncs all products and individual products with modifier prices and calories to Google Maps', function (): void {
    $service = app(GoogleBusinessProfileService::class);
    $service->storeTokens($this->tenant, [
        'access_token' => 'ya29.valid-token',
        'refresh_token' => '1//refresh',
        'expires_in' => 3600,
    ]);
    $service->selectLocation($this->tenant, 'accounts/123456/locations/999', 'Healthy Brew Riyadh');

    $cat = ProductCategory::query()->create(['name_en' => 'Cold Drinks', 'name_ar' => 'مشروبات باردة', 'is_active' => true]);
    $small = ProductModifier::query()->create(['name_en' => 'Small', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);
    $large = ProductModifier::query()->create(['name_en' => 'Large', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);

    $product = Product::query()->create([
        'product_category_id' => $cat->id,
        'name_en' => 'Ice Matcha',
        'name_ar' => 'آيس ماتشا',
        'price_ex_vat' => 10.4348,
        'vat_rate' => 15.0,
        'calories' => 280,
        'is_active' => true,
        'show_on_menu' => true,
    ]);
    $product->modifiers()->sync([
        $small->id => ['price_ex_vat' => 10.4348], // 12 SAR
        $large->id => ['price_ex_vat' => 15.6522], // 18 SAR
    ]);

    Http::fake([
        'https://mybusiness.googleapis.com/v4/accounts/123456/locations/999/foodMenus' => Http::response(['status' => 'ok'], 200),
    ]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->assertSee('Sync All to Google Maps')
        ->call('syncAllToGoogleMaps')
        ->call('syncProductToGoogleMaps', $product->id)
        ->call('disconnectGoogleMaps');

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/foodMenus')) {
            return false;
        }
        $body = $request->data();
        $json = json_encode($body);

        return str_contains($json, 'Ice Matcha')
            && str_contains($json, '"lowerAmount":280')
            && str_contains($json, '"currencyCode":"SAR"')
            && str_contains($json, '"units":"12"')
            && str_contains($json, '"units":"18"');
    });

    expect($service->isConnected(BusinessSetting::singleton()))->toBeFalse();
});
