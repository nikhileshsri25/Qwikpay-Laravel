<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\FraudCheck;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FraudCheckApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $fraud_checks = array(
            array('id' => '1','provider' => 'FRAUD-NET','credentials' => '{"access_key":"lUBM0K5D9E0EC5X7G","secret_key":"ba7acf0e-f6be-441f-b023-dcab57eb1489","production_url":"https:\\/\\/api-sandbox.c008-m008-us.fraud.net\\/v2\\/","sandbox_url":"https:\\/\\/30652.api-sandbox.fraud.net\\/v2\\/","webhook_url":"http:\\/\\/localhost\\/qwikpay-laravel\\/idenfy\\/kyc_webhooks"}','status' => '1','env' => 'sandbox','created_at' => '2025-05-26 13:29:42','updated_at' => '2025-05-26 13:29:42')
        );
        FraudCheck::insert($fraud_checks);
    }
}
