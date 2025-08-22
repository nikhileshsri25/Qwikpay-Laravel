<?php

namespace App\Http\Helpers;

use App\Constants\PaymentGatewayConst;
use App\Models\Transaction;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class TransactionLimit{
    public function getExchangeRate($fromCurrency)
    {
        Log::debug('TransactionLimit@getExchangeRate started', [
            'fromCurrency' => $fromCurrency?->code ?? null
        ]);

        $base_currency_rate     = get_default_currency_rate();
        $from_currency_rate     = $fromCurrency->rate ?? 1;
        $exchange_rate          = $from_currency_rate / $base_currency_rate;

        Log::debug('TransactionLimit@getExchangeRate completed', [
            'exchange_rate' => $exchange_rate
        ]);
        return $exchange_rate;
    }

    function trxLimit($user_field,$userId,$transactionType,$currency,$amount,$limits,$attribute,$json = null,$extra_rate = 1){
        Log::info('TransactionLimit@trxLimit started', [
            'user_field' => $user_field,
            'user_id' => $userId,
            'transaction_type' => $transactionType,
            'currency' => $currency?->code ?? null,
            'amount' => $amount,
            'attribute' => $attribute,
            'json' => $json,
            'extra_rate' => $extra_rate
        ]);

        $transactionDate = now();
        //  Get the limits for the specified transaction type
        if($transactionType == PaymentGatewayConst::TYPEMONEYOUT || $transactionType == PaymentGatewayConst::TYPEADDMONEY){
            $exchange_rate =  $limits->rate/$currency->rate;

            $dailyLimitBaseCurrency     = $limits->daily_limit / $exchange_rate ;  // in Base Currency

            //make convert to base curr
            $reverse_exchange_rate_base = ( get_default_currency_rate() / $currency->rate);

            $dailyLimitBaseCurrency     = ( $dailyLimitBaseCurrency *  $reverse_exchange_rate_base);   // in Selected Currency

            $dailyLimitSelectedCurrency     = ( $limits->daily_limit / $exchange_rate);  // in Selected Currency

        }elseif($transactionType == PaymentGatewayConst::BILLPAY || $transactionType == PaymentGatewayConst::MOBILETOPUP || $transactionType == PaymentGatewayConst::VIRTUALCARD){
            if (!is_numeric($extra_rate) || is_nan((float) $extra_rate)) {
                Log::warning('TransactionLimit@trxLimit: Invalid extra_rate, defaulting to 1', [
                    'extra_rate' => $extra_rate
                ]);
                $extra_rate = 1;
            }
            $dailyLimitBaseCurrency     = $limits->daily_limit / $extra_rate;  // in Base Currency

            $dailyLimitSelectedCurrency     = ( $dailyLimitBaseCurrency * $currency->rate);  // in Selected Currency
        }else{
            $dailyLimitBaseCurrency     = $limits->daily_limit;  // in Base Currency

            $dailyLimitSelectedCurrency     = ( $dailyLimitBaseCurrency * $currency->rate);  // in Selected Currency
        }

        $exchangeRate = $this->getExchangeRate($currency); // This function should return the conversion rate for currency to Base Currency

        if (!$exchangeRate) {
            Log::error('TransactionLimit@trxLimit: Exchange rate not found', [
                'user_field' => $user_field,
                'user_id' => $userId,
                'transaction_type' => $transactionType
            ]);
            throw new Exception(json_encode([
                'status' => false,
                'message' => 'Exchange rate not found',
                'user_field' => $user_field,
                'user_id' => $userId,
                'transaction_type' => $transactionType
            ]));
        }

        // Convert the transaction amount to the base currency (Base Currency)
        $amountInBasedCurrency = $amount / $exchangeRate;

        $dailyTotals = Transaction::where($user_field, $userId)
                            ->where('type', $transactionType)
                            ->where('attribute',$attribute)
                            ->where('status',PaymentGatewayConst::STATUSSUCCESS)
                            ->whereDate('created_at', Carbon::parse($transactionDate)->toDateString())
                            ->get();

        $dailyTotalInBasedCurrency      = get_amount($this->getTransactionOnBaseCurrency($dailyTotals),null,get_wallet_precision($currency));

        $totalInCurrencyDaily = get_amount(($dailyTotalInBasedCurrency * $currency->rate), null, get_wallet_precision($currency));

        $totalRemainingDaily = get_amount(($dailyLimitSelectedCurrency - $totalInCurrencyDaily), null, get_wallet_precision($currency));

        $totalRemainingDaily  = $totalRemainingDaily <= 0 ? 0 :$totalRemainingDaily;

        $data =[
            'totalDailyTxnBase'             => $dailyTotalInBasedCurrency ?? 0,
            'totalDailyTxnSelected'         => $totalInCurrencyDaily ?? 0,
            'remainingDailyTxnSelected'     => $totalRemainingDaily ?? 0,
        ];

        // Validate daily and monthly limits
        if ($dailyLimitBaseCurrency > 0 && ($dailyTotalInBasedCurrency + $amountInBasedCurrency) > $dailyLimitBaseCurrency) {
            Log::warning('TransactionLimit@trxLimit: Daily transaction limit exceeded', [
                'user_field' => $user_field,
                'user_id' => $userId,
                'transaction_type' => $transactionType,
                'data' => $data
            ]);
            if($json != null){
                return[
                    'status'            => false,
                    'message'           => __('Daily transaction limit exceeded.'),
                    'user_field'        => $user_field,
                    'user_id'           => $userId,
                    'transaction_type'  => $transactionType,
                    'data'              => $data,
                ];

            }else{
                throw new Exception(json_encode([
                    'status'            => false,
                    'message'           => __('Daily transaction limit exceeded.'),
                    'user_field'        => $user_field,
                    'user_id'           => $userId,
                    'transaction_type'  => $transactionType,
                    'data'              =>  $data,
                ]));
            }
        }

        Log::info('TransactionLimit@trxLimit completed', [
            'user_field' => $user_field,
            'user_id' => $userId,
            'transaction_type' => $transactionType,
            'result' => [
                'status' => true,
                'message' => __('Your current total transaction amount'),
                'data' => $data
            ]
        ]);

        return [
            'status'                => true,
            'message'               => __('Your current total transaction amount'),
            'user_field'            => $user_field,
            'user_id'               => $userId,
            'transaction_type'      => $transactionType,
            'data'                  => $data,
        ];
    }

    public function getTransactionOnBaseCurrency($transactions){
        Log::debug('TransactionLimit@getTransactionOnBaseCurrency started', [
            'transactions_count' => count($transactions)
        ]);
        $totalAmount = 0;
        foreach ($transactions as $transaction) {
            $requestAmount = $transaction->request_amount;
            if($transaction->type == PaymentGatewayConst::VIRTUALCARD){
                $exchange_rate = $transaction->details->charges->card_currency_rate??get_default_currency_rate();
            }else{
                $exchange_rate = $transaction->creator_wallet->currency->rate??get_default_currency_rate();
            }
            $result = $requestAmount / $exchange_rate;
            $totalAmount += $result;
        }
        Log::debug('TransactionLimit@getTransactionOnBaseCurrency completed', [
            'totalAmount' => $totalAmount ?? 0
        ]);
        return $totalAmount??0 ;
    }
}
