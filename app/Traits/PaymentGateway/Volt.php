<?php

// namespace App\Traits\PaymentGateway;

// use Exception;
// use Illuminate\Support\Str;
// use Jenssegers\Agent\Agent;

// use App\Models\TemporaryData;
// use Illuminate\Support\Carbon;
// use App\Models\UserNotification;
// use Illuminate\Support\Facades\DB;
// use App\Models\Admin\BasicSettings;
// use App\Constants\NotificationConst;
// use App\Http\Helpers\PaymentGateway;
// use Illuminate\Http\Client\Response;
// use Illuminate\Support\Facades\Http;
// use App\Constants\PaymentGatewayConst;
// use App\Http\Helpers\NotificationHelper;
// use App\Models\Admin\PaymentGateway as PaymentGatewayModel;
// use App\Models\Admin\PaymentGatewayCurrency;
// use App\Models\Admin\ReferralSettings;
// use App\Models\Transaction;
// use App\Models\User;
// use App\Models\User\ReferredUser;
// use App\Notifications\Admin\ActivityNotification;
// use Illuminate\Http\Client\RequestException;
// use App\Notifications\User\AddMoney\ApprovedMail;
// use App\Traits\TransactionAgent;
// use App\Traits\User\ReferBonus;
// use Illuminate\Support\Facades\Auth;

// trait Volt
// {
//     use ReferBonus, TransactionAgent;

//     public function voltInit($output)
//     {
//         if (!$output) $output = $this->output;

//         $credentials = $this->getVoltCredentials($output);

//         return $this->createVoltCheckout($credentials, $output);
//     }

//     /**
//      * create payment link and redirect to checkout page
//      * @param object $credentials
//      * @param array $output
//      */
//     public function createVoltCheckout(object $credentials, array $output)
//     {
//         $amount = get_amount($output['amount']->total_amount, null, 2);
//         $currency_code  = $output['currency']->currency_code;
//         $user = auth()->guard(get_auth_guard())->user();
//         $user_email = $user->email;
//         $ip = request()->ip() ?? false;
//         $token = $this->getVoltAccessToken($credentials);
//         $temp_record_token = generate_unique_string('temporary_datas', 'identifier', 18);
//         $this->setUrlParams("token=" . $temp_record_token);
//         $redirection = $this->getRedirection();
//         $url_parameter = $this->getUrlParams();

//         $url = $credentials->url . '/v2/payments';

//         $body = [
//             'currencyCode'             => $currency_code,
//             'amount'                    => get_amount($amount, null, 2) * 100,
//             'type'                      => "OTHER",
//             'uniqueReference'           => $temp_record_token,
//             'additionalDescription'     =>  ucwords(remove_special_char($output['type'], " ")) . " With " . $output['gateway']->name,
//             'shopper'                   => [
//                 'reference'             => $user->uid,
//                 'email'                 => $user_email,
//                 'firstName'             => $user->firstname,
//                 'lastName'              => $user->lastname,
//                 'ip'                    => $ip,
//             ],

//             'paymentSuccessUrl'           => $this->setGatewayRoute($redirection['return_url'], PaymentGatewayConst::VOLT, $url_parameter),
//             'paymentFailureUrl'           => $this->setGatewayRoute($redirection['cancel_url'], PaymentGatewayConst::VOLT, $url_parameter),
//             'paymentPendingUrl'           => $this->setGatewayRoute($redirection['return_url'], PaymentGatewayConst::VOLT, $url_parameter),
//             'paymentCancelUrl'            => $this->setGatewayRoute($redirection['cancel_url'], PaymentGatewayConst::VOLT, $url_parameter)
//         ];


//         $response = Http::withHeaders([
//             'Authorization' => "Bearer $token"
//         ])->post($url, $body)->throw(function (Response $response, RequestException $e) {
//             $message = $response->json()['message'] ?? 'Something went wrong! Please try again';
//             throw new Exception($message);
//         })->json();

