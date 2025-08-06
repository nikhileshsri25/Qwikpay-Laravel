<?php

namespace App\Http\Controllers\User;

use App\Constants\PaymentGatewayConst;
use App\Http\Controllers\Controller;
use App\Models\Admin\RewardSystem;
use App\Models\Transaction;
use Illuminate\Http\Request;

class RewardPointController extends Controller
{
    public function index(){
        $page_title = "Reward System";
        $user = auth()->user();
        $reward_system = RewardSystem::first();
        $transactions = Transaction::auth()->makePayment()->orWhere('type',PaymentGatewayConst::TYPEADDSUBTRACTPOINT)->latest()->take(10)->get();
        return view('user.sections.reward-point.index',compact(
            'page_title',
            'transactions',
            'user',
            'reward_system'
        ));
    }
}
