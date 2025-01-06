<?php

namespace App\Traits\User;

use Exception;
use App\Models\UserWallet;
use Illuminate\Http\Request;
use App\Models\Admin\Currency;
use App\Models\User;
use App\Models\User\ReferredUser;

trait RegisteredUsers {
    protected function createUserWallets($user) {
        $currencies = Currency::active()->roleHasOne()->pluck("id")->toArray();
        $wallets = [];
        foreach($currencies as $currency_id) {
            $wallets[] = [
                'user_id'       => $user->id,
                'currency_id'   => $currency_id,
                'balance'       => 0,
                'promotional_balance' => 0,
                'status'        => true,
                'created_at'    => now(),
            ];
        }

        try{
            UserWallet::insert($wallets);
        }catch(Exception $e) {
            // handle error
            $this->guard()->logout();
            $user->delete();
            return $this->breakAuthentication(__("Failed to create wallet! Please try again"));
        }
    }


    protected function breakAuthentication($error) {
        return back()->with(['error' => [$error]]);
    }


    protected function createAsReferUserIfExists(Request $request, $user) {
        if($request->has('refer') && $request->refer != null && User::where('refer_code',trim($request->refer))->exists()) {
            $refer_user = User::where('refer_code',trim($request->refer))->first();
            $refer_user_id = $refer_user->id; // who refer this new user
            try{
                ReferredUser::create([
                    'refer_user_id'     => $refer_user_id,
                    'new_user_id'       => $user->id,
                    'created_at'        => now(),
                ]);

                // $this->referUserActions($refer_user); // who refer the new user
            }catch(Exception $e) {
                throw new Exception($e);
            }
        }
    }
}