//         $this->voltJunkInsert($response, $temp_record_token);
//         $redirect_url = $response['checkoutUrl'] ?? null;

//         if (!$redirect_url) throw new Exception("Something went wrong! Please try again");

//         if (request()->expectsJson()) { // API Response
//             $this->output['temp_identifier']        = $temp_record_token;
//             $this->output['redirection_response']   = $response;
//             $this->output['redirect_links']         = [];
//             $this->output['redirect_url']           = $redirect_url;
//             return $this->get();
//         }

//         return redirect()->away($redirect_url);
//     }

//     public function getVoltCredentials($output)
//     {
//         $gateway = $output['gateway'] ?? null;

//         if (!$gateway) throw new Exception(__("Payment gateway not available"));

//         $username_sample = ['Username', 'username'];
//         $password_sample = ['Password', 'password'];
//         $grant_type_sample = ['grant_type', 'grant-type', 'grant type'];
//         $client_id_sample = ['api key', 'api_key', 'client id', 'primary key'];
//         $client_secret_sample = ['client_secret', 'client secret', 'secret', 'secret key', 'secret id'];
//         $notification_secret_sample = ['notification_secret', 'notification secret', 'notification-secret'];
//         $sandbox_url_sample = ['Sandbox URL', 'sandbox-url', 'sandbox_url', 'fuzebox Url', 'fuzebox-url', 'Fuzebox_url'];
//         $production_url_sample = ['Live URL', 'live-url', 'live_url', 'Production URL', 'production_url', 'production-url'];

//         $username = PaymentGateway::getValueFromGatewayCredentials($gateway, $username_sample);
//         $password = PaymentGateway::getValueFromGatewayCredentials($gateway, $password_sample);
//         $grant_type = PaymentGateway::getValueFromGatewayCredentials($gateway, $grant_type_sample);
//         $client_id = PaymentGateway::getValueFromGatewayCredentials($gateway, $client_id_sample);
//         $client_secret = PaymentGateway::getValueFromGatewayCredentials($gateway, $client_secret_sample);
//         $notification_secret = PaymentGateway::getValueFromGatewayCredentials($gateway, $notification_secret_sample);
//         $sandbox_url = PaymentGateway::getValueFromGatewayCredentials($gateway, $sandbox_url_sample);
//         $production_url = PaymentGateway::getValueFromGatewayCredentials($gateway, $production_url_sample);

//         $mode = $gateway->env;

//         $gateway_register_mode = [
//             PaymentGatewayConst::ENV_SANDBOX => PaymentGatewayConst::ENV_SANDBOX,
//             PaymentGatewayConst::ENV_PRODUCTION => PaymentGatewayConst::ENV_PRODUCTION,
//         ];

//         if (array_key_exists($mode, $gateway_register_mode)) {
//             $mode = $gateway_register_mode[$mode];
//         } else {
//             $mode = PaymentGatewayConst::ENV_SANDBOX;
//         }

//         $url = $mode == PaymentGatewayConst::ENV_SANDBOX ? $sandbox_url : $production_url;

//         $credentials = (object) [
//             'username'              => $username,
//             'password'              => $password,
//             'grant_type'            => $grant_type,
//             'client_id'             => $client_id,
//             'client_secret'         => $client_secret,
//             'notification_secret'   => $notification_secret,
//             'url'                   => $url,
//             'mode'                  => $mode
//         ];

//         return $credentials;
//     }

//     public function getVoltAccessToken(object $credentials)
//     {
//         $url = $credentials->url . '/oauth';

//         $body = [
//             'grant_type'        => $credentials->grant_type,
//             'client_id'         => $credentials->client_id,
//             'client_secret'     => $credentials->client_secret,
//             'username'          => $credentials->username,
//             'password'          => $credentials->password
//         ];

//         $response = Http::post($url, $body)->throw(function (Response $response, RequestException $e) {
//             $message = $response->json()['message'] ?? 'Something went wrong! Please try again';
//             throw new Exception($message);
//         })->json();

