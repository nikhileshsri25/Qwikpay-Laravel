<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\KycApi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KycApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $kyc_apis = array(
            array('id' => '1','provider' => 'IDENFY','credentials' => '{"access_key":"ngvLA0NndrO","secret_key":"QjyN85rgBOZhiGuWcPLP","production_url":"https:\\/\\/ivs.idenfy.com\\/api\\/v2\\/","sandbox_url":"https:\\/\\/ivs.idenfy.com\\/api\\/v2\\/"}','status' => '1','env' => 'PRODUCTION','created_at' => '2024-12-13 17:15:16','updated_at' => '2025-05-09 10:50:42')
        );
        KycApi::insert($kyc_apis);
    }
}
