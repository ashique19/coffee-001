<?php

namespace Database\Seeders;

use App\Enums\ProductItemType;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\VatPricing;
use Illuminate\Database\Seeder;

class HealthyBrewMenuSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'key' => 'cold_drinks',
                'name_en' => 'Cold Drinks',
                'name_ar' => 'مشروبات باردة',
                'icon_key' => 'ice',
                'sort_order' => 1,
                'items' => [
                    ['sku' => 'HB-CD-01', 'name_en' => 'Ice Coffee Day', 'name_ar' => 'آيس كوفي داي', 'calories' => 0, 'price_inc' => 6, 'image' => 'images/menu/iced-latte.webp', 'featured' => true],
                    ['sku' => 'HB-CD-02', 'name_en' => 'Ice Coffee Day L', 'name_ar' => 'آيس كوفي داي كبير', 'calories' => 0, 'price_inc' => 9, 'image' => 'images/menu/iced-latte.webp', 'featured' => false],
                    ['sku' => 'HB-CD-03', 'name_en' => 'Ice V-60', 'name_ar' => 'آيس V60', 'calories' => 0, 'price_inc' => 11, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-CD-04', 'name_en' => 'Ice V-60 L', 'name_ar' => 'آيس V60 كبير', 'calories' => 0, 'price_inc' => 14, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-CD-05', 'name_en' => 'Ice Special V-60', 'name_ar' => 'سبشل V60 آيس', 'calories' => 0, 'price_inc' => 14, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-CD-06', 'name_en' => 'Ice Tea Peche', 'name_ar' => 'آيس تي خوخ', 'calories' => 60, 'price_inc' => 10, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                    ['sku' => 'HB-CD-07', 'name_en' => 'Karkade', 'name_ar' => 'كركديه', 'calories' => 20, 'price_inc' => 7, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                    ['sku' => 'HB-CD-08', 'name_en' => 'Karkade L', 'name_ar' => 'كركديه كبير', 'calories' => 20, 'price_inc' => 10, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                    ['sku' => 'HB-CD-09', 'name_en' => 'Ice Spanish Latte', 'name_ar' => 'آيس سبانيش لاتيه', 'calories' => 250, 'price_inc' => 15, 'image' => 'images/menu/spanish-latte.webp', 'featured' => true],
                    ['sku' => 'HB-CD-10', 'name_en' => 'Ice Latte', 'name_ar' => 'آيس لاتيه', 'calories' => 120, 'price_inc' => 14, 'image' => 'images/menu/iced-latte.webp', 'featured' => false],
                    ['sku' => 'HB-CD-11', 'name_en' => 'Ice Matcha', 'name_ar' => 'آيس ماتشا', 'calories' => 280, 'price_inc' => 18, 'image' => 'images/menu/ice-matcha.jpg', 'featured' => true],
                    ['sku' => 'HB-CD-12', 'name_en' => 'Protein Milk Shake', 'name_ar' => 'بروتين ميلك شيك', 'calories' => 300, 'price_inc' => 25, 'image' => 'images/menu/iced-latte.webp', 'featured' => false],
                    ['sku' => 'HB-CD-13', 'name_en' => 'Ice Shaken', 'name_ar' => 'آيس شيكن', 'calories' => 28, 'price_inc' => 20, 'image' => 'images/menu/iced-latte.webp', 'featured' => false],
                    ['sku' => 'HB-CD-14', 'name_en' => 'Lemon & Mint Juice', 'name_ar' => 'عصير ليمون ونعناع', 'calories' => 160, 'price_inc' => 18, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                    ['sku' => 'HB-CD-15', 'name_en' => 'Mojito 7up', 'name_ar' => 'موهيتو سفن أب', 'calories' => 160, 'price_inc' => 11, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                    ['sku' => 'HB-CD-16', 'name_en' => 'Mojito Code Red', 'name_ar' => 'موهيتو كود ريد', 'calories' => 130, 'price_inc' => 13, 'image' => 'images/menu/mojito.jpg', 'featured' => false],
                ],
            ],
            [
                'key' => 'hot_drinks',
                'name_en' => 'Hot Drinks',
                'name_ar' => 'مشروبات ساخنة',
                'icon_key' => 'cup',
                'sort_order' => 2,
                'items' => [
                    ['sku' => 'HB-HD-01', 'name_en' => 'Coffee Day', 'name_ar' => 'كوفي داي', 'calories' => null, 'price_inc' => 6, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-HD-02', 'name_en' => 'Coffee Day L', 'name_ar' => 'كوفي داي كبير', 'calories' => null, 'price_inc' => 9, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-HD-03', 'name_en' => 'V-60', 'name_ar' => 'في 60', 'calories' => null, 'price_inc' => 11, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-HD-04', 'name_en' => 'Special V-60', 'name_ar' => 'في 60 سبشل', 'calories' => null, 'price_inc' => 14, 'image' => 'images/menu/americano.webp', 'featured' => false],
                    ['sku' => 'HB-HD-05', 'name_en' => 'Espresso', 'name_ar' => 'إسبريسو', 'calories' => null, 'price_inc' => 8, 'image' => 'images/menu/espresso.webp', 'featured' => false],
                    ['sku' => 'HB-HD-06', 'name_en' => 'Cortado', 'name_ar' => 'كورتادو', 'calories' => 29, 'price_inc' => 10, 'image' => 'images/menu/flat-white.webp', 'featured' => false],
                    ['sku' => 'HB-HD-07', 'name_en' => 'Flat White', 'name_ar' => 'فلات وايت', 'calories' => 87, 'price_inc' => 13, 'image' => 'images/menu/flat-white.webp', 'featured' => true],
                    ['sku' => 'HB-HD-08', 'name_en' => 'Latte', 'name_ar' => 'لاتيه', 'calories' => 86, 'price_inc' => 12, 'image' => 'images/menu/latte.webp', 'featured' => true],
                    ['sku' => 'HB-HD-09', 'name_en' => 'Cappuccino', 'name_ar' => 'كابتشينو', 'calories' => 98, 'price_inc' => 13, 'image' => 'images/menu/cappuccino.webp', 'featured' => false],
                    ['sku' => 'HB-HD-10', 'name_en' => 'Spanish Latte', 'name_ar' => 'سبانيش لاتيه', 'calories' => 163, 'price_inc' => 15, 'image' => 'images/menu/spanish-latte.webp', 'featured' => false],
                    ['sku' => 'HB-HD-11', 'name_en' => 'Turkish', 'name_ar' => 'تركي', 'calories' => null, 'price_inc' => 10, 'image' => 'images/menu/saudi-coffee.webp', 'featured' => false],
                    ['sku' => 'HB-HD-12', 'name_en' => 'Hot Chocolate', 'name_ar' => 'هوت شوكليت', 'calories' => 290, 'price_inc' => 12, 'image' => 'images/menu/latte.webp', 'featured' => false],
                    ['sku' => 'HB-HD-13', 'name_en' => 'Karak', 'name_ar' => 'كرك', 'calories' => 70, 'price_inc' => 6, 'image' => 'images/menu/saudi-coffee.webp', 'featured' => false],
                    ['sku' => 'HB-HD-14', 'name_en' => 'Red Tea Mint', 'name_ar' => 'شاي أحمر بالنعناع', 'calories' => null, 'price_inc' => 3, 'image' => 'images/menu/saudi-coffee.webp', 'featured' => false],
                    ['sku' => 'HB-HD-15', 'name_en' => 'Green Tea', 'name_ar' => 'شاي أخضر', 'calories' => null, 'price_inc' => 5, 'image' => 'images/menu/saudi-coffee.webp', 'featured' => false],
                ],
            ],
            [
                'key' => 'healthy_items',
                'name_en' => 'Healthy Items',
                'name_ar' => 'أصناف صحية',
                'icon_key' => 'leaf',
                'sort_order' => 3,
                'items' => [
                    ['sku' => 'HB-HI-01', 'name_en' => 'Fresh Small Sandwich', 'name_ar' => 'ساندويتش طازج صغير', 'calories' => null, 'price_inc' => 6, 'image' => 'images/menu/fresh-sandwich.jpg', 'featured' => true],
                ],
            ],
            [
                'key' => 'cakes_desserts',
                'name_en' => 'Cakes & Desserts',
                'name_ar' => 'الكيك والحلويات',
                'icon_key' => 'cake',
                'sort_order' => 4,
                'items' => [
                    ['sku' => 'HB-CK-01', 'name_en' => 'English Cake', 'name_ar' => 'كيكة إنجليزية', 'calories' => 401, 'price_inc' => 6, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-02', 'name_en' => 'Muffin', 'name_ar' => 'مافن', 'calories' => null, 'price_inc' => 8, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-03', 'name_en' => 'Magloba', 'name_ar' => 'مقلوبة', 'calories' => 160, 'price_inc' => 18, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-04', 'name_en' => 'Chocolate Pudding', 'name_ar' => 'بودينغ الشوكولاتة', 'calories' => 250, 'price_inc' => 17, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-05', 'name_en' => 'Date Cake', 'name_ar' => 'كيكة التمر', 'calories' => null, 'price_inc' => 15, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-06', 'name_en' => 'Croissant', 'name_ar' => 'كرواسون', 'calories' => null, 'price_inc' => 7, 'image' => 'images/menu/croissant.webp', 'featured' => false],
                    ['sku' => 'HB-CK-07', 'name_en' => 'Fresh Lemon Cake', 'name_ar' => 'كيكة الليمون', 'calories' => null, 'price_inc' => 8, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-08', 'name_en' => 'Fresh Carrot Cake', 'name_ar' => 'كيكة الجزر', 'calories' => null, 'price_inc' => 25, 'image' => 'images/menu/cake-slice.webp', 'featured' => false],
                    ['sku' => 'HB-CK-09', 'name_en' => 'Fresh Nutella Cake', 'name_ar' => 'كيكة النوتيلا', 'calories' => 180, 'price_inc' => 24, 'image' => 'images/menu/cake-slice.webp', 'featured' => true],
                    ['sku' => 'HB-CK-10', 'name_en' => 'Mini Cookies', 'name_ar' => 'كوكيز ميني', 'calories' => 80, 'price_inc' => 2, 'image' => 'images/menu/croissant.webp', 'featured' => false],
                    ['sku' => 'HB-CK-11', 'name_en' => 'Kinder Cookies', 'name_ar' => 'كوكيز كيندر', 'calories' => 180, 'price_inc' => 9, 'image' => 'images/menu/croissant.webp', 'featured' => false],
                ],
            ],
        ];

        $vatRate = 15.0;

        foreach ($categories as $catData) {
            $category = ProductCategory::query()->updateOrCreate(
                ['name_en' => $catData['name_en']],
                [
                    'name_ar' => $catData['name_ar'],
                    'icon_key' => $catData['icon_key'],
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($catData['items'] as $idx => $item) {
                Product::query()->updateOrCreate(
                    ['sku' => $item['sku']],
                    [
                        'product_category_id' => $category->id,
                        'item_type' => ProductItemType::Item->value,
                        'name_en' => $item['name_en'],
                        'name_ar' => $item['name_ar'],
                        'image_url' => $item['image'],
                        'price_ex_vat' => VatPricing::exFromInc((float) $item['price_inc'], $vatRate),
                        'vat_rate' => $vatRate,
                        'calories' => $item['calories'],
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                        'show_on_homepage' => $item['featured'],
                        'show_on_menu' => true,
                    ]
                );
            }
        }
    }
}
