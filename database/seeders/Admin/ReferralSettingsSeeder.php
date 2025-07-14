<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\ReferralSettings;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ReferralSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $referral_settings = array(
            array('id' => '1','load_amount' => '50.00000000','require_transactions' => '3.00000000','per_trx_min_amount' => '10.00000000','refer_bonus' => '10.00000000','created_at' => now(),'updated_at' => now())
          );
        ReferralSettings::insert($referral_settings);
    }
}
