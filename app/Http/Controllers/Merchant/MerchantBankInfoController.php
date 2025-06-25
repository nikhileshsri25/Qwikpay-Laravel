<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Merchant\MerchantBankInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MerchantBankInfoController extends Controller
{
    public function index()
    {
        $page_title = __("Bank Information");
        $bank_info = MerchantBankInfo::auth()->get();

        return view('merchant.sections.bank-info.index', compact(
            'page_title',
            'bank_info'
        ));
    }

    public function store(Request $request)
    {
        $existing_account = MerchantBankInfo::auth()->first();

        if ($existing_account) {
            return back()->with(['error' => [__('You already have an active bank account. Please update the existing one or delete it to add new.')]]);
        }

        $validator = Validator::make($request->all(), [
            'bank_name'             => 'required|string',
            'account_name'          => 'required|string',
            'bsb_number'            => 'required|string|confirmed|size:7',
            'account_number'        => 'required|string|confirmed',
            'payid'                 => 'nullable|string',
        ]);

        if ($validator->fails()) return back()->withErrors($validator)->withInput()->with('modal', 'bank-info-add');

        $validated = $validator->validate();
        $validated['merchant_id'] = auth()->user()->id;
        try {
            MerchantBankInfo::create($validated);
        } catch (Exception $e) {
            return back()->withErrors($validator)->withInput()->with(['error' => [__('Something went wrong! Please try again.')]]);
        }
        return back()->with(['success' => [__('Bank info added successfully!')]]);
    }

    public function update(Request $request)
    {
        $bank_info = MerchantBankInfo::where('id', $request->target)->first();

        if (!$bank_info) return back()->with(['warning'  =>  [__('Bank Information not found')]]);

        $validator = Validator::make($request->all(), [
            'bank_name'             => 'required|string',
            'account_name'          => 'required|string',
            'bsb_number'            => 'required|string|confirmed|size:7',
            'account_number'        => 'required|string|confirmed',
            'payid'                 => 'nullable|string'
        ]);

        if ($validator->fails()) return back()->withErrors($validator)->withInput()->with('modal', 'bank-info-edit');

        $validated = $validator->validate();

        try {
            $bank_info->update($validated);
        } catch (Exception $e) {
            return back()->withErrors($validator)->withInput()->with(['error' => [__('Something went wrong! Please try again.')]]);
        }
        return back()->with(['success' => [__('Bank info updated successfully!')]]);
    }

    public function delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'target'        => 'required|string|exists:merchant_bank_infos,id',
        ]);
        $validated = $validator->validate();

        $bank_info = MerchantBankInfo::where('id', $request->target)->first();

        if (!$bank_info) return back()->with(['warning'  =>  [__('Bank Information not found')]]);

        try {
            $bank_info->delete();
        } catch (Exception $e) {
            return back()->with(['error' => [__('Something went wrong! Please try again.')]]);
        }
        return back()->with(['success' => [__('Bank info deleted successfully!')]]);
    }
}
