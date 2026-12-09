<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

final class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'slug' => 'elektronik'],
            ['name' => 'Perlengkapan Kerja', 'slug' => 'perlengkapan-kerja'],
            ['name' => 'Rumah & Dapur', 'slug' => 'rumah-dapur'],
            ['name' => 'Gaya Hidup', 'slug' => 'gaya-hidup'],
        ];

        $categoryIds = [];

        foreach ($categories as $categoryData) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                ['name' => $categoryData['name']]
            );
            $categoryIds[$categoryData['slug']] = $category->id;
        }

        $products = [
            [
                'category_slug' => 'elektronik',
                'name' => 'Headphone Nirkabel Studio',
                'description' => 'Headphone over-ear dengan peredam bising aktif dan bantalan busa memori yang nyaman untuk bekerja seharian.',
                'price' => 1450000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/mobile-accessories/apple-airpods-max-silver/1.webp',
                'stock' => 12,
            ],
            [
                'category_slug' => 'elektronik',
                'name' => 'Earphone Nirkabel Flex',
                'description' => 'Earphone ringan dengan kabel leher magnetik, daya tahan baterai 12 jam, dan pengisian cepat USB-C.',
                'price' => 680000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/mobile-accessories/beats-flex-wireless-earphones/1.webp',
                'stock' => 2,
            ],
            [
                'category_slug' => 'elektronik',
                'name' => 'Speaker Pintar Mini',
                'description' => 'Speaker ringkas bersuara 360 derajat dengan mikrofon sensitif dan balutan kain akustik minimalis.',
                'price' => 1190000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/mobile-accessories/apple-homepod-mini-cosmic-grey/1.webp',
                'stock' => 8,
            ],
            [
                'category_slug' => 'perlengkapan-kerja',
                'name' => 'Lampu Meja Minimalis',
                'description' => 'Lampu meja hangat dengan kap kain lembut dan sakelar sentuh tiga tingkat kecerahan.',
                'price' => 345000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
                'stock' => 15,
            ],
            [
                'category_slug' => 'perlengkapan-kerja',
                'name' => 'Laptop Pro 14 Inci',
                'description' => 'Laptop tipis berlayar tajam dengan bodi aluminium solid untuk produktivitas desain dan pengembangan perangkat lunak.',
                'price' => 18500000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/laptops/apple-macbook-pro-14-inch-space-grey/1.webp',
                'stock' => 5,
            ],
            [
                'category_slug' => 'perlengkapan-kerja',
                'name' => 'Pengisi Daya Nirkabel',
                'description' => 'Alas pengisian daya nirkabel multi-perangkat dengan permukaan anti-selip dan proteksi panas berlebih.',
                'price' => 425000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/mobile-accessories/apple-airpower-wireless-charger/1.webp',
                'stock' => 0,
            ],
            [
                'category_slug' => 'rumah-dapur',
                'name' => 'Cangkir Aluminium Hitam',
                'description' => 'Cangkir dinding ganda berbahan aluminium anodisasi yang menjaga suhu minuman hangat lebih lama.',
                'price' => 125000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/kitchen-accessories/black-aluminium-cup/1.webp',
                'stock' => 28,
            ],
            [
                'category_slug' => 'rumah-dapur',
                'name' => 'Talenan Kayu Minimalis',
                'description' => 'Talenan kayu solid tebal dengan alur penampung cairan dan permukaan halus aman untuk pisau dapur.',
                'price' => 185000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/kitchen-accessories/chopping-board/1.webp',
                'stock' => 19,
            ],
            [
                'category_slug' => 'gaya-hidup',
                'name' => 'Tas Ransel Kulit Putih',
                'description' => 'Tas ransel harian berbahan kulit sintetis tahan percikan air dengan kompartemen laptop hingga 14 inci.',
                'price' => 540000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/womens-bags/white-faux-leather-backpack/1.webp',
                'stock' => 10,
            ],
            [
                'category_slug' => 'gaya-hidup',
                'name' => 'Jam Tangan Tali Kulit',
                'description' => 'Jam tangan analog klasik dengan dial bersih, kaca mineral tahan gores, dan tali kulit cokelat lembut.',
                'price' => 790000,
                'image_url' => 'https://cdn.dummyjson.com/product-images/mens-watches/brown-leather-belt-watch/1.webp',
                'stock' => 6,
            ],
        ];

        foreach ($products as $productData) {
            Product::query()->updateOrCreate(
                ['name' => $productData['name']],
                [
                    'category_id' => $categoryIds[$productData['category_slug']],
                    'description' => $productData['description'],
                    'price' => $productData['price'],
                    'image_url' => $productData['image_url'],
                    'stock' => $productData['stock'],
                ]
            );
        }
    }
}