//         return $response['access_token'] ?? null;
//     }

//     public function voltJunkInsert($response, $temp_identifier)
//     {
//         $output = $this->output;

//         $data = [
//             'gateway'           => $output['gateway']->id,
//             'currency'          => $output['currency']->id,
//             'amount'            => json_decode(json_encode($output['amount']), true),
//             'response'          => $response,
//             'wallet_table'      => $output['wallet']->getTable(),
//             'wallet_id'         => $output['wallet']->id,
//             'creator_table'     => auth()->guard(get_auth_guard())->user()->getTable(),
//             'creator_id'        => auth()->guard(get_auth_guard())->user()->id,
//             'creator_guard'     => get_auth_guard(),
//         ];

//         return TemporaryData::create([
//             'type'          => PaymentGatewayConst::VOLT,
//             'identifier'    => $temp_identifier,
//             'data'          => $data
//         ]);
//     }

//     /**
//      * callback success response
//      * @param array $output
//      */
//     public function voltSuccess($output)
//     {
//         $output['capture']  = $output['tempData']['data']->response ?? "";
//         $output['callback_ref'] = $output['tempData']['identifier'];

//         if (!$this->searchWithReferenceInTransaction($output['callback_ref'])) {
//             try {
//                 $this->createVoltTransaction($output, PaymentGatewayConst::STATUSPENDING, false);
//             } catch (Exception $e) {
//                 throw new Exception($e->getMessage());
//             }
//         }
//     }


//     public function createVoltTransaction($output, $status, $temp_remove = true)
//     {
//         $basic_setting = BasicSettings::first();
//         if ($this->predefined_user) {
//             $user = $this->predefined_user;
//         } else {
//             $user = auth()->guard(get_auth_guard())->user();
//         }
//         $trx_id = 'AM' . getTrxNum();
//         $inserted_id = $this->insertRecordVolt($output, $trx_id, $status);
//         $this->insertChargesVolt($output, $inserted_id);
//         $this->insertDeviceVolt($output, $inserted_id);
//         $this->adminNotification($trx_id,$output,$status);

//         if ($temp_remove) $this->removeTempDataVolt($output);

//         if ($this->requestIsApiUser()) {
//             // logout user
//             $api_user_login_guard = $this->output['api_login_guard'] ?? null;
//             if ($api_user_login_guard != null) {
//                 auth()->guard($api_user_login_guard)->logout();
//             }
//         }
//         try {
//             if ($basic_setting->email_notification == true) {
//                 $user->notify(new ApprovedMail($user, $output, $trx_id));
//             }
//         } catch (Exception $e) {
//         }
//     }


//     public function insertRecordVolt($output, $trx_id, $status)
//     {
//         $trx_id = $trx_id;
//         DB::beginTransaction();

//         try {
//             if ($this->predefined_user) {
//                 $user = $this->predefined_user;
//             } else {
//                 $user = auth()->guard(get_auth_guard())->user();
//             }

//             $id = DB::table('transactions')->insertGetId([
//                 'user_id'                       => $user->id,
//                 'user_wallet_id'                => $output['wallet']->id,
//                 'payment_gateway_currency_id'   => $output['currency']->id,
//                 'type'                          => $output['type'],
//                 'trx_id'                        => $trx_id,
//                 'request_amount'                => $output['amount']->requested_amount,
//                 'payable'                       => $output['amount']->total_amount,
//                 'available_balance'             => $output['wallet']->balance + $output['amount']->requested_amount,
//                 'remark'                        => ucwords(remove_speacial_char(PaymentGatewayConst::TYPEADDMONEY, " ")) . " With " . $output['gateway']->name,
//                 'details'                       => json_encode(['gateway_response' => $output['capture']]),
//                 'status'                        => $status,
//                 'callback_ref'                  => $output['callback_ref'] ?? null,
//                 'attribute'                     => PaymentGatewayConst::SEND,
//                 'created_at'                    => now()
//             ]);

