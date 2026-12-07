<?php

namespace App\Http\Controllers\Storefront;

use App\Business\BusinessContext;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Catalog\ProductStorefrontVisibility;
use App\Support\Invoicing\PrintQrPng;
use App\Support\VatPricing;
use Illuminate\Contracts\View\View;

class PublicMenuDesignController extends Controller
{
    public function __invoke(): View
    {
        $tenant = BusinessContext::get() ?? BusinessSetting::query()->find(1);
        $hasVisibility = ProductStorefrontVisibility::columnsExist();

        $categories = ProductCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->with(['products' => function ($query) use ($hasVisibility): void {
                $query->where('is_active', true);
                if ($hasVisibility) {
                    $query->where('show_on_menu', true);
                }
                $query->with('modifiers')->orderBy('sort_order')->orderBy('name_en');
            }])
            ->get()
            ->filter(fn (ProductCategory $cat) => $cat->products->isNotEmpty())
            ->values();

        $uncategorizedQuery = Product::query()
            ->whereNull('product_category_id')
            ->where('is_active', true)
            ->with('modifiers');

        if ($hasVisibility) {
            $uncategorizedQuery->where('show_on_menu', true);
        }

        $uncategorized = $uncategorizedQuery
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        $sections = $categories->map(function (ProductCategory $cat): array {
            $heroImage = $cat->products->first(fn (Product $p) => filled($p->image_url))?->image_url;

            return [
                'name_en' => $cat->name_en,
                'name_ar' => $cat->name_ar,
                'hero_image' => $heroImage,
                'items' => $cat->products->map(fn (Product $p) => $this->formatItem($p))->all(),
            ];
        })->all();

        if ($uncategorized->isNotEmpty()) {
            $sections[] = [
                'name_en' => __('catalog.uncategorized_en'),
                'name_ar' => __('catalog.uncategorized_ar'),
                'hero_image' => $uncategorized->first(fn (Product $p) => filled($p->image_url))?->image_url,
                'items' => $uncategorized->map(fn (Product $p) => $this->formatItem($p))->all(),
            ];
        }

        $menuUrl = route('cafe.menu.design');
        $qrDataUri = PrintQrPng::dataUri($menuUrl);

        $brandNameEn = $tenant?->name_en ?: $tenant?->name ?: config('app.name');
        $brandNameAr = $tenant?->name_ar ?: '';
        $logoUrl = $tenant ? data_get($tenant->settings, 'theme.logo_url') : null;
        $taglineAr = $tenant ? data_get($tenant->settings, 'storefront.tagline_ar') : null;

        return view('storefront.public-menu-design', [
            'brandNameEn' => $brandNameEn,
            'brandNameAr' => $brandNameAr,
            'logoUrl' => $logoUrl,
            'taglineAr' => $taglineAr,
            'sections' => $sections,
            'menuUrl' => $menuUrl,
            'qrDataUri' => $qrDataUri,
        ]);
    }

    /**
     * @return array{
     *     name_en: string,
     *     name_ar: ?string,
     *     calories: ?int,
     *     price_en: string,
     *     price_ar: string,
     *     modifiers: list<array{name_en: string, name_ar: ?string, price_en: string, price_ar: string}>
     * }
     */
    private function formatItem(Product $product): array
    {
        $vatRate = (float) $product->vat_rate;
        $formatNum = static fn (float $p): string => fmod($p, 1.0) === 0.0
            ? number_format($p, 0, '.', '')
            : number_format($p, 2, '.', '');
        $toArabic = static fn (string $s): string => strtr($s, [
            '0' => '٠',
            '1' => '١',
            '2' => '٢',
            '3' => '٣',
            '4' => '٤',
            '5' => '٥',
            '6' => '٦',
            '7' => '٧',
            '8' => '٨',
            '9' => '٩',
            '.' => '٫',
        ]);

        $modifierRows = $product->modifiers
            ->filter(fn ($m) => $m->pivot?->price_ex_vat !== null)
            ->map(function ($m) use ($vatRate, $formatNum, $toArabic): array {
                $inc = VatPricing::incFromEx((float) $m->pivot->price_ex_vat, $vatRate);
                $num = $formatNum($inc);

                return [
                    'sort_price' => $inc,
                    'name_en' => (string) $m->name_en,
                    'name_ar' => $m->name_ar ? (string) $m->name_ar : null,
                    'price_en' => $num.' SR',
                    'price_ar' => $toArabic($num).' ر.س',
                ];
            })
            ->sortBy('sort_price')
            ->values();

        $prices = $modifierRows->isNotEmpty()
            ? $modifierRows->pluck('sort_price')->unique()->values()->all()
            : [VatPricing::incFromEx((float) $product->price_ex_vat, $vatRate)];

        $formatted = implode('/', array_map($formatNum, $prices));

        return [
            'name_en' => $product->name_en,
            'name_ar' => $product->name_ar,
            'calories' => $product->calories,
            'price_en' => $formatted.' SR',
            'price_ar' => $toArabic($formatted).' ر.س',
            'modifiers' => $modifierRows->map(fn (array $row) => [
                'name_en' => $row['name_en'],
                'name_ar' => $row['name_ar'],
                'price_en' => $row['price_en'],
                'price_ar' => $row['price_ar'],
            ])->all(),
        ];
    }
}
