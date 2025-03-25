<?php

namespace App\Traits\PaymentGateway;

use Exception;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;
use App\Models\TemporaryData;
use Illuminate\Support\Carbon;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use App\Models\Admin\BasicSettings;
use App\Constants\NotificationConst;
use App\Http\Helpers\PaymentGateway;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Constants\PaymentGatewayConst;
use App\Http\Helpers\NotificationHelper;
use Illuminate\Http\Client\RequestException;
use App\Notifications\Admin\ActivityNotification;
use App\Notifications\User\AddMoney\ApprovedMail;

trait Azupay
{

    public function azupayInit($output)
    {
        if (!$output) $output = $this->output;

        $credentials = $this->getAzupayCredentials($output);

        return $this->createAzupayCheckout($credentials, $output);
    }

    public function getAzupayCredentials($output)
    {
        $gateway = $output['gateway'] ?? null;

        if (!$gateway) throw new Exception(__("Payment gateway not available"));

        $client_id_sample = ['ClientID', 'clientid', 'client_id', 'client-id'];
        $secret_key_sample = ['Secret Key', 'secretkey', 'secret_key', 'secret-key'];
        $hmac_key_sample = ['HMAC Key', 'hmackey', 'hmac_key', 'hamc-key'];
        $production_url_sample = ['Production URL', 'production_url', 'production-url'];
        $sandbox_url_sample = ['Sandbox URL', 'sandbox-url', 'sandbox_url', 'UAT URL', 'uat-url', 'uat_url'];

        $client_id = PaymentGateway::getValueFromGatewayCredentials($gateway, $client_id_sample);
        $secret_key = PaymentGateway::getValueFromGatewayCredentials($gateway, $secret_key_sample);
        $hmac_key = PaymentGateway::getValueFromGatewayCredentials($gateway, $hmac_key_sample);
        $production_url = PaymentGateway::getValueFromGatewayCredentials($gateway, $production_url_sample);
        $sandbox_url = PaymentGateway::getValueFromGatewayCredentials($gateway, $sandbox_url_sample);
        $mode = $gateway->env;
        $gateway_register_mode = [
            PaymentGatewayConst::ENV_SANDBOX => PaymentGatewayConst::ENV_SANDBOX,
            PaymentGatewayConst::ENV_PRODUCTION => PaymentGatewayConst::ENV_PRODUCTION
        ];

        if (array_key_exists($mode, $gateway_register_mode)) {
            $mode = $gateway_register_mode[$mode];
        } else {
            $mode = PaymentGatewayConst::ENV_SANDBOX;
        }

        $url = $mode == PaymentGatewayConst::ENV_SANDBOX ? $sandbox_url : $production_url;

        $credentials = (object) [
            'client_id' => $client_id,
            'secret_key' => $secret_key,
            'hmac_key' => $hmac_key,
            'url' => $url,
            'mode' => $mode
        ];

        return $credentials;
    }

