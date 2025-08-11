<?php

namespace App\Http\Controllers\Merchant;

use App\Constants\NotificationConst;
use App\Constants\PaymentGatewayConst;
use App\Http\Controllers\Controller;
use App\Http\Helpers\NotificationHelper;
use App\Http\Helpers\PushNotificationHelper;
use App\Models\Merchants\Merchant;
use App\Models\Merchants\MerchantNotification;
use App\Models\Merchants\MerchantWallet;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserWallet;
use App\Notifications\Admin\ActivityNotification;
use App\Notifications\User\ReceiveMoney\RefundBalance;
use App\Notifications\Merchant\ReceiveMoney\RefundBalance as ReceiveMoneyRefundBalance;
use App\Providers\Admin\BasicSettingsProvider;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReceiveMoneyController extends Controller
{
    public function index()
    {
        $page_title = __("Receive Money");
        $merchant = auth()->user();
        $merchant->createQr();
        $merchantQrCode = $merchant->qrCode()->first();
        $uniqueCode = $merchantQrCode->qr_code ?? '';
        $qrCode = generateQr($uniqueCode);
        return view('merchant.sections.receive-money.index', compact("page_title", "uniqueCode", "qrCode", 'merchant'));
    }

    /**
     * Refund balance to User
     */
    public function refundBalanceForMakePayment(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'target'    => "required|numeric",
        ])->validate();

        $basic_settings = BasicSettingsProvider::get();
        $transaction = Transaction::where('id', $validated['target'])->makePayment()->success()->first();

        if (!$transaction) {
            return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
        }

        $details = $transaction->details;
        $merchant = Merchant::where('id', $transaction->merchant_id)->first();

        if (!$merchant) {
            return back()->with(['error'    => [__("Merchant not found")]]);
        }

        $merchant_wallet = MerchantWallet::where('id', $transaction->merchant_wallet_id)->first();

        if (!$merchant_wallet) {
            return back()->with(['error'    => [__("Merchant wallet not found")]]);
        }

        $user = User::where('username', $details->sender->username)->first();

        if (!$user) {
            return back()->with(['error'    => [__('User does not exist')]]);
        }

        $user_wallet = UserWallet::where('user_id', $user->id)->whereHas('currency', function ($q) use ($validated) {
            $q->where("code", $transaction->creator_wallet->currency->code ?? get_default_currency_code())->active();
        })->active()->first();

        if (!$user_wallet) {
            return back()->with(['error'    => [__('User wallet not found')]]);
        }

        $user_transaction = Transaction::where([
            ['trx_id', '=', $transaction->trx_id],
            ['user_id', '=', $user->id],
            ['user_wallet_id', '=', $user_wallet->id]
        ])->first();

        if (!$user_transaction) {
            return back()->with(['error'    => [__('Something went wrong! Please try again.')]]);
        }

        $refundable_balance = $transaction->details->sender_amount;
        $merchant_reducible_balance = $user_transaction->details->recipient_amount;

        if ($merchant_wallet->balance < $merchant_reducible_balance) {
            return back()->with(['error'    => ['Sorry, Insufficient balance']]);
        }

        try {
            $user_wallet->balance += $refundable_balance;
            $user_wallet->save();

            $merchant_wallet->balance -= $merchant_reducible_balance;
            $merchant_wallet->save();

            $transaction->update([
                'status'    => PaymentGatewayConst::STATUSREFUND,
                'available_balance' => $merchant_wallet->balance
            ]);

            $user_transaction->update([
                'status'    => PaymentGatewayConst::STATUSREFUND,
                'available_balance' => $user_wallet->balance
            ]);
        } catch (Exception $e) {
            return back()->with(['error' => [__("Something went wrong! Please try again.")]]);
        }

        try {
            $this->sendUserNotification($user, $user_transaction, $basic_settings);
            $this->sendMerchantNotification($merchant, $transaction, $basic_settings);
            $this->adminNotification($transaction, $user_transaction);
        } catch (Exception $e) {
        }
        return redirect()->back()->with(['success' => [__('Refund processed successfully')]]);
    }

    public function sendUserNotification($user, $user_transaction, $basic_settings)
    {

        $details = $user_transaction->details;
        if ($basic_settings->email_notification  == true) {
            try {
                $user->notify(new RefundBalance($user, (object)$user_transaction));
            } catch (Exception $e) {
            }
        }
        //Notification Contents
        $notification_content = [
            'title'         => "Refund Balance",
            'message'       => "From MERCHANT(" . " @" . $details->receiver->username . ") " . " " . get_amount($user_transaction->request_amount, get_default_currency_code(), get_wallet_precision()) . " " . "Successful." . "TRX ID " . $user_transaction->trx_id . ".",
            'image'         =>  get_image($user->image, 'user-profile'),
        ];



        //store notification
        UserNotification::create([
            'type'      =>  NotificationConst::REFUND,
            'user_id'   =>  $user->id,
            'message'   =>  $notification_content,
        ]);

        //push notification
        if ($basic_settings->push_notification == true) {
            try {
                (new PushNotificationHelper())->prepare([$user->id], [
                    'title' => $notification_content['title'],
                    'desc'  => $notification_content['message'],
                    'user_type' => 'user',
                ])->send();
            } catch (Exception $e) {
            }
        }
    }

    public function sendMerchantNotification($merchant, $transaction, $basic_settings)
    {


        $details = $transaction->details;
        //email notification
        if ($basic_settings->merchant_email_notification == true) {
            try {
                $merchant->notify(new ReceiveMoneyRefundBalance($merchant, (object)$transaction));
            } catch (Exception $e) {
            }
        }


        //Notification Contents
        $notification_content = [
            'title'         => "Refund Balance",
            'message' => "Successfully sent " . get_amount($transaction->request_amount, get_default_currency_code(), get_wallet_precision()) .
                " to USER (@" . $details->sender->username . "). TRX ID: " . $transaction->trx_id . ".",
            'image'         =>  get_image($merchant->image, 'merchant-profile'),
        ];


        //store notification
        MerchantNotification::create([
            'type'          =>  NotificationConst::REFUND,
            'merchant_id'   =>  $merchant->id,
            'message'       =>  $notification_content,
        ]);

        //push notification
        if ($basic_settings->merchant_push_notification == true) {
            try {
                (new PushNotificationHelper())->prepare([$merchant->id], [
                    'title' => $notification_content['title'],
                    'desc'  => $notification_content['message'],
                    'user_type' => 'merchant',
                ])->send();
            } catch (Exception $e) {
            }
        }
    }
    public function adminNotifications($transaction, $user_transaction)
    {
        $details        = $transaction->details;
        $trx_id         = $transaction->trx_id;
        $user_details   = $user_transaction->details;

        $notification_content = [
            //email notification
            'subject' => __("Refund Balance"),
            'greeting' => __("Refund Balance Information"),
            'email_content' => __("web_trx_id") . " : " . $trx_id . "<br>" . __("sender") . ": @" . $user_details->receiver->username . "<br>" . __("Receiver") . ": @" . $details->sender->username . "<br>" . __("Refund Balance") . " : " . get_amount($transaction->request_amount, get_default_currency_code(), get_wallet_precision()),

            //push notification
            'push_title' => __("Refund Balance") . " " . __('Successful'),
            'push_content' => __('web_trx_id') . " " . $trx_id . "," . __("sender") . ": @" . $user_details->receiver->username . "," . __("Receiver") . ": @" . $details->sender->username . "," . __("Refund Balance") . " : " . get_amount($transaction->request_amount, get_default_currency_code(), get_wallet_precision()),

            //admin db notification
            'notification_type' =>  NotificationConst::REFUND,
            'trx_id' =>  $trx_id,
            'admin_db_title' => "Refund Balance" . " " . 'Successful' . " " . get_amount($transaction->request_amount, get_default_currency_code(), get_wallet_precision()) . " (" . $trx_id . ")",
            'admin_db_message' => "Sender" . ": @" . $user_details->receiver->username . "," . "Receiver" . ": @" . $details->sender->username . "," . "Refund Balance" . " : " . get_amount($transaction->request_amount, get_default_currency_code(), get_wallet_precision())
        ];


        try {
            //notification
            (new NotificationHelper())->admin(['admin.make.payment.index', 'admin.make.payment.export.data'])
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
        } catch (Exception $e) {
        }
    }
}
