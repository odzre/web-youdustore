<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Review;
use App\Models\Product;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        /**
         * KEY = game title (untuk disimpan ke reviews.product_name)
         * brand = untuk query tabel products.brand
         */
        $configs = [

    // ✅ sudah ada
    'Honor of Kings' => [
        'brand'   => 'Honor of Kings',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    // ✅ PUBG MOBILE (perhatikan brand di list kamu: "Pubg Mobile")
    'PUBG MOBILE' => [
        'brand'   => 'Pubg Mobile',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Dragon Nest M Classic' => [
        'brand'   => 'Dragon Nest M Classic',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Genshin Impact' => [
        'brand'   => 'Genshin Impact',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Valorant' => [
        'brand'   => 'Valorant',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'POINT BLANK' => [
        'brand'   => 'POINT BLANK',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Call of Duty MOBILE' => [
        'brand'   => 'Call of Duty MOBILE',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Arena Breakout' => [
        'brand'   => 'Arena Breakout',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Metal Slug Awakening' => [
        'brand'   => 'Metal Slug Awakening',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Blood Strike' => [
        'brand'   => 'Blood Strike',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Honkai Impact 3' => [
        'brand'   => 'Honkai Impact 3',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Honkai Star Rail' => [
        'brand'   => 'Honkai Star Rail',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'FC Mobile' => [
        'brand'   => 'FC Mobile',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Pokemon Unite' => [
        'brand'   => 'Pokemon Unite',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Zenless Zone Zero' => [
        'brand'   => 'Zenless Zone Zero',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Eggy Party' => [
        'brand'   => 'Eggy Party',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Ace Racer' => [
        'brand'   => 'Ace Racer',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Sausage Man' => [
        'brand'   => 'Sausage Man',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Undawn' => [
        'brand'   => 'Undawn',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Super Sus' => [
        'brand'   => 'Super Sus',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Growtopia' => [
        'brand'   => 'Growtopia',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'ARENA OF VALOR' => [
        'brand'   => 'ARENA OF VALOR',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Steam Wallet (IDR)' => [
        'brand'   => 'Steam Wallet (IDR)',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'GARENA' => [
        'brand'   => 'GARENA',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'PLAYSTATION' => [
        'brand'   => 'PLAYSTATION',
       'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'Unipin Voucher' => [
        'brand'   => 'Unipin Voucher',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'GOOGLE PLAY INDONESIA' => [
        'brand'   => 'GOOGLE PLAY INDONESIA',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'Vidio' => [
        'brand'   => 'Vidio',
       'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'Viu' => [
        'brand'   => 'Viu',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'WeTV' => [
        'brand'   => 'WeTV',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'TIX ID' => [
        'brand'   => 'TIX ID',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'PLN' => [
        'brand'   => 'PLN',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'MANDIRI E-TOLL' => [
        'brand'   => 'MANDIRI E-TOLL',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'DANA' => [
        'brand'   => 'DANA',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'SHOPEE PAY' => [
        'brand'   => 'SHOPEE PAY',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'Shopee Food Driver' => [
        'brand'   => 'Shopee Food Driver',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'GO PAY' => [
        'brand'   => 'GO PAY',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    '8 Ball Pool' => [
        'brand'   => '8 Ball Pool',
        'count'   => rand(100, 1000),
        'ratings' => [5],
    ],

    'Mobile Legend (Russia)' => [
        'brand'   => 'Mobile Legend (Russia)',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Roblox Via Login' => [
        'brand'   => 'Roblox Via Login',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'One Punch Man' => [
        'brand'   => 'One Punch Man',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Mobile Legend (Indonesia)' => [
        'brand'   => 'Mobile Legend (Indonesia)',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Free Fire Indonesia' => [
        'brand'   => 'Free Fire (Indonesia)',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Delta Force' => [
        'brand'   => 'Delta Force',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Mobile Legend (Filipina)' => [
        'brand'   => 'Mobile Legend (Filipina)',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Haikyu Fly High' => [
        'brand'   => 'Haikyu Fly High',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'Crossfire' => [
        'brand'   => 'Crossfire',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'PUBG Mobile Lite ' => [
        'brand'   => 'PUBG Mobile Lite',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

    'PUBG New State Mobile' => [
        'brand'   => 'PUBG New State Mobile',
        'count'   => rand(2000, 5000),
        'ratings' => [5],
    ],

];

        foreach ($configs as $gameTitle => $config) {
            echo "🕹️ {$gameTitle} → {$config['count']} review\n";
            $this->seedBrand(
                $gameTitle,
                $config['brand'],
                $config['count'],
                $config['ratings']
            );
        }

        echo "✅ Seeder selesai\n";
    }

    private function seedBrand(string $gameTitle, string $brand, int $count, array $ratings)
    {
        $faker = \Faker\Factory::create('id_ID');

        $comments = [
            'Pelayanan cepat banget!',
            'Harga murah dan terpercaya.',
            'Admin ramah banget.',
            'Topup langsung masuk!',
            'Sudah langganan di sini.',
            'Rekomendasi banget!',
            'Transaksi lancar tanpa kendala.',
            'Respon admin cepat.',
            'Puas banget, mantap pokoknya!',
            'Terpercaya sejak dulu.',
        ];

        // ✅ Ambil list title produk dari tabel products berdasarkan brand
        $products = Product::query()
            ->where('brand', $brand)
            ->where('status', 1)
            ->pluck('title')
            ->toArray();

        if (empty($products)) {
            echo "⚠️ Produk {$gameTitle} kosong (brand: {$brand}), dilewati\n";
            return;
        }

        Review::factory()
            ->count($count)
            ->state(function () use ($gameTitle, $products, $ratings, $comments, $faker) {
                return [
                    // ✅ ini HARUS title game (sesuai frontend / overview endpoint)
                    'product_name' => $gameTitle,

                    // ✅ ini random product itemnya
                    'product'      => $faker->randomElement($products),

                    'rating'       => $faker->randomElement($ratings),
                    'comment'      => $faker->randomElement($comments),
                ];
            })
            ->create();

        echo "✅ {$gameTitle} selesai ({$count} review)\n";
    }
}