//             if ($status === PaymentGatewayConst::STATUSSUCCESS) {
//                 $this->updateWalletBalanceVolt($output);
//             }

//             DB::commit();
//         } catch (Exception $e) {
//             DB::rollBack();
//             throw new Exception(__("Something went wrong! Please try again."));
//         }
//         return $id;
//     }

//     public function updateWalletBalanceVolt($output)
//     {
//         $update_amount = $output['wallet']->balance + $output['amount']->requested_amount;
//         $output['wallet']->update([
//             'balance'       => $update_amount,
//         ]);
//     }

//     public function insertChargesVolt($output, $id)
//     {
//         if ($this->predefined_user) {
//             $user = $this->predefined_user;
//         } else {
//             $user = auth()->guard(get_auth_guard())->user();
//         }

//         DB::beginTransaction();
//         try {
//             DB::table('transaction_charges')->insert([
//                 'transaction_id'    => $id,
//                 'percent_charge'    => $output['amount']->percent_charge,
//                 'fixed_charge'      => $output['amount']->fixed_charge,
//                 'total_charge'      => $output['amount']->total_charge,
//                 'created_at'        => now(),
//             ]);

//             DB::commit();

//             //notification
//             $notification_content = [
//                 'title'         => __("Add Money"),
//                 'message'       => __("Your Wallet") . " (" . $output['wallet']->currency->code . ")  " . __("balance  has been added") . " " . $output['amount']->requested_amount . ' ' . $output['wallet']->currency->code,
//                 'time'          => Carbon::now()->diffForHumans(),
//                 'image'         =>  get_image($user->image, 'user-profile')
//             ];

//             UserNotification::create([
//                 'type'      => NotificationConst::BALANCE_ADDED,
//                 'user_id'  =>  $user->id,
//                 'message'   => $notification_content,
//             ]);
//         } catch (Exception $e) {
//             DB::rollBack();
//             throw new Exception(__("Something went wrong! Please try again."));
//         }
//     }

//     public function insertDeviceVolt($output, $id)
//     {
//         $client_ip = request()->ip() ?? false;
//         $location = geoip()->getLocation($client_ip);
//         $agent = new Agent();

//         // $mac = exec('getmac');
//         // $mac = explode(" ",$mac);
//         // $mac = array_shift($mac);
//         $mac = "";

//         DB::beginTransaction();
//         try {
//             DB::table("transaction_devices")->insert([
//                 'transaction_id' => $id,
//                 'ip'            => $client_ip,
//                 'mac'           => $mac,
//                 'city'          => $location['city'] ?? "",
//                 'country'       => $location['country'] ?? "",
//                 'longitude'     => $location['lon'] ?? "",
//                 'latitude'      => $location['lat'] ?? "",
//                 'timezone'      => $location['timezone'] ?? "",
//                 'browser'       => $agent->browser() ?? "",
//                 'os'            => $agent->platform() ?? "",
//             ]);
//             DB::commit();
//         } catch (Exception $e) {
//             DB::rollBack();
//             throw new Exception(__("Something went wrong! Please try again."));
//         }
//     }

//     // public function adminVoltNotification($trx_id,$output,$status){
//     //     if(!empty($this->predefined_user)) {
//     //         $user = $this->predefined_user;
//     //     }elseif(Auth::guard(userGuard()['guard'])->check()){
//     //         $user = auth()->guard(userGuard()['guard'])->user();
//     //     }
//     //     $exchange_rate = " 1 ". $output['amount']['default_currency'].' = '. get_amount($output['amount']['sender_cur_rate'],$output['amount']['sender_cur_code']);
//     //     if($status == PaymentGatewayConst::STATUSSUCCESS){
//     //         $status ="success";
//     //     }elseif($status == PaymentGatewayConst::STATUSPENDING){
//     //         $status ="Pending";
//     //     }elseif($status == PaymentGatewayConst::STATUSHOLD){
//     //         $status ="Hold";
//     //     }elseif($status == PaymentGatewayConst::STATUSWAITING){
//     //         $status ="Waiting";
//     //     }elseif($status == PaymentGatewayConst::STATUSPROCESSING){
//     //         $status ="Processing";
//     //     }

