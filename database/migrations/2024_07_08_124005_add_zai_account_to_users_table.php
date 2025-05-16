<?php

use App\Constants\PaymentGatewayConst;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('zai_credentials_env')->nullable();
            $table->string('zai_account')->nullable();
            $table->string('zai_card_account')->nullable();
            $table->string('zai_wallet_account')->nullable();
            $table->string('zai_virtual_account')->nullable();
            $table->longText('zai_payid')->nullable();
            $table->string('zai_wallet_reference')->nullable();
            $table->string('uid')->nullable();
            $table->string('refer_code')->nullable();
            $table->decimal('reward_point', 28, 8)->nullable();
            $table->boolean('payment_condition')->default(false);
            $table->integer('total_merchant_payments')->default(0);
            $table->string('idenfy_token')->nullable();
            $table->string('idenfy_scanRef')->nullable();
            $table->longText('idenfy_response')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('zai_account');
            $table->dropColumn('zai_card_account');
            $table->dropColumn('zai_wallet_account');
            $table->dropColumn('zai_virtual_account');
            $table->dropColumn('zai_payid');
            $table->dropColumn('zai_wallet_reference');
            $table->dropColumn('uid');
            $table->dropColumn('refer_code');
            $table->dropColumn('reward_point');
            $table->dropColumn('payment_condition');
            $table->dropColumn('total_merchant_payments');
            $table->dropColumn('idenfy_token');
            $table->dropColumn('idenfy_scanRef');
            $table->dropColumn('idenfy_response');
        });
    }
};
