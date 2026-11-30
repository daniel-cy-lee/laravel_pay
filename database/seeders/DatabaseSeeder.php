<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::forceCreate([
            'name'     => '管理員',
            'email'    => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $products = [
            ['name' => '經典白T恤', 'description' => '100% 純棉，舒適透氣', 'price' => 390, 'stock' => 100],
            ['name' => '牛仔外套', 'description' => '復古水洗丹寧', 'price' => 1680, 'stock' => 30],
            ['name' => '帆布托特包', 'description' => '大容量，可放 A4 文件', 'price' => 590, 'stock' => 50],
            ['name' => '保溫隨行杯 500ml', 'description' => '304 不鏽鋼，保冷保溫 12 小時', 'price' => 750, 'stock' => 40],
            ['name' => '藍牙無線耳機', 'description' => '主動降噪，續航 30 小時', 'price' => 2990, 'stock' => 20],
            ['name' => '手工皂禮盒', 'description' => '天然精油，四入一組', 'price' => 880, 'stock' => 25],
        ];

        foreach ($products as $p) {
            Product::create($p);
        }
    }
}
