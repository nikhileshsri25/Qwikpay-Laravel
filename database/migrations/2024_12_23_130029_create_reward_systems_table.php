<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reward_systems', function (Blueprint $table) {
            $table->id();
            $table->decimal('reward_rate', 28, 8)->default(0);
            $table->decimal('min_limit', 28, 8)->default(0);
            $table->string('redeem_link')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reward_systems');
    }
};