    /**
     * create payment link and redirect to checkout page
     * @param object $credentials
     * @param array $output
     */
    public function createAzupayCheckout(object $credentials, array $output)
    {
        $amount = (float) get_amount($output['amount']->total_amount, null, 2);
        $temp_record_token = generate_unique_string('temporary_datas', 'identifier', 18);
        $this->setUrlParams("token=" . $temp_record_token);
        $redirection = $this->getRedirection();
        $url_parameter = $this->getUrlParams();
        $redirectURL = urlencode($this->setGatewayRoute($redirection['return_url'], PaymentGatewayConst::AZUPAY, $url_parameter));
        $cancelRedirectURL = urlencode($this->setGatewayRoute($redirection['cancel_url'], PaymentGatewayConst::AZUPAY, $url_parameter));
        $url = $credentials->url . "/paymentRequest";


        $body = [
            'PaymentRequest' => [
                'clientId' => $credentials->client_id,
                'clientTransactionId' => $temp_record_token,
                'paymentAmount' => $amount,
                'paymentDescription' => ucwords(remove_special_char($output['type'], " ")) . " With " . $output['gateway']->name,
                'multiPayment' => true,
                'paymentNotification' => [
                    'paymentNotificationEndpointUrl' =>  $this->setGatewayRoute($redirection['callback_url'], PaymentGatewayConst::AZUPAY, $url_parameter),
                    'paymentNotificationAuthorizationHeaderValue' => $temp_record_token,
                ]
            ]

        ];

        $bodyJson = json_encode($body);
        $hmacKey = $credentials->hmac_key;
        $signature = hash_hmac('sha256', $bodyJson, $hmacKey);

        $response = Http::withHeaders([
            'Authorization' => $credentials->secret_key,
            'Content-Type' => 'application/json',
            'x-hmac-signature' => $signature,
        ])->post($url, $body)->throw(function (Response $response, RequestException $e) {
            $message = $response->json()['message'] ?? 'Something went wrong! Please try again';
            throw new Exception($message);
        })->json();

        $this->azupayJunkInsert($response, $temp_record_token);
        $checkout_url = $response['PaymentRequest']['checkoutUrl'] ?? null;

        if (!$checkout_url) {
            throw new Exception('Something went wrong! Please try again');
        }

        $redirect_url = $checkout_url . "?redirectURL={$redirectURL}&cancelRedirectURL={$cancelRedirectURL}";

        if (request()->expectsJson()) {
            $this->output['temp_identifier'] = $temp_record_token;
            $this->output['redirection_response'] = $response;
            $this->output['redirect_links'] = [];
            $this->output['redirect_url'] = $redirect_url;
            return $this->get();
        }

        return redirect()->away($redirect_url);
    }

    public function azupayJunkInsert($response, $temp_identifier)
    {
        $output = $this->output;
        $data = [
            'gateway'       => $output['gateway']->id,
            'currency'      => $output['currency']->id,
            'amount'        => json_decode(json_encode($output['amount']), true),
            'response'      => $response,
            'wallet_table'  => $output['wallet']->getTable(),
            'wallet_id'     => $output['wallet']->id,
            'creator_table' => auth()->guard(get_auth_guard())->user()->getTable(),
            'creator_id'    => auth()->guard(get_auth_guard())->user()->id,
            'creator_guard' => get_auth_guard(),
        ];

        return TemporaryData::create([
            'type'          => PaymentGatewayConst::AZUPAY,
            'identifier'    => $temp_identifier,
            'data'          => $data
        ]);
    }

    public function azupaySuccess($output)
    {
        $output['capture'] = $output['tempData']['data']->response ?? "";
        $output['callback_ref'] = $output['tempData']['identifier'];
        if (!$this->searchWithReferenceInTransaction($output['callback_ref'])) {
            try {
                $this->createAzupayTransaction($output, PaymentGatewayConst::STATUSPENDING, false);
            } catch (Exception $e) {
                throw new Exception($e->getMessage());
            }
        }
    }

    public function createAzupayTransaction($output, $status, $temp_remove = true){
        $basic_setting = BasicSettings::first();

        if($this->predefined_user) {
            $user = $this->predefined_user;
        } else {
            $user = auth()->guard(get_auth_guard())->user();
        }
        $trx_id = 'AM' . getTrxNum();
        $inserted_id = $this->insertRecordAzupay($output, $trx_id, $status);
        $this->insertChargesAzupay($output, $inserted_id);
        $this->insertDeviceAzupay($output, $inserted_id);
        $this->adminAzupayNotification($trx_id, $output, PaymentGatewayConst::STATUSSUCCESS);

        if($temp_remove){
            $this->removeTempDataAzupay($output);
        }

        if($this->requestIsApiUser()){
            $api_user_login_guard = $this->output['api_user_login_guard'] ?? null;

            if($api_user_login_guard != null){
                auth()->guard($api_user_login_guard)->logout();
            }
        }

        try{
            if($basic_setting->email_notification == true){
                $user->notify(new ApprovedMail ($user, $output, $trx_id));
            }
        } catch(Exception $e){
        }
    }

