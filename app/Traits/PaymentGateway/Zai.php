<?php

namespace App\Traits\PaymentGateway;

use Exception;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;
use App\Models\TemporaryData;
use App\Http\Helpers\Response;
use Illuminate\Support\Carbon;
use App\Models\UserNotification;
use App\Http\Helpers\Api\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Constants\NotificationConst;
use Illuminate\Support\Facades\Auth;
use App\Constants\PaymentGatewayConst;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\NotificationHelper;
use App\Http\Helpers\PushNotificationHelper;
use App\Notifications\Admin\ActivityNotification;


trait Zai{
    public function zaiInit($output){

        if(!$output) $output = $this->output;

        $credentials = $this->getZaiCredentials($output);
        $token = $this->getAccessToken($credentials);
        $temp_data = $this->zaiJunkInsert($token, $credentials, $output);
        $user = User::auth()->first();

        $zai_credentials_env = $user->zai_credentials_env;
        $zai_account = $user->zai_account;
        if($credentials->mode != $zai_credentials_env){
            try {
                return redirect()->route('user.add.money.zai.user.account', [
                    'identifier' => $temp_data->identifier,
                ]);
            }catch (Exception $e) {
                //handle error
            }
        }else{
            if($output['currency']['alias'] == "zai-aud-card-automatic"){
                if($user->zai_card_account == null){
                    $card_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
                    return redirect()->route('user.add.money.zai.credit.account', [
                        'token' => $card_token['token_auth']['token'],
                        'identifier' => $temp_data->identifier,
                    ]);
                }
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_card_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $temp_data->delete();
                return redirect()->route("user.add.money.index")->with(['success' => [__("Successfully Added Money")]]);
            }else{
                if($user->zai_wallet_account == null){
                    $zai_wallet = $this->getZaiWallet($user->zai_account, $credentials);
                    $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                    $user->zai_wallet_account = $zai_wallet_id;
                    $user->save();
                }
                if($zai_credentials_env == 'sandbox'){
                    //sandbox mode
                    if($user->zai_virtual_account == null){
                        $zai_virtual_account = $this->createZaiVirtualAccount( $user->zai_wallet_account, $credentials);
                        $zai_virtual_id = $zai_virtual_account['id'];
                        $user->zai_virtual_account = $zai_virtual_id;
                        $user->save();
                    }
                    if($user->zai_payid == null){
                        $zai_payid = $this->createZaiPayId($user->zai_virtual_account, $credentials, $user);
                        $user->zai_payid = $zai_payid;
                        $user->save();
                    }
                    if($user->zai_wallet_reference == null){
                        $zai_npp_details = $this->getZaiNppDetails($user->zai_wallet_account, $credentials);
                        $zai_npp_reference = $zai_npp_details['wallet_accounts']['npp_details']['reference'];
                        $user->zai_wallet_reference = $zai_npp_reference;
                        $user->save();
                    }
                    $zai_fund = $this->getZaiWalletFund($user, $credentials);
                    $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                    $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                    $item = $transaction['items']['id'];
                    $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                    $output = json_decode(json_encode($output), true);
                    $inserted_id = $this->insertRecordZai($output,$trx_id);
                    $this->insertChargesZai($output,$inserted_id);
                    $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                    $this->insertDeviceZai($output,$inserted_id);
                    $temp_data->delete();
                    return redirect()->route("user.add.money.index")->with(['success' => [__("Successfully Added Money")]]);
                }else{
                    //production mode
                    $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                    $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                    $item = $transaction['items']['id'];
                    $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                    $output = json_decode(json_encode($output), true);
                    $inserted_id = $this->insertRecordZai($output,$trx_id);
                    $this->insertChargesZai($output,$inserted_id);
                    $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                    $this->insertDeviceZai($output,$inserted_id);
                    $temp_data->delete();
                    return redirect()->route("user.add.money.index")->with(['success' => [__("Successfully Added Money")]]);
                }
            }

        }
    }

