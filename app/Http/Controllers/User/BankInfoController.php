<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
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
        $page_title = __("Bank Information");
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
        return view('user.sections.bank-info.index', compact(
            'page_title',
            'bank_info'
        ));
    }
}
