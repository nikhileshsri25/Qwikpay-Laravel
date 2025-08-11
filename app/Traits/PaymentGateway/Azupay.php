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
use App\Models\Admin\FraudCheck;
use App\Models\Admin\PaymentGatewayCurrency;
use App\Models\Transaction;
use App\Models\User\PaymentAgreement;
use Illuminate\Http\Client\RequestException;
use App\Notifications\Admin\ActivityNotification;
use App\Notifications\User\AddMoney\ApprovedMail;
use App\Traits\TransactionAgent;
use App\Traits\User\ReferBonus;

trait Azupay
{
    use ReferBonus, TransactionAgent;

    public function azupayInit($output)
    {
        if (!$output) $output = $this->output;
        $user = auth()->user();
        $credentials = $this->getAzupayCredentials($output);
        $bank_info = DB::table('transactions')
            ->select(
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.bsb')) AS bsb"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.accountNumber')) AS account_number"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.fullLegalAccountName')) AS name")
            )
            ->where('user_id', auth()->id())
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.bsb')"))
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.accountNumber')"))
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.fullLegalAccountName')"))
            ->distinct()
            ->get();

        foreach ($bank_info as $info) {
            $exists = PaymentAgreement::where('bsb', $info->bsb)
                ->where('account_number', $info->account_number)
                ->exists();

            if (!$exists) {
                $url = $credentials->url . "/paymentAgreement";
                $body = [
                    'PaymentAgreement' => [
                        'additionalDetails' => [
                            'authMethod'   => 'PASSWORD',
                            'channelType'  => 'OTHER',
                            'userID'       => $user->username,
                            'customerNumber' => $user->uid,
                        ],
                        'payerDetails' => [
                            'name' => $user->fullname,
                            'bankAccountDetails' => [
                                'bsb'          => $info->bsb,
                                'accountNumber' => $info->account_number,
                            ],
                        ],
                        'paymentAgreementType' => 'OTHER SERVICE',
                        'agreementDetails' => [
                            'variableAgreementDetails' => [
                                'frequency'  => 'ADHOC',
                                'startDate'  => now()->format('Y-m-d'),
                                'maximumAmount' => '250.00',
                            ],
                        ],
                        'clientId'            => $credentials->client_id,
                        'clientTransactionId' => generate_unique_string('temporary_datas', 'identifier', 18),
                        'description'         => 'Establishes a payment agreement to securely add funds to the Qwikpay wallet.',
                    ]
                ];

                $body_json = json_encode($body);
                $hmac_key = $credentials->hmac_key;
                $signature = hash_hmac('sha256', $body_json, $hmac_key);

                $response = Http::withHeaders([
                    'Authorization' => $credentials->secret_key,
                    'Content-Type'  => 'application/json',
                    'x-hmac-signature' => $signature,
                ])->post($url, $body)->throw(function (Response $response, RequestException $e) {
                    $message = $response->json()['message'] ?? 'Something went wrong! Please try again';

                    throw new Exception($message);
                })->json();

                $status = $response['PaymentAgreementStatus']['status'];
                if ($status === 'CREATED' || $status === 'ACTIVE') {
                    PaymentAgreement::create([
                        'bsb'   => $info->bsb,
                        'account_number' => $info->account_number,
                        'gateway_response' => $response ?? null
                    ]);
                }
            }
        }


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

        if ($this->predefined_user) {
            $user = $this->predefined_user;
        } else {
            $user = auth()->guard(get_auth_guard())->user();
        }

        $body = [
            'PaymentRequest' => [
                'clientId' => $credentials->client_id,
                'clientTransactionId' => $temp_record_token,
                'paymentAmount' => $amount,
                'paymentDescription' => ucwords(remove_special_char($output['type'], " ")) . " to Qwikpay Wallet",
                'payID'         => $user->username . "@qwikpay.com.au",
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

    public function createAzupayTransaction($output, $status, $temp_remove = true)
    {
        if ($this->predefined_user) {
            $user = $this->predefined_user;
        } else {
            $user = auth()->guard(get_auth_guard())->user();
        }

        $trx_id = 'AM' . getTrxNum();
        $inserted_id = $this->insertRecordAzupay($output, $trx_id, $status);
        $this->insertChargesAzupay($output, $inserted_id);
        $this->insertDeviceAzupay($output, $inserted_id);

        if ($temp_remove) {
            $this->removeTempDataAzupay($output);
        }

        if ($this->requestIsApiUser()) {
            $api_user_login_guard = $this->output['api_user_login_guard'] ?? null;

            if ($api_user_login_guard != null) {
                auth()->guard($api_user_login_guard)->logout();
            }
        }
    }

    public function insertRecordAzupay($output, $trx_id, $status)
    {
        $trx_id = $trx_id;
        DB::beginTransaction();

        try {
            if ($this->predefined_user) {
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
                'remark'          => ucwords(remove_speacial_char(PaymentGatewayConst::TYPEADDMONEY, " ")) . " With " . $output['gateway']->name,
                'details'         => json_encode(['gateway_response' => $output['capture']]),
                'status'          => $status,
                'callback_ref'    => $output['callback_ref'] ?? null,
                'attribute'       => PaymentGatewayConst::SEND,
                'created_at'      => now(),
            ]);

            DB::commit();

            if ($status === PaymentGatewayConst::STATUSSUCCESS) {
                $transaction = Transaction::find($id);
                $check_score = $this->checkRiskScore($transaction);
                $update_data = json_decode(json_encode($transaction->details), true);
                if ($check_score['success']) {
                    $update_data['fraud_check_response']    = $check_score;
                    if (isset($check_score['data']['risk_score']) && $check_score['data']['risk_score'] >= 0 && $check_score['data']['risk_score'] <= 40) {
                        $transaction->update([
                            'status' => PaymentGatewayConst::STATUSSUCCESS,
                            'details' => $update_data
                        ]);
                        $this->updateWalletBalanceAzupay($output);
                        $this->checkForReferBonus($user, $output);
                        $trx_id = $transaction->trx_id;
                        $this->adminNotification($trx_id, $output, PaymentGatewayConst::STATUSSUCCESS);
                        try {
                            $basic_setting = BasicSettings::first();
                            if ($basic_setting->email_notification == true) {
                                $user->notify(new ApprovedMail($user, $output, $trx_id));
                            }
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
                        } catch (Exception $e) {
                        }
                    } else {
                        $transaction->update([
                            'status' => PaymentGatewayConst::STATUSWAITING,
                            'remark' => 'Transaction is waiting, due to fraud net risk score',
                            'details' => $update_data
                        ]);
                        $transaction->user->update([
                            'fraud_status' => true,
                            'fraud_remarks' => 'High risk transaction detected by fraud monitoring system.',
                        ]);
                    }
                }
            }
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
        return $id;
    }

    public function updateWalletBalanceAzupay($output)
    {
        $update_amount = $output['wallet']->balance + $output['amount']->requested_amount;
        $output['wallet']->update([
            'balance' => $update_amount
        ]);
    }

    public function insertChargesAzupay($output, $id)
    {
        if ($this->predefined_user) {
            $user = $this->predefined_user;
        } else {
            $user = auth()->guard(get_auth_guard())->user();
        }

        DB::beginTransaction();

        try {
            DB::table('transaction_charges')->insert([
                'transaction_id'    => $id,
                'percent_charge'    => $output['amount']->percent_charge,
                'fixed_charge'      => $output['amount']->fixed_charge,
                'total_charge'      => $output['amount']->total_charge,
                'created_at'        => now()
            ]);

            DB::commit();
        } catch (Exception $e) {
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
        try {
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
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception(__("Something went wrong! Please try again."));
        }
    }

    public function removeTempDataAzupay($output)
    {
        TemporaryData::where("identifier", $output['tempData']['identifier'])->delete();
    }

    public function isAzupay($gateway)
    {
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

    public function azupayCallbackResponse($reference, $callback_data, $output = null)
    {
        if (!$output) $output = $this->output;
        $status = $callback_data['PaymentRequestStatus']['status'] ?? null;
        $temp_data = TemporaryData::where('identifier', $reference)->first();
        $transaction = Transaction::where('callback_ref', $reference)->first();

        if ($temp_data) {
            $gateway_currency_id = $temp_data->data->currency ?? null;
            $gateway_currency = PaymentGatewayCurrency::find($gateway_currency_id);
            if ($gateway_currency) {
                $requested_amount = $temp_data['data']->amount->requested_amount ?? 0;
                $validator_data = [
                    $this->currency_input_name      => $gateway_currency->alias,
                    $this->amount_input             => $requested_amount
                ];
                $get_wallet_model = PaymentGatewayConst::registerWallet()[$temp_data->data->creator_guard];
                $user_wallet = $get_wallet_model::find($temp_data->data->wallet_id);
                $this->predefined_user_wallet = $user_wallet;
                $this->predefined_guard = $user_wallet->user->modelGuardName();
                $this->predefined_user = $user_wallet->user;
                $this->output['tempData']  = $temp_data;
            }
            $this->request_data = $validator_data;
            $this->gateway();
        }

        $output['callback_ref'] = $reference;
        $output['capture']      = $callback_data;

        if ($transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['gateway_response']    = $callback_data;
            if ($this->predefined_user) {
                $user = $this->predefined_user;
            } else {
                $user = auth()->guard(get_auth_guard())->user();
            }
            if ($status == "COMPLETE") {
                $check_score = $this->checkRiskScore($transaction);
                $update_data['fraud_check_response']    = $check_score;
                if ($check_score['success']) {
                    if (isset($check_score['data']['risk_score']) && $check_score['data']['risk_score'] >= 0 && $check_score['data']['risk_score'] <= 40) {
                        $transaction->update([
                            'status' => PaymentGatewayConst::STATUSSUCCESS,
                            'details' => $update_data
                        ]);
                        $this->updateWalletBalanceAzupay($output);
                        $this->checkForReferBonus($user, $output);
                        $trx_id = $transaction->trx_id;
                        $this->adminNotification($trx_id, $output, PaymentGatewayConst::STATUSSUCCESS);
                        try {
                            $basic_setting = BasicSettings::first();
                            if ($basic_setting->email_notification == true) {
                                $user->notify(new ApprovedMail($user, $output, $trx_id));
                            }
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
                        } catch (Exception $e) {
                        }
                    } else {
                        $transaction->update([
                            'status' => PaymentGatewayConst::STATUSWAITING,
                            'remark' => 'Transaction is waiting, due to fraud net risk score',
                            'details' =>  $update_data
                        ]);
                        $transaction->user->update([
                            'fraud_status' => true,
                            'fraud_remarks' => 'High risk transaction detected by fraud monitoring system.',
                        ]);
                    }
                }
            } elseif ($status == "WAITING") {
                $transaction->update([
                    'status'        => PaymentGatewayConst::STATUSPENDING,
                    'details'       => $update_data
                ]);
            }
        }

        if (!$transaction) {
            if ($status == "COMPLETE") {
                $this->createAzupayTransaction($output, PaymentGatewayConst::STATUSSUCCESS, false);
            } elseif ($status == "WAITING") {
                $this->createAzupayTransaction($output, PaymentGatewayConst::STATUSPENDING, false);
            }
        }
    }

    public function checkRiskScore($transaction)
    {
        $api = FraudCheck::first();
        $username = $api->credentials->access_key;
        $password = $api->credentials->secret_key;
        $url = $api->env == FraudCheck::ENV_SANDBOX ? $api->credentials->sandbox_url : $api->credentials->production_url;
        $endpoint_url = $url . 'risk/transaction/banking_marketplace';
        $paymentRequestStatus = $transaction->details?->gateway_response?->PaymentRequestStatus ?? null;
        $payerInformation = $paymentRequestStatus && isset($paymentRequestStatus->payerInformation) ? $paymentRequestStatus->payerInformation : null;
        $name = $payerInformation->fullLegalAccountName ?? null;
        $account_number = $payerInformation->accountNumber ?? null;
        $bank_code = $payerInformation->bsb ?? nulL;

        if ($payerInformation == null) {
            $output = $this->output;
            $credentials = $this->getAzupayCredentials($output);
            $url = $credentials->url . "/paymentRequest";

            $response = Http::withHeaders([
                'Authorization' => $credentials->secret_key,
                'accept'        => 'application/json',
            ])->get($url . '?id=' . $paymentRequestStatus->paymentRequestId)->throw(function (Response $response) {
                $message = $response->json()['message'] ?? 'Something went wrong! Please try again';
                throw new Exception($message);
            })->json();

            $name = $response['PaymentRequestStatus']['payerInformation']['fullLegalAccountName'];
            $account_number = $response['PaymentRequestStatus']['payerInformation']['accountNumber'];
            $bank_code =  $response['PaymentRequestStatus']['payerInformation']['bsb'];
        }
        logger('values', [$name, $account_number, $bank_code]);
        try {
            $response = Http::withBasicAuth($username, $password)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->post($endpoint_url, [
                    "account" => [
                        "account_id" => (string) $transaction->user_wallet_id,
                        "current_balance" => $transaction->available_balance
                    ],
                    "customer" => [
                        "id" => $transaction->user->username,
                        "first_name" => $transaction->user->firstname,
                        "last_name"  => $transaction->user->lastname
                    ],
                    "transaction" => [
                        "order_id" => $transaction->trx_id,
                        "ordered_on" => $transaction->created_at->toIso8601String(),
                        "order_total" => $transaction->request_amount,
                        "order_currency" => $transaction->currency->currency_code,
                        "event" => $transaction->remark
                    ],
                    "payment" => [
                        "direction" => "in",
                        "actual_amt" =>  $transaction->request_amount,
                        "actual_ccy" => $transaction->currency->currency_code
                    ],
                    "cp" => [
                        "id" => $transaction->callback_ref,
                        "name" => $name,
                        "account_number" => $account_number,
                        "bank_code" => $bank_code
                    ]
                ]);

            return $response->json();
        } catch (Exception $e) {
        }
    }

    public function azupayInitApi($output = null)
    {
        if (!$output) $output = $this->output;

        $credentials = $this->getAzupayCredentials($output);

        return $this->createAzupayCheckout($credentials, $output);
    }
}
