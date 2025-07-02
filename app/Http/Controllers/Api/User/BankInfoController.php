<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers;
use App\Models\Transaction;
use App\Models\User\BankInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankInfoController extends Controller
{
    public function index()
    {
        $transactions = Transaction::addMoney()->auth()->get();

        $bank_info = $transactions->map(function ($transaction) {
            $details = $transaction->details?->gateway_response?->PaymentRequestStatus?->payerInformation ?? null;
            if (!$details) return null;
            return [
                'account_name' => $details->fullLegalAccountName ?? 'N/A',
                'bsb_number' => $details->bsb ?? 'N/A',
                'account_number' => $details->accountNumber ?? 'N/A'
            ];
        })
            ->filter()
            ->unique(function ($item) {
                return strtolower(trim($item['account_name'])) . '|' . trim($item['account_number']);
            })
            ->values();
        $data = [
            'bank_info' => $bank_info
        ];

        $message = ['success' => [__('Bank Info Data Fetched Successfully')]];
        return Helpers::success($data, $message);
    }

}
