<?php

use App\Constants\GlobalConst;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fraud_checks', function (Blueprint $table) {
            $table->id();
            $table->string('provider',250)->comment('Provider slug');
            $table->text('credentials')->comment('configuration credentials');
            $table->tinyInteger('status')->comment('1: Active, 2: Deactivate');
            $table->string('env',100)->default(GlobalConst::ENV_SANDBOX)->comment("environment");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fraud_checks');
    }
};
