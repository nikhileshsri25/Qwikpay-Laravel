<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\Currency;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            'admin_id'  => 1,
            'country'   => "Australia",
            'name'      => "Australian dollar",
            'code'      => "AUD",
            'symbol'    => "$",
            'type'      => "FIAT",
            'flag'      => "seeder/0e19a866-78a4-45ba-9541-baa7554967f5.webp",
            'rate'      => 1,
            'sender'    => true,
            'receiver'  => true,
            'default'   => true,
            'status'    => true,
        ];

        Currency::firstOrCreate($data);
    }
}
