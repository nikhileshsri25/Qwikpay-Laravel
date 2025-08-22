<?php

namespace Database\Seeders\Admin;


use Illuminate\Database\Seeder;
use App\Models\Admin\Admin;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Admin::create([
            'firstname'     => "Qwikpay",
            'lastname'      => "",
            'username'      => "admin@qwikpay.com.au",
            'email'         => "admin@qwikpay.com.au",
            'password'      => Hash::make("Qwikpay"),
            'created_at'    => now(),
            'status'        => true,
        ]);


        // Admin::factory()->times(200)->create();

    }
}