    public function processZaiAccount($data){
        $temp_data = TemporaryData::where('identifier', $data['identifier'])->first();
        $mode = $temp_data->data->mode;
        $credentials = $temp_data->data->credentials;
        $token = $this->getAccessToken($credentials);
        $user = auth()->user();
        $alias = $temp_data->data->output->currency->alias;
        $output = $temp_data->data->output;
        if($mode == 'sandbox'){
            //sandbox
            $zai_user = $this->createZaiUser($token, $user, $credentials);
            $user->zai_credentials_env = $mode;
            $user->zai_account = $zai_user['users']['id'];
            $user->save();
            if($alias == 'zai-aud-card-automatic'){
                //card transfer''
                if($user->zai_card_account == null){
                    $card_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
                    return redirect()->route('user.add.money.zai.credit.account', [
                        'token' => $card_token['token_auth']['token'],
                        'identifier' => $temp_data->identifier,
                    ]);
                }
            }else{
                //wallet transfer

                // $user->save();
                $zai_wallet = $this->getZaiWallet( $zai_user['users']['id'], $credentials);
                $zai_virtual_account = $this->createZaiVirtualAccount($zai_wallet['wallet_accounts']['id'], $credentials);
                $zai_virtual_id = $zai_virtual_account['id'];
                $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                $user->zai_wallet_account = $zai_wallet_id;
                $user->zai_virtual_account = $zai_virtual_id;
                // $user->save();
                $zai_payid = $this->createZaiPayId($zai_virtual_account['id'], $credentials, $user);
                $user->zai_payid = $zai_payid;
                $user->save();
                $zai_npp_details = $this->getZaiNppDetails($user->zai_wallet_account, $credentials);
                $zai_npp_reference = $zai_npp_details['wallet_accounts']['npp_details']['reference'];
                $user->zai_wallet_reference = $zai_npp_reference;
                $user->save();
                $zai_fund = $this->getZaiWalletFund($user, $credentials);
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $temp_data->delete();
                return redirect()->route("user.add.money.index")->with(['success' => [__("Successfully Added Money")]]);
            }
        }else{
            //production
            $user->zai_account = $data['account'];
            $user->zai_credentials_env = $mode;
            $user->save();
            if($alias == 'zai-aud-card-automatic'){
                //card transfer
                if($user->zai_card_account == null){
                    $card_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
                    return redirect()->route('user.add.money.zai.credit.account', [
                        'token' => $card_token['token_auth']['token'],
                        'identifier' => $temp_data->identifier,
                    ]);
                }
            }else{
                //wallet transfer
                $zai_wallet = $this->getZaiWallet($user->zai_account, $credentials);
                $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                $user->zai_wallet_account = $zai_wallet_id;
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $temp_data->delete();
                return redirect()->route("user.add.money.index")->with(['success' => [__("Successfully Added Money")]]);
            }

        }

    }
    public function getZaiCredentials($output){
        $gateway = $output['gateway'] ?? null;
        if(!$gateway) throw new Exception(__("Payment gateway not available"));

        $client_id_sample = ['api key','api_key','client id','primary key'];
        $client_secret_sample = ['client_secret','client secret','secret','secret key','secret id'];
        $seller_id_sample = ['seller id', 'seller_id', 'seller-id', 'merchant id', 'merchant_id', 'merchant-id'];
        $scope_sample = ['Scope','scope'];
        $sandbox_url_sample = ['Sandbox URL','sandbox-url','sandbox_url','Pre-live Url','pre-live-url','Pre-live_url'];
        $live_url_sample = ['Live URL','live-url','live_url','Production URL','production_url','production-url'];
        $token_url_sandbox_sample = ['Token Endpoint Url','token endpoint-url','token_endpoint_url','Token URL(Sandbox)','Token URL Sandbox'];
        $token_url_live_sample = ['Token Endpoint Url','token endpoint-url','token_endpoint_url','Token URL(Live)','Token URL Live'];
        $payid_url_sandbox_sample = ['Payid Base Url','payid endpoint-url','payid_endpoint_url','PayID Base URL(Sandbox)','PayID Base URL Sandbox'];
        $payid_url_live_sample = ['Payid Base Url','payid endpoint-url','payid_endpoint_url','PayID Base URL(Live)','PayID Base URL Live'];
        $username_sample = ['Username', 'username'];
        $password_sample = ['Password', 'password'];
        $client_id = '';
        $client_secret = '';
        $seller_id = '';
        $scope = '';
        $sandbox_url = '';
        $live_url = '';
        $token_url_sandbox = '';
        $token_url_live = '';
        $payid_url_sandbox = '';
        $payid_url_live = '';
        $username = '';
        $password = '';
        $outer_break = false;

        foreach($client_id_sample as $item){
            if ($outer_break) break;
            $modify_item =  $this->zaiPlainText($item);
            foreach($gateway->credentials ?? [] as $gatewayInput){
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if($label == $modify_item){
                    $client_id = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($client_secret_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $client_secret = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($seller_id_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $seller_id = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($scope_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $scope = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($sandbox_url_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $sandbox_url = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($live_url_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $live_url = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($token_url_sandbox_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $token_url_sandbox = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($token_url_live_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $token_url_live = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }


        $outer_break = false;
        foreach ($payid_url_sandbox_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $payid_url_sandbox = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($payid_url_live_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $payid_url_live = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }


        $outer_break = false;
        foreach ($username_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $username = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }

        $outer_break = false;
        foreach ($password_sample as $item) {
            if ($outer_break) break;
            $modify_item = $this->zaiPlainText($item);
            foreach ($gateway->credentials ?? [] as $gatewayInput) {
                $label = $gatewayInput->label ?? "";
                $label = $this->zaiPlainText($label);
                if ($label == $modify_item) {
                    $password = $gatewayInput->value ?? "";
                    $outer_break = true;
                    break;
                }
            }
        }
        $mode = $gateway->env;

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
        $token_url = $mode === 'sandbox' ? $token_url_sandbox : $token_url_live;

        $payid_url = $mode === 'sandbox' ? $payid_url_sandbox : $payid_url_live;

        return (object) [
            'client_id'         => $client_id,
            'client_secret'     => $client_secret,
            'scope'             => $scope,
            'seller_id'         => $seller_id,
            'sandbox_url'       => $sandbox_url,
            'live_url'          => $live_url,
            'token_url'         => $token_url,
            'payid_url'         => $payid_url,
            'username'          => $username,
            'password'          => $password,
            'mode'              => $mode,
            'url'               => $url
        ];
    }

    public function zaiPlainText($string){
        $string = Str::lower($string);
        return preg_replace("/[^A-Za-z0-9]/","",$string);
    }

    public function getAccessToken($credentials){
        $client = new Client();
        $auth_tokens = base64_encode($credentials->username . ':' . $credentials->password);

        try {
            $response = $client->request('POST', $credentials->token_url, [
                'body' => json_encode([
                    'grant_type' => 'client_credentials',
                    'client_id' => $credentials->client_id,
                    'client_secret' => $credentials->client_secret,
                    'scope' => $credentials->scope
                ]),
                'headers' => [
                    'Authorization' => 'Basic ' . $auth_tokens,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
            ]);

            $body = json_decode($response->getBody(), true);
            return $body['access_token'] ?? null;
        } catch (Exception $e) {
            throw new Exception(__('Failed to retrieve access token'));
        }
    }


    public function createZaiUser($token, $user, $credentials) {
        $client = new Client();
        $url = $credentials->url.'/users';

        $body = json_encode([
            'id' => 'buyer-' . getTrxNum(),
            'first_name' => $user->firstname,
            'last_name' => $user->lastname,
            'email' => $user->email,
            'country' => 'AUS',
        ]);

        try {
            $response = $client->request('POST', $url, [
            'body' => $body,
            'headers' => [
                'accept' => 'application/json',
                'authorization' => 'Bearer ' . $token,
                'content-type' => 'application/json',
            ],
        ]);

            $responseBody = json_decode($response->getBody(), true);
            return $responseBody;
        } catch (Exception $e) {
            throw new Exception(__('Failed to create Zai user'));
        }
    }


    public function createZaiCardToken($token, $credentials, $zai_user){
        $client = new Client();
        $url = $credentials->url.'/token_auths';
        $body = json_encode([
            'token_type' => 'card',
            'user_id' => $zai_user,
        ]);

        try {
            $response = $client->request('POST', $url, [
                'body' => $body,
                'headers' => [
                    'accept' => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                    'content-type' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(), true);
        } catch (Exception $e) {
            throw new Exception(__('Failed to generate card token'));
        }

    }

    public function zaiJunkInsert($token, $credentials, $output){
        $data = [
            'token'             => $token,
            'url'               => $credentials->url,
            'seller_id'         => $credentials->seller_id,
            'mode'              => $credentials->mode,
            'amount'            => $output['amount']->total_amount,
            'output'            => $output,
            'credentials'       => $credentials,
        ];

        return TemporaryData::create([
            'type'          => PaymentGatewayConst::ZAI,
            'identifier'    => generate_unique_string('temporary_datas', 'identifier', '60'),
            'data'          => $data,
        ]);

    }
    public function processZaiCardAccount($card_account, $identifier){
        $user = User::auth()->first();
        $user->zai_card_account = $card_account;
        $user->save();
        $temp_data = TemporaryData::where('identifier', $identifier)->first();
        $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
        $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
        $item = $transaction['items']['id'];
        $payment = $this->createZaiPayment($temp_data,  $user->zai_card_account, $item);
        $output = json_decode(json_encode($temp_data->data->output), true);
        $inserted_id = $this->insertRecordZai($output,$trx_id);
        $this->insertChargesZai($output,$inserted_id);
        $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
        $this->insertDeviceZai($output,$inserted_id);
        $temp_data->delete();
        Session::flash('success',[__("Successfully Added Money")]);
        return Response::success([__("Successful")]);
    }

    public function createZaiItem($temp_data, $zai_user, $trx_id) {
        $client = new Client();

        $url = $temp_data->data->url. '/items';
        $credentials = $temp_data->data->credentials;
        $token = $this->getAccessToken($credentials);

        $body = json_encode([
            'id' => getTrxNum(),
            'name' => $trx_id,
            'amount' => $temp_data->data->amount * 100,
            'payment_type' => '2',
            'buyer_id' => $zai_user,
            'seller_id' => $temp_data->data->seller_id
        ]);

        try {
            $response = $client->request('POST', $url, [
                'body' => $body,
                'headers' => [
                    'accept' => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                    'content-type' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(), true);
        } catch (Exception $e) {
            throw new Exception(_('Failed to create transaction'));
        }
    }


    public function createZaiPayment($temp_data, $card_account, $item){
        $client = new Client();

        $url = $temp_data->data->url. '/items' .'/' .$item. '/make_payment';
        $credentials = $temp_data->data->credentials;
        $token = $this->getAccessToken($credentials);

        $body = json_encode([
            'account_id' => $card_account,
        ]);

        try {
            $response = $client->request('PATCH', $url, [
                'body' => $body,
                'headers' => [
                    'accept' => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                    'content-type' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(), true);
        } catch (Exception $e) {
            throw new Exception(__('Failed to make payment'));
        }
    }


    public function insertRecordZai($output, $trx_id){
        DB::beginTransaction();

        try{
            $id = DB::table("transactions")->insertGetId([
                'user_id'                       => auth()->user()->id,
                'user_wallet_id'                => $output['wallet']['id'] ,
                'payment_gateway_currency_id'   => $output['currency']['id'],
                'type'                          => $output['type'],
                'trx_id'                        => $trx_id,
                'request_amount'                => $output['amount']['requested_amount'],
                'payable'                       => $output['amount']['total_amount'],
                'available_balance'             => $output['wallet']['balance'] + $output['amount']['requested_amount'],
                'remark'                        => ucwords(remove_speacial_char(PaymentGatewayConst::TYPEADDMONEY," ")) . " With " . $output['gateway']['name'],
                'details'                       => "Zai payment successful",
                'status'                        => 1,
                'attribute'                     => PaymentGatewayConst::SEND,
                'created_at'                    => now(),
            ]);
            $this->updateWalletBalanceZai($output);
            DB::commit();

        }catch(Exception $e) {
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
        return $id;
    }

    public function updateWalletBalanceZai($output) {
        if(Auth::guard(get_auth_guard())->check()){
            $user = auth()->guard(get_auth_guard())->user();
        }

        $update_amount = $output['wallet']['balance'] + $output['amount']['requested_amount'];

        $user->wallet->update([
            'balance'   => $update_amount,
        ]);
    }

    public function insertChargesZai($output, $id){
        if(Auth::guard(get_auth_guard())->check()){
            $user = auth()->guard(get_auth_guard())->user();
        }
        DB::beginTransaction();
        try{
            DB::table('transaction_charges')->insert([
                'transaction_id'    => $id,
                'percent_charge'    => $output['amount']['percent_charge'],
                'fixed_charge'      => $output['amount']['fixed_charge'],
                'total_charge'      => $output['amount']['total_charge'],
                'created_at'        => now(),
            ]);
            DB::commit();

        }catch(Exception $e) {
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
        try{

            //notification
            $notification_content = [
                'title'         => __("Add Money"),
                'message'       => __("Your Wallet")." (".$user->wallet->currency->code.")  ".__("balance  has been added")." ".$output['amount']['requested_amount'].' '. $user->wallet->currency->code,
                'time'          => Carbon::now()->diffForHumans(),
                'image'         => get_image($user->image,'user-profile'),
            ];

            UserNotification::create([
                'type'      => NotificationConst::BALANCE_ADDED,
                'user_id'  =>  auth()->user()->id,
                'message'   => $notification_content,
            ]);

            //Push Notifications
            (new PushNotificationHelper())->prepare([$user->id],[
                'title' => $notification_content['title'],
                'desc'  => $notification_content['message'],
                'user_type' => 'user',
            ])->send();
        }catch(Exception $e){
            //handle error
        }
    }


    public function insertDeviceZai($output, $id){
        $client_ip = request()->ip() ?? false;
        $location = geoip()->getLocation($client_ip);
        $agent = new Agent();

        $mac = "";

        DB::beginTransaction();
        try{
            DB::table("transaction_devices")->insert([
                'transaction_id'=> $id,
                'ip'            => $client_ip,
                'mac'           => $mac,
                'city'          => $location['city'] ?? "",
                'country'       => $location['country'] ?? "",
                'longitude'     => $location['lon'] ?? "",
                'latitude'      => $location['lat'] ?? "",
                'timezone'      => $location['timezone'] ?? "",
                'browser'       => $agent->browser() ?? "",
                'os'            => $agent->platform() ?? "",
            ]);
            DB::commit();
        }catch(Exception $e) {
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
    }


    public function adminZaiNotification($trx_id,$output,$status){
        if(!empty($this->predefined_user)) {
            $user = $this->predefined_user;
        }elseif(Auth::guard(userGuard()['guard'])->check()){
            $user = auth()->guard(userGuard()['guard'])->user();
        }
        $exchange_rate = " 1 ". $output['amount']['default_currency'].' = '. get_amount($output['amount']['sender_cur_rate'],$output['amount']['sender_cur_code']);
        if($status == PaymentGatewayConst::STATUSSUCCESS){
            $status ="success";
        }elseif($status == PaymentGatewayConst::STATUSPENDING){
            $status ="Pending";
        }elseif($status == PaymentGatewayConst::STATUSHOLD){
            $status ="Hold";
        }elseif($status == PaymentGatewayConst::STATUSWAITING){
            $status ="Waiting";
        }elseif($status == PaymentGatewayConst::STATUSPROCESSING){
            $status ="Processing";
        }

        $notification_content = [
            //email notification
            'subject' =>__('Add Money')." (".userGuard()['type'].")",
            'greeting' =>__("Add Money Via!")." ".$output['currency']['name'],
            'email_content' =>__("web_trx_id")." : ".$trx_id."<br>".__("request Amount")." : ".get_amount($output['amount']['requested_amount'],$output['amount']['default_currency'])."<br>".__("Exchange Rate")." : ". $exchange_rate."<br>".__("Fees & Charges")." : ". get_amount($output['amount']['will_get'],$output['amount']['default_currency'])."<br>".__("Total Payable Amount")." : ".get_amount($output['amount']['total_amount'],$output['amount']['sender_cur_code'])."<br>".__("Status")." : ".__($status),
            //push notification
            'push_title' =>  __('Add Money')." (".userGuard()['type'].")",
            'push_content' => __('web_trx_id')." ".$trx_id." ". __('Add Money').' '.$output['amount']['requested_amount'].' '.$output['amount']['default_currency'].' '.__('By').' '.$output['currency']['name'].' ('.$user->username.')',

            //admin db notification
            'notification_type' =>  NotificationConst::ADD_MONEY,
            'trx_id' =>  $trx_id,
            'admin_db_title' =>  'Add Money'." (".userGuard()['type'].")",
            'admin_db_message' => 'Add Money'.' '.$output['amount']['requested_amount'].' '.$output['amount']['default_currency'].' '.'By'.' '. $output['currency']['name'].' ('.$user->username.')'
        ];

        try{
            //notification
            (new NotificationHelper())->admin(['admin.add.money.index','admin.add.money.pending','admin.add.money.complete','admin.add.money.canceled','admin.add.money.details','admin.add.money.approved','admin.add.money.rejected','admin.add.money.export.data'])
                                    ->mail(ActivityNotification::class, [
                                        'subject'   => $notification_content['subject'],
                                        'greeting'  => $notification_content['greeting'],
                                        'content'   => $notification_content['email_content'],
                                    ])
                                    ->push([
                                        'user_type' => "admin",
                                        'title' => $notification_content['push_title'],
                                        'desc'  => $notification_content['push_content'],
                                    ])
                                    ->adminDbContent([
                                        'type' => $notification_content['notification_type'],
                                        'title' => $notification_content['admin_db_title'],
                                        'message'  => $notification_content['admin_db_message'],
                                    ])
                                    ->send();


        }catch(Exception $e) {}

    }


    public function getZaiWallet($id, $credentials){
        $client = new Client();
        $token = $this->getAccessToken($credentials);
        $url = $credentials->url.'/users'.'/'.$id.'/wallet_accounts';

        try{
            $response = $client->request('GET',$url,[
               'headers' => [
                    'accept'    => 'application/json',
                    'authorization' => 'Bearer ' . $token,
               ],
            ]);

            return json_decode($response->getBody(), true);
        }catch(Exception $e){
            throw new Exception(_('Failed to get zai user wallet'));
        }
    }

    public function createZaiVirtualAccount($id, $credentials){
        $client = new Client();
        $token = $this->getAccessToken($credentials);
        $url = $credentials->payid_url.'/wallet_accounts'.'/'.$id.'/virtual_accounts';

        try{
            $response = $client->request('POST',$url,[
                'headers'   => [
                    'accept'    => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                ],
            ]);

            return json_decode($response->getBody(),true);
        }catch(Exception $e){
            throw new Exception(_('Failed to create zai virtual account'));
        }
    }

    public function createZaiPayId($id, $credentials, $user){
        $client = new Client();
        $token = $this->getAccessToken($credentials);
        $url = $credentials->payid_url.'/virtual_accounts'.'/'.$id.'/pay_ids';

        $body = json_encode([
            'type' => 'EMAIL',
            'details' => [
                'pay_id_name' => $user->lastname,
                'owner_legal_name' => $user->firstname .' '.$user->lastname,
            ],
            'pay_id' => strtolower(substr($user->firstname, 0, 1) . $user->lastname) . '@mydomain.com'
        ]);

        try{
            $response = $client->request('POST',$url,[
                'body' => $body,
                'headers'   => [
                    'accept'    => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                    'content-type' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(),true);
        }catch(Exception $e){
            throw new Exception(_('Failed to create zai pay id'));
        }

    }


    public function getZaiNppDetails($id, $credentials){
        $client = new Client();
        $token = $this->getAccessToken($credentials);
        $url = $credentials->url.'/wallet_accounts'.'/'.$id.'/npp_details';

        try{
            $response = $client->request('GET',$url,[
                'headers'   => [
                    'accept'    => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                ],
            ]);

            return json_decode($response->getBody(),true);
        }catch(Exception $e){
            throw new Exception(_('Failed to get zai npp details'));
        }
    }

    public function getZaiWalletFund($user, $credentials){
        $client = new Client();
        $token = $this->getAccessToken($credentials);
        $url = $credentials->url.'/testing/wallet_accounts/process_npp_payin';
        $body = json_encode([
            'crn' => $user->zai_wallet_reference,
            'payid' => $user->zai_payid->pay_id,
            'amount' => '1000000',
            "payee_name"=> $user->zai_payid->details->pay_id_name,
            'remittance_information' => 'Test npp payin'
        ]);

        try{
            $response = $client->request('PATCH',$url,[
                'body' => $body,
                'headers'   => [
                    'accept'    => 'application/json',
                    'authorization' => 'Bearer ' . $token,
                    'content-type' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(),true);
        }catch(Exception $e){
            // throw new Exception(_('Failed to get fund in zai wallet'));
        }
    }


    //for api
    public function zaiInitApi($output = null){
        if(!$output) $output = $this->output;
        $credentials = $this->getZaiCredentials($output);
        $token = $this->getAccessToken($credentials);

        $temp_data = $this->zaiJunkInsert($token, $credentials, $output);

        $user = auth()->guard(get_auth_guard())->user();
        $zai_account = $user->zai_account;
        $zai_credentials_env = $user->zai_credentials_env;
        if($credentials->mode != $zai_credentials_env){
            try {
                $card_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
                $url = route('api.user.add.money.zai.user.account', [
                    'token' => $card_token['token_auth']['token'],
                    'identifier' => $temp_data->identifier,
                ]);
                return $url;
            }catch (Exception $e) {
                //handle error
            }
        }else{
            if($output['currency']['alias'] == "zai-aud-card-automatic"){
                if($user->zai_card_account == null){
                    $card_token = $this->createZaiCardToken($token, $credentials,  $user->zai_account);
                    $url = route('api.user.add.money.zai.credit.account', [
                        'token' => $card_token['token_auth']['token'],
                        'identifier' => $temp_data->identifier,
                    ]);
                    return $url;
                }
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_card_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $alias = $temp_data->data->output->gateway->alias;
                $url = route("api.user.add.money.payment.global.success", ["gateway" => $alias]);
                $temp_data->delete();
                return $url;
            }else{
                if($user->zai_wallet == null){
                    $zai_wallet = $this->getZaiWallet($user->zai_account, $credentials);
                    $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                    $user->zai_wallet_account = $zai_wallet_id;
                    $user->save();
                }
                if($zai_credentials_env == 'sandbox'){
                    if($user->zai_virtual_account == null){
                        $zai_virtual_account = $this->createZaiVirtualAccount( $user->zai_wallet_account, $credentials);
                        $zai_virtual_id = $zai_virtual_account['id'];
                        $user->zai_virtual_account = $zai_virtual_id;
                        $user->save();
                    }
                    if($user->zai_payid == null){
                        $zai_payid = $this->createZaiPayId($user->zai_virtual_account, $credentials, $user);
                        $user->zai_payid = $zai_payid;
                        $user->save();
                    }
                    if($user->zai_wallet_reference == null){
                        $zai_npp_details = $this->getZaiNppDetails($user->zai_wallet_account, $credentials);
                        $zai_npp_reference = $zai_npp_details['wallet_accounts']['npp_details']['reference'];
                        $user->zai_wallet_reference = $zai_npp_reference;
                        $user->save();
                    }
                    $zai_fund = $this->getZaiWalletFund($user, $credentials);
                    $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                    $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                    $item = $transaction['items']['id'];
                    $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                    $output = json_decode(json_encode($output), true);
                    $inserted_id = $this->insertRecordZai($output,$trx_id);
                    $this->insertChargesZai($output,$inserted_id);
                    $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                    $this->insertDeviceZai($output,$inserted_id);
                    $alias = $temp_data->data->output->gateway->alias;
                    $url = route("api.user.add.money.payment.global.success", ["gateway" => $alias]);
                    $temp_data->delete();
                    return $url;
                }else{
                    //production mode
                    $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                    $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                    $item = $transaction['items']['id'];
                    $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                    $output = json_decode(json_encode($output), true);
                    $inserted_id = $this->insertRecordZai($output,$trx_id);
                    $this->insertChargesZai($output,$inserted_id);
                    $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                    $this->insertDeviceZai($output,$inserted_id);
                    $alias = $temp_data->data->output->gateway->alias;
                    $url = route("api.user.add.money.payment.global.success", ["gateway" => $alias]);
                    $temp_data->delete();
                    return $url;
                }
            }
        }
    }

    public function processZaiApiAccount($identifier, $zai_user_id){
        $temp_data = TemporaryData::where('identifier', $identifier)->first();
        $mode = $temp_data->data->mode;
        $credentials = $temp_data->data->credentials;
        $token = $this->getAccessToken($credentials);
        $user_id = $temp_data->data->output->wallet->user_id;
        auth()->guard('web')->loginUsingId($user_id);
        $user = User::where('id',$user_id)->first();
        $alias = $temp_data->data->output->currency->alias;
        $output = $temp_data->data->output;
        if($mode == 'sandbox'){
            //sandbox
            $zai_user = $this->createZaiUser($token, $user, $credentials);
            $user->zai_credentials_env = $mode;
            $user->zai_account = $zai_user['users']['id'];
            $user->save();
            if($alias == 'zai-aud-card-automatic'){
                //card transfer
                if($user->zai_card_account == null){
                    return true;
                }
            }else{
                //wallet transfer
                $zai_wallet = $this->getZaiWallet( $zai_user['users']['id'], $credentials);
                $zai_virtual_account = $this->createZaiVirtualAccount($zai_wallet['wallet_accounts']['id'], $credentials);
                $zai_virtual_id = $zai_virtual_account['id'];
                $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                $user->zai_wallet_account = $zai_wallet_id;
                $user->zai_virtual_account = $zai_virtual_id;
                // $user->save();
                $zai_payid = $this->createZaiPayId($zai_virtual_account['id'], $credentials, $user);
                $user->zai_payid = $zai_payid;
                $user->save();
                $zai_npp_details = $this->getZaiNppDetails($user->zai_wallet_account, $credentials);
                $zai_npp_reference = $zai_npp_details['wallet_accounts']['npp_details']['reference'];
                $user->zai_wallet_reference = $zai_npp_reference;
                $user->save();
                $zai_fund = $this->getZaiWalletFund($user, $credentials);
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $alias = $temp_data->data->output->gateway->alias;
                $url = route("api.user.add.money.payment.global.success", ["gateway" => $alias]);
                $temp_data->delete();
                return $url;
            }
        }else{
            //production
            $user->zai_account = $zai_user_id;
            $user->zai_credentials_env = $mode;
            $user->save();
            if($alias == 'zai-aud-card-automatic'){
                //card transfer
                if($user->zai_card_account == null){
                    return true;
                }
            }else{
                //wallet transfer
                $zai_wallet = $this->getZaiWallet($user->zai_account, $credentials);
                $zai_wallet_id = $zai_wallet['wallet_accounts']['id'];
                $user->zai_wallet_account = $zai_wallet_id;
                $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
                $transaction = $this->createZaiItem($temp_data, $user->zai_account, $trx_id);
                $item = $transaction['items']['id'];
                $payment = $this->createZaiPayment($temp_data,  $user->zai_wallet_account, $item);
                $output = json_decode(json_encode($output), true);
                $inserted_id = $this->insertRecordZai($output,$trx_id);
                $this->insertChargesZai($output,$inserted_id);
                $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
                $this->insertDeviceZai($output,$inserted_id);
                $alias = $temp_data->data->output->gateway->alias;
                $url = route("api.user.add.money.payment.global.success", ["gateway" => $alias]);
                $temp_data->delete();
                return $url;
            }
        }
    }
    public function processZaiApiCardAccount($card_account, $identifier){
        $temp_data = TemporaryData::where('identifier', $identifier)->first();
        $user_id = $temp_data->data->output->wallet->user_id;
        auth()->guard('web')->loginUsingId($user_id);
        $user = User::where('id',$user_id)->first();
        $user->zai_card_account = $card_account;
        $user->save();

        $trx_id = 'AM'.generate_unique_values('transactions','trx_id', 6);
        $transaction = $this->createZaiItem($temp_data, $user->zai_account,$trx_id);
        $item = $transaction['items']['id'];
        $payment = $this->createZaiPayment($temp_data,  $user->zai_card_account, $item);
        $output = json_decode(json_encode($temp_data->data->output), true);
        $inserted_id = $this->insertRecordZai($output,$trx_id);
        $this->insertChargesZai($output,$inserted_id);
        $this->adminZaiNotification($trx_id,$output,PaymentGatewayConst::STATUSSUCCESS);
        $this->insertDeviceZai($output,$inserted_id);
        $temp_data->delete();
        return true;
    }



}