//     //     $notification_content = [
//     //         //email notification
//     //         'subject' =>__('Add Money'),
//     //         'greeting' =>__("Add Money Via!")." ".$output['currency']['name'],
//     //         'email_content' =>__("web_trx_id")." : ".$trx_id."<br>".__("request Amount")." : ".get_amount($output['amount']['requested_amount'],$output['amount']['default_currency'])."<br>".__("Exchange Rate")." : ". $exchange_rate."<br>".__("Fees & Charges")." : ". get_amount($output['amount']['will_get'],$output['amount']['default_currency'])."<br>".__("Total Payable Amount")." : ".get_amount($output['amount']['total_amount'],$output['amount']['sender_cur_code'])."<br>".__("Status")." : ".__($status),
//     //         //push notification
//     //         'subject' =>__('Add Money'),
//     //         'push_content' => __('web_trx_id')." ".$trx_id." ". __('Add Money').' '.$output['amount']['requested_amount'].' '.$output['amount']['default_currency'].' '.__('By').' '.$output['currency']['name'].' ('.$user->username.')',

//     //         //admin db notification
//     //         'notification_type' =>  NotificationConst::ADD_MONEY,
//     //         'trx_id' =>  $trx_id,
//     //         'admin_db_title' =>  'Add Money',
//     //         'admin_db_message' => 'Add Money'.' '.$output['amount']['requested_amount'].' '.$output['amount']['default_currency'].' '.'By'.' '. $output['currency']['name'].' ('.$user->username.')'
//     //     ];

//     //     try{
//     //         //notification
//     //         (new NotificationHelper())->admin(['admin.add.money.index','admin.add.money.pending','admin.add.money.complete','admin.add.money.canceled','admin.add.money.details','admin.add.money.approved','admin.add.money.rejected','admin.add.money.export.data'])
//     //                                 ->mail(ActivityNotification::class, [
//     //                                     'subject'   => $notification_content['subject'],
//     //                                     'greeting'  => $notification_content['greeting'],
//     //                                     'content'   => $notification_content['email_content'],
//     //                                 ])
//     //                                 ->push([
//     //                                     'user_type' => "admin",
//     //                                     'title' => $notification_content['push_title'],
//     //                                     'desc'  => $notification_content['push_content'],
//     //                                 ])
//     //                                 ->adminDbContent([
//     //                                     'type' => $notification_content['notification_type'],
//     //                                     'title' => $notification_content['admin_db_title'],
//     //                                     'message'  => $notification_content['admin_db_message'],
//     //                                 ])
//     //                                 ->send();


//     //     }catch(Exception $e) {}

//     // }

//     public function removeTempDataVolt($output)
//     {
//         TemporaryData::where("identifier", $output['tempData']['identifier'])->delete();
//     }


//     public function isVolt($gateway)
//     {
//         $search_keyword = ['Volt', 'volt', 'volt gateway', 'volt payment gateway'];
//         $gateway_name = $gateway->name;

//         $search_text = Str::lower($gateway_name);
//         $search_text = preg_replace("/[^A-Za-z0-9]/", "", $search_text);
//         foreach ($search_keyword as $keyword) {
//             $keyword = Str::lower($keyword);
//             $keyword = preg_replace("/[^A-Za-z0-9]/", "", $keyword);
//             if ($keyword == $search_text) {
//                 return true;
//                 break;
//             }
//         }
//         return false;
//     }


//     /**
//      * volt webhook response
//      * @param array $response_data
//      * @param \App\Models\Admin\PaymentGateway $gateway
//      */
//     public function voltCallbackResponse(array $response_data, PaymentGatewayModel $gateway)
//     {
//         $output = $this->output;
//         $reference = $response_data['reference'];
//         $status = $response_data['status'];

