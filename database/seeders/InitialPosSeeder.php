<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InitialPosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $accounts = [
            [
                'code' => '1101',
                'name' => 'Kas Tunai',
                'account_type' => 'asset',
                'normal_balance' => 'debit',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => '1102',
                'name' => 'Kas / Saldo Midtrans QRIS',
                'account_type' => 'asset',
                'normal_balance' => 'debit',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => '2105',
                'name' => 'Utang Pajak PPN',
                'account_type' => 'liability',
                'normal_balance' => 'credit',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => '4101',
                'name' => 'Pendapatan Penjualan',
                'account_type' => 'revenue',
                'normal_balance' => 'credit',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($accounts as $acc) {
            DB::table('accounts')->updateOrInsert(
                ['code' => $acc['code']],
                $acc
            );
        }
    }
}
