<?php

namespace App\Traits\User;

use App\Constants\PaymentGatewayConst;
use App\Models\Admin\ReferralSettings;
use App\Models\Transaction;
use App\Models\User;
use App\Models\User\ReferredUser;

trait ReferBonus
{

    protected function checkAndUpdateMerchantPayments($user, $amount, $receiver)
    {
        $referral_settings = ReferralSettings::first();
        $referred_user = ReferredUser::where('new_user_id', $user->id)
            ->where('has_received_bonus', false)
            ->first();

        if ($referred_user && $amount >= $referral_settings->per_trx_min_amount) {
            $previousMerchant = Transaction::where('user_id', $user->id)
                ->where('type', PaymentGatewayConst::TYPEMAKEPAYMENT)
                ->where('attribute', PaymentGatewayConst::SEND)
                ->where('request_amount', '>=', $referral_settings->per_trx_min_amount)
                ->whereJsonContains('details->receiver->id', $receiver->id)
                ->first();

            if (!$previousMerchant) {
                $user->increment('total_merchant_payments');
            }
        }

        if ($user->total_merchant_payments == $referral_settings->require_transactions) {
            $user->update([
                'payment_condition' => true
            ]);

            if ($referred_user && $user->payment_condition) {
                $this->checkForReferBonus($user);
            }
        }
    }

    protected function checkForReferBonus($user, $wallet = null)
    {
        $referred_user = ReferredUser::where('new_user_id', $user->id)
            ->where('has_received_bonus', false)
            ->first();

        if ($referred_user && $user->payment_condition) {
            $load_amount = Transaction::where('status', PaymentGatewayConst::STATUSSUCCESS)
                ->where('type', PaymentGatewayConst::TYPEADDMONEY)
                ->whereHas('gateway_currency.gateway', function ($query) {
                    $query->whereIn('alias', [PaymentGatewayConst::VOLT,PaymentGatewayConst::AZUPAY]);
                })
                ->sum('request_amount');

            $referral_settings = ReferralSettings::first();

            if ($load_amount >= $referral_settings->load_amount) {
                $this->distributeBonuses($referred_user, $wallet, $referral_settings);
            }
        }
    }

    private function distributeBonuses($referred_user, $wallet, $referral_settings)
    {
        // Update referred user's wallet
        if ($wallet) {
            $update_amount = $wallet->balance + $referral_settings->refer_bonus;
            $update_promotional_amount = $wallet->promotional_balance + $referral_settings->refer_bonus;
            $wallet->update([
                'balance' => $update_amount,
                'promotional_balance' => $update_promotional_amount
            ]);
        } else {
            $referred_wallet = $referred_user->user->wallet;
            $update_amount = $referred_wallet->balance + $referral_settings->refer_bonus;
            $update_promotional_amount = $referred_wallet->promotional_balance + $referral_settings->refer_bonus;
            $referred_wallet->update([
                'balance' => $update_amount,
                'promotional_balance' => $update_promotional_amount
            ]);
        }

        // Update referrer's wallet
        $referrer = User::find($referred_user->refer_user_id);
        $referrer_wallet = $referrer->wallet;
        $referrer_update_amount = $referrer_wallet->balance + $referral_settings->refer_bonus;
        $referrer_update_promotional_amount = $referrer_wallet->promotional_balance + $referral_settings->refer_bonus;
        $referrer_wallet->update([
            'balance' => $referrer_update_amount,
            'promotional_balance' => $referrer_update_promotional_amount
        ]);

        $referred_user->update([
            'has_received_bonus' => true
        ]);
    }
}
