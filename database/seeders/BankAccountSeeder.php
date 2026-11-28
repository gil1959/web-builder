<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BankAccount;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        BankAccount::updateOrCreate(['bank_name' => 'BCA (Bank Central Asia)'], [
            'account_number' => '8720194821',
            'account_holder' => 'PT VIBE CODER INDONESIA',
            'is_active' => true,
        ]);

        BankAccount::updateOrCreate(['bank_name' => 'Bank Mandiri'], [
            'account_number' => '1370019283719',
            'account_holder' => 'PT VIBE CODER INDONESIA',
            'is_active' => true,
        ]);

        BankAccount::updateOrCreate(['bank_name' => 'BRI (Bank Rakyat Indonesia)'], [
            'account_number' => '034101002938531',
            'account_holder' => 'PT VIBE CODER INDONESIA',
            'is_active' => true,
        ]);

        BankAccount::updateOrCreate(['bank_name' => 'BNI (Bank Negara Indonesia)'], [
            'account_number' => '1829304918',
            'account_holder' => 'PT VIBE CODER INDONESIA',
            'is_active' => true,
        ]);
    }
}

