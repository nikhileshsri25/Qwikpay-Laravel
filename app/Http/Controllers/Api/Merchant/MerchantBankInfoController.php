<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers;
use App\Models\Merchant\MerchantBankInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MerchantBankInfoController extends Controller
{
    public function index()
    {
        $bank_info = MerchantBankInfo::auth()->get();
        $data = [
            'bank_info' => $bank_info
        ];

        $message = ['success' => [__('Bank Info Data Fetched Successfully')]];
        return Helpers::success($data, $message);
    }

    public function store(Request $request)
    {
        $existing_account = MerchantBankInfo::auth()->first();

        if ($existing_account) {
            $error = ['error' => [__('You already have an active bank account. Please update the existing one or delete it to add new.')]];
            return Helpers::error($error);
        }

        $validator = Validator::make($request->all(), [
            'bank_name'             => 'required|string',
            'account_name'          => 'required|string',
            'bsb_number'            => 'required|string|confirmed|size:7',
            'account_number'        => 'required|string|confirmed',
            'payid'                 => 'nullable|string'
        ]);

        if ($validator->fails()) {
            $error =  ['error' => $validator->errors()->all()];
            return Helpers::validation($error);
        }

        $validated = $validator->validate();
        $validated['merchant_id'] = auth()->user()->id;

        try {
            MerchantBankInfo::create($validated);
        } catch (Exception $e) {
            $error = ['error' => [__("Something went wrong! Please try again.")]];
            return Helpers::error($error);
        }
        $message =  ['success' => [__('Bank Info added successfully')]];
        return Helpers::onlysuccess($message);
    }

    public function update(Request $request){
        $validator = Validator::make($request->all(), [
            'id'                    => 'required|integer|exists:merchant_bank_infos,id',
            'bank_name'             => 'required|string',
            'account_name'          => 'required|string',
            'bsb_number'           => 'required|string|confirmed|size:7',
            'account_number'        => 'required|string|confirmed',
            'payid'                 => 'nullable|string'
        ]);

        if ($validator->fails()) {
            $error =  ['error' => $validator->errors()->all()];
            return Helpers::validation($error);
        }

        $validated = $validator->validate();
        $bank_info = MerchantBankInfo::where('id', $validated['id'])->first();

        if (!$bank_info){
            $error = ['error' => [__("Bank Information not found")]];
            return Helpers::error($error);
        }

        try {
            $bank_info->update($validated);
        } catch (Exception $e) {
            $error = ['error' => [__("Something went wrong! Please try again.")]];
            return Helpers::error($error);
        }
        $message =  ['success' => [__('Bank info updated successfully!')]];
        return Helpers::onlysuccess($message);

    }

    public function delete(Request $request){
        $validator = Validator::make($request->all(), [
            'id'                    => 'required|integer|exists:merchant_bank_infos,id',
        ]);

        if ($validator->fails()) {
            $error =  ['error' => $validator->errors()->all()];
            return Helpers::validation($error);
        }

        $validated = $validator->validate();
        $bank_info = MerchantBankInfo::where('id', $validated['id'])->first();

        if (!$bank_info){
            $error = ['error' => [__("Bank Information not found")]];
            return Helpers::error($error);
        }

        try {
            $bank_info->delete();
        } catch (Exception $e) {
            $error = ['error' => [__("Something went wrong! Please try again.")]];
            return Helpers::error($error);
        }
        $message =  ['success' => [__('Bank info deleted successfully!')]];
        return Helpers::onlysuccess($message);

    }
}
