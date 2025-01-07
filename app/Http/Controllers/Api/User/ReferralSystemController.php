<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers;
use App\Models\User\ReferredUser;
use Illuminate\Http\Request;

class ReferralSystemController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $refer_users = ReferredUser::where('refer_user_id', $user->id)->with(['user' => function ($query) {
            $query->with(['referUsers']);
        }])->paginate(10);

        $total_refers = $user->referUsers->count();
        $total_refer_bonus = $user->wallet->promotional_balance ?? 0;
        $refer_code = $user->refer_code;
        $refer_link = route('user.register', $refer_code);

        $data = [
            'refer_users' => $refer_users,
            'total_refers' => $total_refers,
            'total_refer_bonus' => $total_refer_bonus,
            'refer_code' => $refer_code,
            'refer_link' => $refer_link
        ];

        $message = ['success' => [__('Referral System Data Fetched Successfully')]];
        return Helpers::success($data, $message);
    }
}
