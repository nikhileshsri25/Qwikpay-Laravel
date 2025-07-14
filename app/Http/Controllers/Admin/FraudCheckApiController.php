<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\FraudCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FraudCheckApiController extends Controller
{
     public function index()
    {
        $page_title = __("Fraud Check Api");
        $api = FraudCheck::first();

        return view('admin.sections.fraud-check.api',compact(
            'page_title',
            'api',
        ));
    }

    public function updateCredentials(Request $request){
        $validator = Validator::make($request->all(), [
            'access_key'                => 'required|string',
            'secret_key'                => 'required|string',
            'production_url'            => 'required|url',
            'sandbox_url'               => 'required|url',
            'env'                       => 'required|string',
        ]);

        if($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validate();
        $api = FraudCheck::first();
        $credentials = array_filter($request->except('_token','env','_method'));
        $data['credentials']=  $credentials;
        $data['env']        = $validated['env'];
        $data['status']     = true;
        $data['provider']   = FraudCheck::FRAUD_NET;

        if(!$api){
            FraudCheck::create($data);
        }else{
            $api->fill($data)->save();
        }
        return back()->with(['success' => [__("Fraud Check API Has Been Updated.")]]);
    }
}