    public function insertRecordAzupay($output, $trx_id, $status){
        $trx_id = $trx_id;
        DB::beginTransaction();

        try{
            if($this->predefined_user){
                $user = $this->predefined_user;
            } else {
                $user = auth()->guard(get_auth_guard())->user();
            }

            $id = DB::table('transactions')->insertGetId([
               'user_id'        => $user->id,
               'user_wallet_id' => $output['wallet']->id,
               'payment_gateway_currency_id'  => $output['currency']->id,
               'type'           => $output['type'],
               'trx_id'         => $trx_id,
               'request_amount' => $output['amount']->requested_amount,
               'payable'        => $output['amount']->total_amount,
               'available_balance' => $output['wallet']->balance + $output['amount']->requested_amount,
               'remark'                        => ucwords(remove_speacial_char(PaymentGatewayConst::TYPEADDMONEY, " ")) . " With " . $output['gateway']->name,
               'details'         => json_encode(['gateway_response' => $output['capture']]),
               'status'          => $status,
               'callback_ref'    => $output['callback_ref'] ?? null,
               'attribute'       => PaymentGatewayConst::SEND,
               'created_at'      => now(),
            ]);

            if($status === PaymentGatewayConst::STATUSSUCCESS){
                $this->updateWalletBalanceAzupay($output);
            }

            DB::commit();
        }catch (Exception $e){
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
        return $id;
    }

    public function updateWalletBalanceAzupay($output){
        $update_amount = $output['wallet']->balance + $output['amount']->requested_amount;
        $output['wallet']->update([
            'balance' => $update_amount
        ]);
    }

    public function insertChargesAzupay($output, $id){
        if($this->predefiend_user){
            $user = $this->predefined_user;
        } else {
            $user = auth()->guard(get_auth_guard())->user();
        }

        DB::beginTransaction();

        try{
            DB::table('transaction_charges')->insert([
                'transaction_id'    => $id,
                'percent_charge'    => $output['amount']->percent_charge,
                'fixed_charge'      => $output['amount']->fixed_charge,
                'total_charge'      => $output['amount']->total_charge,
                'created_at'        => now()
            ]);

            DB::commit();

            //notification
            $notification_content = [
                'title'         => __('Add Money'),
                'message'       => __("Your Wallet") . " (" . $output['wallet']->currency->code . ")  " . __("balance  has been added") . " " . $output['amount']->requested_amount . ' ' . $output['wallet']->currency->code,
                'time'          => Carbon::now()->diffForHumans(),
                'image'         => get_image($user->image, 'user-profile')
            ];

            UserNotification::create([
                'type'      => NotificationConst::BALANCE_ADDED,
                'user_id'   => $user->id,
                'message'   => $notification_content
            ]);
        }catch(Exception $e){
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
    }

    public function insertDeviceAzupay($output, $id)
    {
        $client_ip = request()->ip() ?? false;
        $location = geoip()->getLocation($client_ip);
        $agent = new Agent();
        $mac = "";

        DB::beginTransaction();
        try{
            DB::table("transaction_devices")->insert([
                'transaction_id'     => $id,
                'ip'                 => $client_ip,
                'mac'                => $mac,
                'city'               => $location['city'] ?? "",
                'country'            => $location['country'] ?? "",
                'longitude'          => $location['lon'] ?? "",
                'latitude'      => $location['lat'] ?? "",
                'timezone'      => $location['timezone'] ?? "",
                'browser'       => $agent->browser() ?? "",
                'os'            => $agent->platform() ?? "",
            ]);
        }catch (Exception $e){
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
    }

    public function adminAzupayNotification($trx_id, $output, $status){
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

    public function removeTempDataAzupay($output){
        TemporaryData::where("identifier", $output['tempData']['identifier'])->delete();
    }

    public function isAzupay($gateway){
        $search_keyword = ['Azupay', 'azupay', 'AZUPAY', 'azupay gateway', 'azupay payment gateway'];
        $gateway_name = $gateway->name;

        $search_text = Str::lower($gateway_name);
        $search_text = preg_replace("/[^A-Za-z0-9]/", "", $search_text);
        foreach ($search_keyword as $keyword) {
            $keyword = Str::lower($keyword);
            $keyword = preg_replace("/[^A-Za-z0-9]/", "", $keyword);
            if ($keyword == $search_text) {
                return true;
                break;
            }
        }
        return false;
    }
}
