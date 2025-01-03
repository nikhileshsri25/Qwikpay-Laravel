<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\ReferralSettings;
use Illuminate\Http\Request;

class ReferralSettingsController extends Controller
{
    public function index(){
        $page_title = 'Referral Settings';
        $referral_settings = ReferralSettings::first();
        return view('admin.sections.referral-settings.index', compact('page_title','referral_settings'));
    }

    public function updateSettings(Request $request){
        $validated = $request->validate([
            'load_amount' => 'required|numeric',
            'require_transactions' => 'required|numeric',
            'per_trx_min_amount' => 'required|numeric',
            'refer_bonus' => 'required|numeric',
        ]);

        $referral_settings = ReferralSettings::first();

        if(!$referral_settings){
            ReferralSettings::create($validated);
        }else{
            $referral_settings->fill($validated)->save();
        }

        return back()->with(['success' => [__('Referral Settings Has Been Updated.')]]);
    }
}
