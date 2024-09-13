<?php

namespace App\Http\Controllers\Api\User;

use Exception;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Helpers\Response;
use App\Http\Helpers\Api\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Admin\PaymentGateway;
use App\Constants\PaymentGatewayConst;
use App\Traits\PaymentGateway\Zai;
use Illuminate\Support\Facades\Validator;


class ZaiAccountController extends Controller
{
    use Zai;
    public function index(){
        $user = auth()->user();
        $gateway = PaymentGateway::active()->where('slug',PaymentGatewayConst::add_money_slug())->where('alias',PaymentGatewayConst::ZAI)->first();
        $mode = $gateway->env;
        $zai_account = $user->zai_account;
        $zai_card_account = $user->zai_card_account;

        $data = [
            'mode'              => strtolower($mode),
            'zai_account'       => $zai_account,
            'zai_card_account'  => $zai_card_account,
            'zai_account_url'   => route('api.user.zai.account.connect',['id' => $user->id]),
            'zai_card_account_url' => route('api.user.zai.account.card',['id' => $user->id])
        ];

        $message =  ['success'=>[__('Zai Account Information!')]];
        return Helpers::success($data,$message);
    }

    public function connectAccount($id){
        $page_title = __("Connect with your Zai account");
        auth()->guard('web')->loginUsingId($id);
        return view('user.sections.zai-account.api-connect',compact('page_title','id'));
    }

    public function storeAccount(Request $request){
        $validator = Validator::make($request->all(), [
            'account'       => "required|string",
            'id'            => "required|integer"
        ]);

        $validated = $validator->validate();
        $user = User::active()->where('id', $validated['id'])->first();
        auth()->guard('web')->loginUsingId($user->id);
        $gateway = PaymentGateway::active()->where('slug',PaymentGatewayConst::add_money_slug())->where('alias',PaymentGatewayConst::ZAI)->first();
        $mode = $gateway->env;

        try{
            $user->zai_account = $validated['account'];
            $user->zai_credentials_env = strtolower($mode);
            $user->save();
        }catch(Exception $e) {
            $error = ['error'=>[__("Something went wrong! Please try again.")]];
            return Helpers::error($error);
        }

        return redirect()->route("api.user.zai.account.store.success");
    }

    public function cardAccount($id){
        $page_title = __("Credit Card Information");
        $user = User::active()->where('id', $id)->first();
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
        return view('user.sections.zai-account.api-card',compact('page_title','mode','card_token','id'));
    }

    public function cardStore(Request $request){
        $card_account = $request['card_account']['id'];
        $env = $request['env'];
        $id = $request['user_id'];
        $user = User::active()->where('id', $id)->first();
        try{
            $user->zai_credentials_env = $env;
            $user->zai_card_account = $card_account;
            $user->save();
        }catch(Exception $e){
           return Response::error(['error' => [__($e->getMessage())]]);
        }
        return Response::success(['success' => [__('Card account processed successfully')]]);
    }

    public function cardSuccess(){
        $message = ['success' => [__('Zai  account information stored successfully')]];
        return Helpers::success($message);
    }
}
