<?php

namespace App\Http\Controllers\User;

use Exception;
use Illuminate\Http\Request;
use App\Http\Helpers\Response;
use App\Traits\PaymentGateway\Zai;
use App\Http\Controllers\Controller;
use App\Models\Admin\PaymentGateway;
use App\Constants\PaymentGatewayConst;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class ZaiAccountController extends Controller
{
    use  Zai;
    public function index(){
        $page_title = __("Zai Account");
        $user = auth()->user();
        $gateway = PaymentGateway::active()->where('slug',PaymentGatewayConst::add_money_slug())->where('alias',PaymentGatewayConst::ZAI)->first();
        $mode = $gateway->env;
        return view('user.sections.zai-account.index',compact('page_title','user','mode'));
    }

    // public function connectAccount(){
    //     $page_title = __("Connect with your Zai account");
    //     return view('user.sections.zai-account.connect',compact('page_title'));
    // }

    // public function storeAccount(Request $request){
    //     $validator = Validator::make($request->all(), [
    //         'account'       => "required|string"
    //     ]);

    //     $validated = $validator->validate();

    //     $user = auth()->user();
    //     $gateway = PaymentGateway::active()->where('slug',PaymentGatewayConst::add_money_slug())->where('alias',PaymentGatewayConst::ZAI)->first();
    //     $credentials = $gateway->credentials;
    //     $mode = $gateway->env;

    //     try{
    //         $user->zai_account = $validated['account'];
    //         $user->zai_credentials_env = strtolower($mode);
    //         $user->save();
    //     }catch(Exception $e) {
    //         return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
    //     }

    //     return redirect()->route('user.zai.account.index')->with(['success' => [__('Zai user id stored successfully')]]);

    // }

    public function cardAccount(){
        $page_title = __("Card Information");
        $user = auth()->user();
        $gateway = PaymentGateway::active()->where('slug',PaymentGatewayConst::add_money_slug())->where('alias',PaymentGatewayConst::ZAI)->first();
        $credentials = $gateway->credentials;
        $mode = $gateway->env;
        $sandbox_token_url =  getPaymentCredentials($credentials,'Token URL(Sandbox)');
        $live_token_url =  getPaymentCredentials($credentials,'Token URL(Live)');
        $sandbox_url =  getPaymentCredentials($credentials,'Sandbox URL');
        $live_url =  getPaymentCredentials($credentials,'Production URL');
        $client_id = getPaymentCredentials($credentials, 'Client Id');
        $client_secret = getPaymentCredentials($credentials, 'Client Secret');
        $scope = getPaymentCredentials($credentials, 'Scope');
        $seller_id = getPaymentCredentials($credentials, 'Seller Id');
        $username = getPaymentCredentials($credentials, 'Username');
        $password = getPaymentCredentials($credentials, 'Password');

        $zai_register_mode = [
            PaymentGatewayConst::ENV_SANDBOX => "sandbox",
            PaymentGatewayConst::ENV_PRODUCTION => "live",
        ];

        if(array_key_exists($mode,$zai_register_mode)) {
            $mode = $zai_register_mode[$mode];
        }else {
            $mode = "sandbox";
        }
        $url = $mode === 'sandbox' ? $sandbox_url : $live_url;
        $token_url = $mode === 'sandbox' ? $sandbox_token_url : $live_token_url;
        $credentials = (object) [
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
            'scope'         => $scope,
            'seller_id'     => $seller_id,
            'token_url'     => $token_url,
            'username'      => $username,
            'password'      => $password,
            'mode'          => $mode,
            'url'           => $url
        ];

        $token = $this->getAccessToken($credentials);
        $auth_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
        $card_token = $auth_token['token_auth']['token'];
        return view('user.sections.zai-account.card',compact('page_title','mode','card_token'));
    }

    public function cardStore(Request $request){
        $card_account = $request['card_account']['id'];
        $env = $request['env'];
        $user = auth()->user();

        try{
            $user->zai_credentials_env = $env;
            $user->zai_card_account = $card_account;
            $user->save();
        }catch(Exception $e){
           return Response::error(['error' => [__($e->getMessage())]]);
        }
        Session::flash('success',[__("Zai card account id stored successfully")]);
        return Response::success(['success' => [__('Card account processed successfully')]]);
    }
}
