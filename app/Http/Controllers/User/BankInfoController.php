<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User\BankInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankInfoController extends Controller
{
    public function index()
    {
        $page_title = __("Bank Information");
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

        return view('user.sections.bank-info.index', compact(
            'page_title',
            'bank_info'
        ));
    }
}
