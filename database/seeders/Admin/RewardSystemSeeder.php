<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\RewardSystem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RewardSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $reward_systems = array(
            array('id' => '1','reward_rate' => '1.00000000','min_limit' => '10.00000000','redeem_link' => 'https://rewards.qwikpay.com.au/','created_at' => now(),'updated_at' => now())
        );

        RewardSystem::insert($reward_systems);
    }
}
