<?php

namespace App\Services\GoogleMaps;

use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Catalog\ProductStorefrontVisibility;
use App\Support\VatPricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GoogleBusinessProfileService
{
    public function isConfigured(): bool
    {
        return filled(config('google_maps.client_id'))
            && filled(config('google_maps.client_secret'));
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('google_maps.redirect_uri', ''));

        return $configured !== '' ? $configured : route('admin.google-maps.callback');
    }

    public function isConnected(BusinessSetting $tenant): bool
    {
        $enc = data_get($tenant->settings, 'google_maps.refresh_token_encrypted')
            ?? data_get($tenant->settings, 'google_maps.access_token_encrypted');

        return is_string($enc) && $enc !== '';
    }

    public function selectedLocationName(BusinessSetting $tenant): ?string
    {
        $val = data_get($tenant->settings, 'google_maps.location_name');

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function selectedLocationTitle(BusinessSetting $tenant): ?string
    {
        $val = data_get($tenant->settings, 'google_maps.location_title');

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function lastSyncedAt(BusinessSetting $tenant): ?string
    {
        $val = data_get($tenant->settings, 'google_maps.last_synced_at');

        return is_string($val) && $val !== '' ? $val : null;
    }

    /**
     * @return array<int|string, string>
     */
    public function syncedProductsMap(BusinessSetting $tenant): array
    {
        $map = data_get($tenant->settings, 'google_maps.synced_products', []);

        return is_array($map) ? $map : [];
    }

    public function authorizationUrl(string $state): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google Maps OAuth credentials are not configured in .env (GOOGLE_MAPS_CLIENT_ID / GOOGLE_MAPS_CLIENT_SECRET).');
        }

        $query = http_build_query([
            'client_id' => config('google_maps.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', (array) config('google_maps.scopes')),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    /**
     * @return array{access_token: string, refresh_token: ?string, expires_in: int}
     */
    public function exchangeCodeForTokens(string $code): array
    {
        $response = Http::timeout((int) config('google_maps.timeout_seconds', 30))
            ->asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('google_maps.client_id'),
                'client_secret' => config('google_maps.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $response->successful()) {
            $err = $response->json('error_description') ?? $response->json('error') ?? 'Failed to exchange Google OAuth code.';
            throw new RuntimeException((string) $err);
        }

        return [
            'access_token' => (string) $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token') ? (string) $response->json('refresh_token') : null,
            'expires_in' => (int) ($response->json('expires_in') ?? 3600),
        ];
    }

    /**
     * @param  array{access_token: string, refresh_token: ?string, expires_in: int}  $tokens
     */
    public function storeTokens(BusinessSetting $tenant, array $tokens): void
    {
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        data_set($settings, 'google_maps.access_token_encrypted', Crypt::encryptString($tokens['access_token']));
        if (! empty($tokens['refresh_token'])) {
            data_set($settings, 'google_maps.refresh_token_encrypted', Crypt::encryptString($tokens['refresh_token']));
        }
        data_set($settings, 'google_maps.expires_at', now()->addSeconds(max(60, $tokens['expires_in'] - 60))->toIso8601String());
        data_set($settings, 'google_maps.connected_at', now()->toIso8601String());

        $tenant->forceFill(['settings' => $settings])->save();
    }

    public function getValidAccessToken(BusinessSetting $tenant): string
    {
        $expiresAt = data_get($tenant->settings, 'google_maps.expires_at');
        $encAccess = data_get($tenant->settings, 'google_maps.access_token_encrypted');

        if (is_string($encAccess) && $encAccess !== '' && is_string($expiresAt) && now()->lt($expiresAt)) {
            return Crypt::decryptString($encAccess);
        }

        $encRefresh = data_get($tenant->settings, 'google_maps.refresh_token_encrypted');
        if (! is_string($encRefresh) || $encRefresh === '') {
            if (is_string($encAccess) && $encAccess !== '') {
                return Crypt::decryptString($encAccess);
            }

            throw new RuntimeException('Google Maps is not connected. Please connect your Google account first.');
        }

        $refreshToken = Crypt::decryptString($encRefresh);
        $response = Http::timeout((int) config('google_maps.timeout_seconds', 30))
            ->asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('google_maps.client_id'),
                'client_secret' => config('google_maps.client_secret'),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Google Maps session expired. Please reconnect your Google account.');
        }

        $newAccess = (string) $response->json('access_token');
        $this->storeTokens($tenant, [
            'access_token' => $newAccess,
            'refresh_token' => null,
            'expires_in' => (int) ($response->json('expires_in') ?? 3600),
        ]);

        return $newAccess;
    }

    /**
     * @return list<array{account_name: string, location_name: string, title: string, store_code: ?string}>
     */
    public function listLocations(BusinessSetting $tenant): array
    {
        $token = $this->getValidAccessToken($tenant);
        $timeout = (int) config('google_maps.timeout_seconds', 30);

        $accountsRes = Http::timeout($timeout)
            ->withToken($token)
            ->acceptJson()
            ->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts');

        if (! $accountsRes->successful()) {
            $msg = $accountsRes->json('error.message') ?? 'Could not fetch Google Business accounts.';
            throw new RuntimeException((string) $msg);
        }

        $accounts = (array) ($accountsRes->json('accounts') ?? []);
        $locations = [];

        foreach ($accounts as $account) {
            $accountName = (string) ($account['name'] ?? '');
            if ($accountName === '') {
                continue;
            }

            $locRes = Http::timeout($timeout)
                ->withToken($token)
                ->acceptJson()
                ->get("https://mybusinessbusinessinformation.googleapis.com/v1/{$accountName}/locations", [
                    'readMask' => 'name,title,storeCode',
                ]);

            if (! $locRes->successful()) {
                continue;
            }

            foreach ((array) ($locRes->json('locations') ?? []) as $loc) {
                $locName = (string) ($loc['name'] ?? '');
                if ($locName === '') {
                    continue;
                }

                // Combine account + location resource name for v4 Food Menus API
                $fullResource = str_starts_with($locName, 'accounts/')
                    ? $locName
                    : $accountName.'/'.ltrim($locName, '/');

                $locations[] = [
                    'account_name' => $accountName,
                    'location_name' => $fullResource,
                    'title' => (string) ($loc['title'] ?? $locName),
                    'store_code' => isset($loc['storeCode']) ? (string) $loc['storeCode'] : null,
                ];
            }
        }

        return $locations;
    }

    public function selectLocation(BusinessSetting $tenant, string $locationName, string $locationTitle): void
    {
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        data_set($settings, 'google_maps.location_name', $locationName);
        data_set($settings, 'google_maps.location_title', $locationTitle);
        $tenant->forceFill(['settings' => $settings])->save();
    }

    public function disconnect(BusinessSetting $tenant): void
    {
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        unset($settings['google_maps']);
        $tenant->forceFill(['settings' => $settings])->save();
    }

    /**
     * Build Google Business Profile Food Menus API v4 payload.
     *
     * @param  Collection<int, ProductCategory>  $categories
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>
     */
    public function buildFoodMenusPayload(Collection $categories, Collection $products): array
    {
        $byCategory = $products->groupBy(fn (Product $p) => (int) ($p->product_category_id ?? 0));
        $sections = [];

        foreach ($categories as $cat) {
            $catProducts = $byCategory->get($cat->id, collect());
            if ($catProducts->isEmpty()) {
                continue;
            }

            $sections[] = [
                'labels' => [
                    [
                        'displayName' => $cat->name_en,
                        'languageCode' => 'en',
                    ],
                ],
                'items' => $catProducts->map(fn (Product $p) => $this->mapProductToFoodMenuItem($p))->values()->all(),
            ];
        }

        $uncategorized = $byCategory->get(0, collect());
        if ($uncategorized->isNotEmpty()) {
            $sections[] = [
                'labels' => [
                    [
                        'displayName' => 'Other Items',
                        'languageCode' => 'en',
                    ],
                ],
                'items' => $uncategorized->map(fn (Product $p) => $this->mapProductToFoodMenuItem($p))->values()->all(),
            ];
        }

        return [
            'menus' => [
                [
                    'labels' => [
                        [
                            'displayName' => 'Menu',
                            'languageCode' => 'en',
                        ],
                    ],
                    'sections' => $sections,
                ],
            ],
        ];
    }

    /**
     * Sync all active menu products (or a specific product within the menu) to Google Business Profile.
     *
     * @return array{synced_count: int, synced_at: string}
     */
    public function syncMenu(BusinessSetting $tenant, ?int $onlyProductId = null): array
    {
        $locationName = $this->selectedLocationName($tenant);
        if ($locationName === null) {
            throw new RuntimeException('Please select a Google Business Profile location before syncing.');
        }

        $token = $this->getValidAccessToken($tenant);
        $hasVisibility = ProductStorefrontVisibility::columnsExist();

        $categories = ProductCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        $productQuery = Product::query()
            ->with('modifiers')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en');

        if ($hasVisibility) {
            $productQuery->where('show_on_menu', true);
        }

        $products = $productQuery->get();
        if ($onlyProductId !== null && ! $products->contains('id', $onlyProductId)) {
            $single = Product::query()->with('modifiers')->find($onlyProductId);
            if ($single !== null) {
                $products->push($single);
            }
        }

        $payload = $this->buildFoodMenusPayload($categories, $products);

        $response = Http::timeout((int) config('google_maps.timeout_seconds', 30))
            ->withToken($token)
            ->acceptJson()
            ->patch("https://mybusiness.googleapis.com/v4/{$locationName}/foodMenus", $payload);

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? 'Google Business Profile menu sync failed (HTTP '.$response->status().').';
            throw new RuntimeException((string) $msg);
        }

        $syncedAt = now()->toIso8601String();
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        data_set($settings, 'google_maps.last_synced_at', $syncedAt);

        $syncedMap = is_array(data_get($settings, 'google_maps.synced_products'))
            ? data_get($settings, 'google_maps.synced_products')
            : [];

        foreach ($products as $p) {
            $syncedMap[(string) $p->id] = $syncedAt;
        }
        data_set($settings, 'google_maps.synced_products', $syncedMap);

        $tenant->forceFill(['settings' => $settings])->save();

        return [
            'synced_count' => $products->count(),
            'synced_at' => $syncedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapProductToFoodMenuItem(Product $product): array
    {
        $vatRate = (float) $product->vat_rate;
        $pricedModifiers = $product->modifiers
            ->filter(fn ($m) => $m->pivot?->price_ex_vat !== null);

        $attributes = [];
        if ($product->calories !== null && $product->calories > 0) {
            $attributes['calories'] = [
                'lowerAmount' => (int) $product->calories,
                'unit' => 'CALORIE',
            ];
        }

        if ($pricedModifiers->isNotEmpty()) {
            $options = $pricedModifiers->map(function ($mod) use ($vatRate, $attributes): array {
                $inc = VatPricing::incFromEx((float) $mod->pivot->price_ex_vat, $vatRate);
                $opt = [
                    'labels' => [
                        [
                            'displayName' => (string) $mod->name_en,
                            'languageCode' => 'en',
                        ],
                    ],
                    'attributes' => array_merge($attributes, [
                        'price' => $this->toGoogleMoney($inc),
                    ]),
                ];

                return $opt;
            })->values()->all();

            return [
                'labels' => [
                    [
                        'displayName' => $product->name_en,
                        'languageCode' => 'en',
                    ],
                ],
                'options' => $options,
            ];
        }

        $priceInc = VatPricing::incFromEx((float) $product->price_ex_vat, $vatRate);

        return [
            'labels' => [
                [
                    'displayName' => $product->name_en,
                    'languageCode' => 'en',
                ],
            ],
            'attributes' => array_merge($attributes, [
                'price' => $this->toGoogleMoney($priceInc),
            ]),
        ];
    }

    /**
     * @return array{currencyCode: string, units: string, nanos: int}
     */
    private function toGoogleMoney(float $amount): array
    {
        $units = (int) floor($amount);
        $nanos = (int) round(($amount - $units) * 1_000_000_000);

        return [
            'currencyCode' => 'SAR',
            'units' => (string) $units,
            'nanos' => $nanos,
        ];
    }
}
