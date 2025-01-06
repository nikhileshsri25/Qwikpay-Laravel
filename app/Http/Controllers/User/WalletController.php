<?php

namespace App\Http\Controllers\User;

use App\Constants\GlobalConst;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Response;
use Illuminate\Http\Request;
use App\Models\UserWallet;
use Exception;
use Illuminate\Support\Facades\Validator;

class WalletController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $page_title = "All Wallets";
        $fiat_wallets = UserWallet::auth()->whereHas("currency", function ($q) {
            return $q->where("type", GlobalConst::FIAT);
        })->orderByDesc("balance")->get();

        $crypto_wallets = UserWallet::auth()->whereHas("currency", function ($q) {
            return $q->where("type", GlobalConst::CRYPTO);
        })->orderByDesc("balance")->get();

        return view('user.sections.wallets.index', compact("page_title", "fiat_wallets", "crypto_wallets"));
    }


    public function balance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'target'        => "required|string"
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors(), null, 400);
        }

        $validated = $validator->validate();

        try {
            $wallet = UserWallet::auth()->whereHas("currency", function ($q) use ($validated) {
                $q->where("code", $validated['target']);
            })->first();
        } catch (Exception $e) {
            $error = ['error' => [__("Something went wrong! Please try again.")]];
            return Response::error($error, null, 500);
        }

        if (!$wallet) {
            $error = ['error' => ['Your ' . ($validated['target']) . ' wallet not found.']];
            return Response::error($error, null, 404);
        }

        $success = ['success' => ['Data collected successfully!']];
        return Response::success($success, $wallet->balance, 200);
    }

    public function getWalletBalance(Request $request)
    {
        $balance_type = $request->input('wallet_type', 'c_balance');
        $wallet = UserWallet::where('user_id', auth()->user()->id)->first();
        $balance = $balance_type === 'p_balance' ? number_format($wallet->promotional_balance,2) : number_format($wallet->balance,2);
        return response()->json(['balance' => $balance]);
    }
}
