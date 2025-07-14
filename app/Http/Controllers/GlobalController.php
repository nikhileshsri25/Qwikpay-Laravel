<?php

namespace App\Http\Controllers;

use App\Constants\GlobalConst;
use App\Constants\PaymentGatewayConst;
use App\Http\Helpers\Response;
use App\Http\Helpers\TransactionLimit;
use App\Models\Admin\Currency;
use App\Models\Admin\ExchangeRate;
use App\Models\Admin\PaymentGatewayCurrency;
use App\Models\Admin\TransactionSetting;
use App\Models\Merchants\Merchant;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserWallet;
use App\Notifications\Admin\ReminderMail;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Jenssegers\Agent\Facades\Agent;

class GlobalController extends Controller
{
    /**
     * Funtion for get state under a country
     * @param country_id
     * @return json $state list
     */
    public function getStates(Request $request)
    {
        $request->validate([
            'country_id' => 'required|integer',
        ]);
        $country_id = $request->country_id;
        // Get All States From Country
        $country_states = get_country_states($country_id);
        return response()->json($country_states, 200);
    }
    public function getCities(Request $request)
    {
        $request->validate([
            'state_id' => 'required|integer',
        ]);

        $state_id = $request->state_id;
        $state_cities = get_state_cities($state_id);

        return response()->json($state_cities, 200);
        // return $state_id;
    }
    public function getCountries(Request $request)
    {
        $countries = freedom_countries(GlobalConst::USER);
        return response()->json($countries, 200);
    }
    public function getCountriesAgent(Request $request)
    {
        $countries = freedom_countries(GlobalConst::AGENT);
        return response()->json($countries, 200);
    }
    public function getCountriesMerchant(Request $request)
    {
        $countries = freedom_countries(GlobalConst::MERCHANT);
        return response()->json($countries, 200);
    }
    public function getTimezones(Request $request)
    {
        $timeZones = get_all_timezones();
        return response()->json($timeZones, 200);
    }
    public function userInfo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'text'      => "required|string",
        ]);
        if ($validator->fails()) {
            return Response::error($validator->errors(), null, 400);
        }
        $validated = $validator->validate();
        $field_name = "email";
        // if(check_email($validated['text'])) {
        //     $field_name = "email";
        // }

        try {
            $user = User::where($field_name, $validated['text'])->first();
            if ($user != null) {
                if (@$user->address->country === null ||  @$user->address->country != get_default_currency_name()) {
                    $error = ['error' => [__("User Country doesn't match with default currency country")]];
                    return Response::error($error, null, 500);
                }
            }
        } catch (Exception $e) {
            $error = ['error' => [$e->getMessage()]];
            return Response::error($error, null, 500);
        }
        $success = ['success' => [__('Successfully executed')]];
        return Response::success($success, $user, 200);
    }
    public function webHookResponse(Request $request)
    {
        $response_data = $request->all();
        $transaction = Transaction::where('callback_ref', $response_data['data']['reference'])->first();
        if ($response_data['data']['status'] === "SUCCESSFUL") {
            $reduce_balance = ($transaction->creator_wallet->balance - $transaction->request_amount);
            $transaction->update([
                'status'            => PaymentGatewayConst::STATUSSUCCESS,
                'details'           => $response_data,
                'available_balance' => $reduce_balance,
            ]);

            $transaction->creator_wallet->update([
                'balance'   => $reduce_balance,
            ]);
            logger("Transaction Status: " . $response_data['data']['status']);
        } elseif ($response_data['data']['status'] === "FAILED") {

            $transaction->update([
                'status'    => PaymentGatewayConst::STATUSFAILD,
                'details'   => $response_data,
                'reject_reason'   => $response_data['data']['complete_message'] ?? null,
                'available_balance' => $transaction->creator_wallet->balance,
            ]);
            logger("Transaction Status: " . $response_data['data']['status'] . " Reason: " . $response_data['data']['complete_message'] ?? "");
        }
    }
    public function setCookie(Request $request)
    {
        $userAgent = $request->header('User-Agent');
        $cookie_status = $request->type;
        if ($cookie_status == 'allow') {
            $response_message = __("Cookie Allowed Success");
            $expirationTime = 2147483647; //Maximum Unix timestamp.
        } else {
            $response_message = __("Cookie Declined");
            $expirationTime = Carbon::now()->addHours(24)->timestamp; // Set the expiration time to 24 hours from now.
        }
        $browser = Agent::browser();
        $platform = Agent::platform();
        $ipAddress = $request->ip();
        // Set the expiration time to a very distant future
        return response($response_message)->cookie('approval_status', $cookie_status, $expirationTime)
            ->cookie('user_agent', $userAgent, $expirationTime)
            ->cookie('ip_address', $ipAddress, $expirationTime)
            ->cookie('browser', $browser, $expirationTime)
            ->cookie('platform', $platform, $expirationTime);
    }
    // ajax call for get user available balance by currency
    public function userWalletBalance(Request $request)
    {
        $user_wallets = UserWallet::where(['user_id' => auth()->user()->id, 'currency_id' => $request->id])->first();
        return $user_wallets->balance;
    }
    public function receiverWallet(Request $request)
    {
        $receiver_currency = ExchangeRate::where(['currency_code' => $request->code])->first();
        return $receiver_currency;
    }
    //reloadly webhook response
    public function webhookInfo(Request $request)
    {
        $response_data = $request->all();
        $custom_identifier = $response_data['data']['customIdentifier'];
        $transaction = Transaction::where('type', PaymentGatewayConst::MOBILETOPUP)->where('callback_ref', $custom_identifier)->first();
        if ($response_data['data']['status'] == "SUCCESSFUL") {
            $transaction->update([
                'status' => true,
            ]);
        } elseif ($response_data['data']['status'] != "SUCCESSFUL") {
            $afterCharge = (($transaction->creator_wallet->balance + $transaction->details->charges->payable) - $transaction->details->charges->agent_total_commission);
            $transaction->update([
                'status'            => PaymentGatewayConst::STATUSREJECTED,
                'available_balance' =>  $afterCharge,
            ]);
            //refund balance
            $transaction->creator_wallet->update([
                'balance'   => $afterCharge,
            ]);
        }
        logger("Mobile Top Up Success!", ['custom_identifier' => $custom_identifier, 'status' => $response_data['data']['status']]);
    }

    public function kycWebhookResponse(Request $request)
    {
        $user = User::where('uid', $request->clientId)->where('idenfy_scanRef', $request->scanRef)->first();
        $webhook_data = $request->all();

        if (!$user) {
            logger("KYC Webhook: User not found", [
                'clientId' => $request->clientId,
                'scanRef' => $request->scanRef
            ]);
        }
        if (!$user->kyc_verified && $webhook_data['status']['overall'] === 'APPROVED') {
            $updated_data = json_decode(json_encode($user->idenfy_response), true);
            $updated_data['webhook_response'] = $webhook_data;

            $user->update([
                'idenfy_response' => $updated_data,
                'kyc_verified' => true,
            ]);

            logger('kyc verified from the webhook');
        }
    }

    public function fraudCheckWebhookResponse(Request $request)
    {
        $request_data = $request->all();
        $public_key_path = storage_path('fraudnet-public.key');
        $public_key = file_get_contents($public_key_path);
        $signature = $request_data['signature'];
        $payload = $request->getContent();
        $signature = hex2bin($signature);
        $ok = openssl_verify($payload, $signature, $public_key, OPENSSL_ALGO_SHA256);
        if($ok != 1){
            logger('Signature is invalid', [
                'ok' => $ok,
                'signature' => $signature,
                'payload' => $payload,
            ]);
            return false;
        }
        $transaction = Transaction::where('trx_id', $request_data['order_id'])->where('attribute', PaymentGatewayConst::SEND)->first();
        if ($request_data['status'] === 'approved' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEADDMONEY) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSSUCCESS,
                'details' => $update_data,
                'available_balance' => ($transaction->creator_wallet->balance + $transaction->request_amount),
            ]);
            $transaction->creator_wallet->update([
                'balance' => ($transaction->creator_wallet->balance + $transaction->request_amount),
            ]);
            logger('Fraud Check Webhook: Transaction Approved', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        } else if ($request_data['status'] === 'approved' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEMONEYOUT) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSPENDING,
                'details' => $update_data
            ]);
            if($transaction->user->fraud_status == true) {
                $transaction->user->update([
                    'fraud_status' => false,
                    'fraud_remarks' => ''
                ]);
            }

            logger('Fraud Check Webhook: Transaction Approved', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        } else if ($request_data['status'] === 'approved' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEMAKEPAYMENT) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSSUCCESS,
                'details' => $update_data,
                'available_balance' => $transaction->creator_wallet->balance,
            ]);
            $receiver = Merchant::where('id', $update_data['receiver']['id'])->where('email', $update_data['receiver']['email'])->where('status', true)->first();
            if ($receiver) {
                try {
                    $id = DB::table("transactions")->insertGetId([
                        'merchant_id'                   => $receiver->id,
                        'merchant_wallet_id'            => $receiver->wallet->id,
                        'payment_gateway_currency_id'   => null,
                        'type'                          => PaymentGatewayConst::TYPEMAKEPAYMENT,
                        'trx_id'                        => $transaction->trx_id,
                        'request_amount'                => $transaction->request_amount,
                        'payable'                       => $transaction->payable,
                        'available_balance'             => $receiver->wallet->balance + $transaction->request_amount,
                        'remark'                        => ucwords(remove_speacial_char(PaymentGatewayConst::TYPEMAKEPAYMENT, " ")) . " From " . $transaction->user->fullname,
                        'details'                       => json_encode($transaction->details),
                        'attribute'                     => PaymentGatewayConst::RECEIVED,
                        'status'                        => true,
                        'created_at'                    => now(),
                    ]);
                    $this->updateReceiverWalletBalance($receiver->wallet, $transaction->request_amount);

                    DB::commit();
                } catch (Exception $e) {
                    DB::rollBack();
                    logger('error', ['message' => $e]);
                }

                DB::beginTransaction();
                try {
                    DB::table('transaction_charges')->insert([
                        'transaction_id'    => $id,
                        'percent_charge'    => 0,
                        'fixed_charge'      => 0,
                        'total_charge'      => 0,
                        'created_at'        => now(),
                    ]);
                    DB::commit();
                } catch (Exception $e) {
                    DB::rollBack();
                    logger('error', ['message' => $e]);
                }
            }
            logger('Fraud Check Webhook: Transaction Approved', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        }

        if ($request_data['status'] === 'cancelled' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEADDMONEY) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSREJECTED,
                'details' => $update_data,
                'available_balance' => $transaction->creator_wallet->balance,
            ]);
            logger('Fraud Check Webhook: Transaction Rejected', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        } else if ($request_data['status'] === 'cancelled' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEMONEYOUT) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSPENDING,
                'details' => $update_data,
                'remark'  => 'Transaction Rejected by Fraud Net'
            ]);
            $transaction->user->update([
                        'fraud_status' => true,
                        'fraud_remarks' => 'Transaction Rejected by Fraud Net'
                    ]);
            logger('Fraud Check Webhook: Transaction Rejected', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        } else if ($request_data['status'] === 'cancelled' && $transaction && $transaction->status != PaymentGatewayConst::STATUSSUCCESS && $transaction->status != PaymentGatewayConst::STATUSREJECTED && $transaction->type == PaymentGatewayConst::TYPEMAKEPAYMENT) {
            $update_data = json_decode(json_encode($transaction->details), true);
            $update_data['fraudnet_webhook_response'] = $request_data;
            $transaction->update([
                'status' => PaymentGatewayConst::STATUSREJECTED,
                'details' => $update_data,
                'available_balance' => ($transaction->creator_wallet->balance + $transaction->request_amount),
            ]);
            $transaction->creator_wallet->update([
                'balance' => ($transaction->creator_wallet->balance + $transaction->request_amount),
            ]);
            logger('Fraud Check Webhook: Transaction Rejected', [
                'transaction_id' => $transaction->trx_id,
                'status' => $request_data['status'],
            ]);
        }
        if ($request_data['status'] === 'cancelled' && $transaction && $transaction->status == PaymentGatewayConst::STATUSSUCCESS) {
            $admin = get_super_admin();
            $admin->notify(new ReminderMail($transaction));
        }
    }
    public function updateReceiverWalletBalance($receiver_wallet, $amount)
    {
        $receiver_wallet->update([
            'balance' => ($receiver_wallet->balance + $amount),
        ]);
    }
    public function webSuccessIdenfy(Request $request, $uid)
    {
        $user = User::where('uid', $uid)->first();
        if (!$user->kyc_verified) {
            $user->update([
                'kyc_verified' => true,
            ]);
        }

        return redirect()->route('user.dashboard')->with(['success' => [__('KYC verification successful!')]]);
    }

    public function webCancelIdenfy(Request $request)
    {
        return redirect()->route('user.dashboard')->with(['error' => [__('KYC verification canceled! Please try again')]]);
    }

    public function webFailedIdenfy(Request $request)
    {
        return redirect()->route('user.dashboard')->with(['error' => [__('KYC verification failed! Please try again')]]);
    }

    public function apiSuccessIdenfy(Request $request, $uid)
    {
        $user = User::where('uid', $uid)->first();
        if (!$user->kyc_verified) {
            $user->update([
                'kyc_verified' => true,
            ]);
        }

        return Response::success([__('KYC verification successful')]);
    }

    public function apiCancelIdenfy(Request $request)
    {
        return Response::error([__('KYC verification canceled! Please try again')], [], 500);
    }

    public function apiFailedIdenfy(Request $request)
    {
        return Response::error([__('KYC verification failed! Please try again')], [], 500);
    }

    public function getTotalTransactions(Request $request)
    {
        $user_field         = $request->user_field;
        $user_id            = $request->user_id;
        $transaction_type   = $request->transaction_type;
        $currency_id        = $request->currency_id;
        $sender_amount      = $request->sender_amount;
        $charge_id          = $request->charge_id;
        $attribute          = $request->attribute;
        $extra_rate         = $request->rate ?? 1;


        $currency = Currency::where('id', $currency_id)->active()->first();
        if ($transaction_type == PaymentGatewayConst::TYPEMONEYOUT || $transaction_type == PaymentGatewayConst::TYPEADDMONEY) {
            $limits = PaymentGatewayCurrency::where('id', $charge_id)->first();
        } else {
            $limits = TransactionSetting::where('id', $charge_id)->first();
        }

        $result = (new TransactionLimit())->trxLimit($user_field, $user_id, $transaction_type, $currency, $sender_amount, $limits, $attribute, 'json', $extra_rate);
        return response()->json($result);
    }
}
