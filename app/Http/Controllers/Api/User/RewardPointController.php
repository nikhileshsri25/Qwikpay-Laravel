<?php

namespace App\Http\Controllers\Api\User;

use App\Constants\PaymentGatewayConst;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers;
use App\Http\Resources\User\AddSubPointLogs;
use App\Http\Resources\User\MakePaymentLogs;
use App\Models\Admin\RewardSystem;
use App\Models\Transaction;
use Illuminate\Http\Request;

class RewardPointController extends Controller
{
    public function index(){
        $user = auth()->user();
        $reward_system = RewardSystem::first();
        $make_payment  = Transaction::auth()->makePayment()->orderByDesc("id")->get();
        $addSubPoint      = Transaction::auth()->addSubPoint()->orderByDesc("id")->get();

        $transactions = [
            'make_payment'  => MakePaymentLogs::collection($make_payment),
            'add_sub_point' => AddSubPointLogs::collection($addSubPoint),
        ];

        $data = [
            'reward_point' => getAmount($user->reward_point ?? 0, 2),
            'redeem_url'   => $reward_system->redeem_link,
            'transactions' => $transactions,
        ];
        $message = ['success' => [__('Reward Point Data Fetched Successfully')]];
        return Helpers::success($data, $message);
    }
}