//         //verify signature START -----
//         $credentials = $this->getVoltCredentials(['gateway' => $gateway]);
//         $notification_secret = $credentials->notification_secret;

//         $user_agent = request()->header('user-agent') ?? '';
//         $volt_timed = request()->header('x-volt-timed') ?? '';
//         $volt_signed = request()->header('x-volt-signed') ?? '';
//         $body = request()->getContent() ?? '';

//         preg_match('/Volt\/([\d.]+)/', $user_agent, $matches);
//         $version = $matches[1] ?? '';
//         $check_string = "{$body}|{$volt_timed}|{$version}";
//         $hash = hash_hmac('sha256', $check_string, $notification_secret);

//         if ($hash != $volt_signed) {
//             return false;
//         }
//         // verify signature END -----------------------------

//         $temp_data = TemporaryData::where('identifier', $reference)->first();
//         // if transaction is already exists need to update status, balance & response data
//         $transaction = Transaction::where('callback_ref', $reference)->first();
//         if ($temp_data) {
//             $gateway_currency_id = $temp_data->data->currency ?? null;
//             $gateway_currency = PaymentGatewayCurrency::find($gateway_currency_id);
//             if ($gateway_currency) {
//                 $requested_amount = $temp_data['data']->amount->requested_amount ?? 0;
//                 $validator_data = [
//                     $this->currency_input_name      => $gateway_currency->alias,
//                     $this->amount_input             => $requested_amount
//                 ];
//                 $get_wallet_model = PaymentGatewayConst::registerWallet()[$temp_data->data->creator_guard];
//                 $user_wallet = $get_wallet_model::find($temp_data->data->wallet_id);
//                 $this->predefined_user_wallet = $user_wallet;
//                 $this->predefined_guard = $user_wallet->user->modelGuardName();
//                 $this->predefined_user = $user_wallet->user;
//                 $this->output['tempData']  = $temp_data;
//             }
//             $this->request_data = $validator_data;
//             $this->gateway();
//         }

//         $output = $this->output;
//         $output['callback_ref'] = $reference;
//         $output['capture']      = $response_data;

//         if ($transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS) {
//             $update_data = json_decode(json_encode($transaction->details), true);
//             $update_data['gateway_response']    = $response_data;
//             if ($this->predefined_user) {
//                 $user = $this->predefined_user;
//             } else {
//                 $user = auth()->guard(get_auth_guard())->user();
//             }
//             if ($status == "COMPLETED") {
//                 $transaction->update([
//                     'status'    => PaymentGatewayConst::STATUSSUCCESS,
//                     'details'   => $update_data
//                 ]);
//                 $this->checkForReferBonus($user, $output);
//                 $this->updateWalletBalanceVolt($output);
//             } elseif ($status == "PENDING") {
//                 $transaction->update([
//                     'status'        => PaymentGatewayConst::STATUSPENDING,
//                     'details'       => $update_data
//                 ]);
//             } else {
//                 $transaction->update([
//                     'status'        => PaymentGatewayConst::STATUSREJECTED,
//                     'details'       => $update_data
//                 ]);
//             }
//         }

//         if (!$transaction) {
//             if ($status == "COMPLETED") {
//                 $this->checkForReferBonus($user, $output['wallet']);
//                 $this->createVoltTransaction($output, PaymentGatewayConst::STATUSSUCCESS, false);
//             } elseif ($status == "PENDING") {
//                 $this->createVoltTransaction($output, PaymentGatewayConst::STATUSPENDING, false);
//             } else {
//                 $this->createVoltTransaction($output, PaymentGatewayConst::STATUSREJECTED, false);
//             }
//         }
//     }

//     //for api
//     public function voltInitApi($output = null)
//     {
//         if (!$output) $output = $this->output;
//         $credentials = $this->getVoltCredentials($output);
//         return $this->createVoltCheckout($credentials, $output);
//     }
// }
