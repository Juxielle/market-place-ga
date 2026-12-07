<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfferSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['boost', 'Boost', 'promotion', 1000, 3],
            ['boost-plus', 'Boost Plus', 'promotion', 2500, 7],
            ['premium-annonce', 'Premium annonce', 'promotion', 4000, 15],
            ['vedette', 'Vedette', 'promotion', 7500, 30],
            ['pro', 'Pro', 'subscription', 10000, 30],
            ['business', 'Business', 'subscription', 20000, 30],
            ['premium-pro', 'Premium pro', 'subscription', 35000, 30],
        ] as [$code, $name, $kind, $price, $days]) {
            DB::table('promotion_plans')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'kind' => $kind, 'price' => $price,
                'currency' => config('marketplace.currency'), 'duration_days' => $days,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
