<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin\KycApi;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class KycApiController extends Controller
{
    public function index()
    {
        $page_title = __("KYC Api");
        $api = KycApi::first();

        return view('admin.sections.kyc.api',compact(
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
        $api = KycApi::first();
        $credentials = array_filter($request->except('_token','env','_method'));
        $data['credentials']=  $credentials;
        $data['env']        = $validated['env'];
        $data['status']     = true;
        $data['provider']   = KycApi::PROVIDER_IDENFY;

        if(!$api){
            KycApi::create($data);
        }else{
            $api->fill($data)->save();
        }
        return back()->with(['success' => [__("KYC API Has Been Updated.")]]);
    }
}
