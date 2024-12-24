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
            array('id' => '1','provider' => 'DIGITAL-ID','credentials' => '{"client_id":"ctid1o0059qTwX255raXpmVIeh","client_secret":"c5905bbae017d1d51fbef12004b57540","public_key":"MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAtrFDShaxhjL3M04gFZ45 OsS7gib90RqFpL6cqnSN19JjpFqfLaXePEm3NSFVuTNmq7D1vgkdAnfMY7\\/gwUq\\/ eZhtrV15YYOYXgzAQEFoSjGE2tNO1Ql6\\/rC+c6EQCunuxLLRK4\\/HmcWLMti7Dk8I 0UuuoTJeACR3\\/u+aiCVRFEV60qjvEEm5hWGnOzGYx4d24IqLyLu7F+lBx+IQ51jE bxtcWK8EYuDNYmBkNVF86DWpmm5c\\/yZVBRlxmBGioJajd0vOiU17Bcd+JGpy5eJG VCzHzzFGP4Kym8jKANkpEnmHcI7sv0AJ+PACxArWiMSNikj4qd3ceogRg8cXykno wQIDAQAB","production_base_url":"https:\\/\\/api.digitalid.com","sandbox_base_url":"https:\\/\\/api.digitalid-sandbox.com","sandbox_sdk_url":"https:\\/\\/digitalid-sandbox.com","production_sdk_url":"https:\\/\\/digitalid.com"}','status' => '1','env' => 'sandbox','created_at' => '2024-12-13 17:15:16','updated_at' => '2024-12-18 15:17:01')
        );
        KycApi::insert($kyc_apis);
    }
}
