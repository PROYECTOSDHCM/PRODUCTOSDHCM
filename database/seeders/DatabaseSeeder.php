<?php

namespace Database\Seeders;

use App\Models\Trade;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name'  => 'Admin',
            'email' => 'admin@trading.com',
            'role'  => 'admin',
        ]);

        $trader = User::factory()->create([
            'name'  => 'Trader',
            'email' => 'trader@trading.com',
            'role'  => 'trader',
        ]);

        $pairs = ['EUR/USD', 'GBP/USD', 'USD/JPY', 'AUD/USD', 'USD/CHF', 'EUR/GBP'];
        $types = ['buy', 'sell'];

        for ($i = 0; $i < 20; $i++) {
            $entryPrice = round(mt_rand(10000, 15000) / 10000, 5);
            $isClosed   = $i < 16; // 16 cerrados, 4 abiertos
            $pl         = $isClosed ? round(mt_rand(-200, 350) / 10, 2) : null;
            $exitPrice  = $isClosed ? round($entryPrice + (mt_rand(-100, 100) / 100000), 5) : null;

            Trade::create([
                'user_id'       => $i % 3 === 0 ? $admin->id : $trader->id,
                'currency_pair' => $pairs[array_rand($pairs)],
                'type'          => $types[array_rand($types)],
                'entry_price'   => $entryPrice,
                'exit_price'    => $exitPrice,
                'lots'          => round(mt_rand(1, 20) / 10, 2),
                'profit_loss'   => $pl,
                'traded_at'     => now()->subDays(mt_rand(0, 90))->format('Y-m-d'),
            ]);
        }
    }
}
