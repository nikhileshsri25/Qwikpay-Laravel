<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers;
use App\Models\Transaction;
use App\Models\User\BankInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BankInfoController extends Controller
{
    public function index()
    {
        $transactions = Transaction::addMoney()->auth()->get();

        $bank_info = DB::table('transactions')
            ->select(
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.bsb')) AS bsb_number"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.accountNumber')) AS account_number"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.fullLegalAccountName')) AS account_name")
            )
            ->where('user_id', auth()->id())
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.bsb')"))
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.accountNumber')"))
            ->whereNotNull(DB::raw("JSON_EXTRACT(details, '$.gateway_response.PaymentRequestStatus.payerInformation.fullLegalAccountName')"))
            ->distinct()
            ->get();
        $data = [
            'bank_info' => $bank_info
        ];

        $message = ['success' => [__('Bank Info Data Fetched Successfully')]];
        return Helpers::success($data, $message);
    }
}
