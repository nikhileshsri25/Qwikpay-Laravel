<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Constants\GlobalConst;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Http\Helpers\Response;
use App\Models\Admin\KycApi;
use App\Models\Admin\SetupKyc;
use App\Models\User;
use App\Models\UserQrCode;
use App\Providers\Admin\BasicSettingsProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Traits\User\LoggedInUsers;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use App\Traits\User\RegisteredUsers;
use App\Traits\AdminNotifications\AuthNotifications;
use App\Traits\ControlDynamicInputFields;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as ClientResponse;

class LoginController extends Controller
{
    use  LoggedInUsers, RegisteredUsers, ControlDynamicInputFields, AuthNotifications;
    protected $basic_settings;

    public function __construct()
    {
        $this->basic_settings = BasicSettingsProvider::get();
    }
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:50',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            $error =  ['error' => $validator->errors()->all()];
            return ApiHelpers::validation($error);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            $error = ['error' => [__("User doesn't exists.")]];
            return ApiHelpers::validation($error);
        }
        if (Hash::check($request->password, $user->password)) {
            if ($user->status == 0) {
                $error = ['error' => [__('Account Has been Suspended')]];
                return ApiHelpers::validation($error);
            }
            $user->two_factor_verified = false;
            $user->save();
            $this->refreshUserWallets($user);
            $this->createLoginLog($user);
            $this->createQr($user);
            $token = $user->createToken('user_token')->accessToken;

            $data = ['token' => $token, 'user' => $user,];
            $message =  ['success' => [__('Login Successful')]];
            return ApiHelpers::success($data, $message);
        } else {
            $error = ['error' => [__('Incorrect Password')]];
            return ApiHelpers::error($error);
        }
    }

    public function register(Request $request)
    {
        $basic_settings = $this->basic_settings;
        $password_rule = "required|string|min:6|confirmed";
        if ($basic_settings->secure_password) {
            $password_rule = ["required", "confirmed", Password::min(8)->letters()->mixedCase()->numbers()->symbols()->uncompromised()];
        }
        if ($basic_settings->agree_policy) {
            $agree = 'required';
        } else {
            $agree = '';
        }

        $validator = Validator::make($request->all(), [
            'firstname'     => 'required|string|max:60',
            'lastname'      => 'required|string|max:60',
            'email'         => 'required|string|email|max:150|unique:users,email',
            'password'      => $password_rule,
            'country'       => 'required|string|max:150',
            'city'       => 'required|string|max:150',
            'phone_code'    => 'required|string|max:10',
            'phone'         => 'required|string|max:20',
            'zip_code'      => 'required|string|max:8',
            'refer'         => 'nullable|string|exists:users,refer_code',
            'agree'         =>  $agree,

        ]);
        if ($validator->fails()) {
            $error =  ['error' => $validator->errors()->all()];
            return ApiHelpers::validation($error);
        }
        // if($basic_settings->kyc_verification == true){
        //     $user_kyc_fields = SetupKyc::userKyc()->first()->fields ?? [];
        //     $validation_rules = $this->generateValidationRules($user_kyc_fields);
        //     $validated = Validator::make($request->all(), $validation_rules);

        //     if ($validated->fails()) {
        //         $message =  ['error' => $validated->errors()->all()];
        //         return ApiHelpers::error($message);
        //     }
        //     $validated = $validated->validate();
        //     $get_values = $this->registerPlaceValueWithFields($user_kyc_fields, $validated);
        // }
        $data = $request->all();
        $mobile        = remove_speacial_char($data['phone']);
        $mobile_code   = remove_speacial_char($data['phone_code']);
        $complete_phone =  $mobile_code . $mobile;


        $email = User::orWhere('email', $data['email'])->first();
        if ($email) {
            $error = ['error' => [__('Email address already exist')]];
            return ApiHelpers::validation($error);
        }
        $mobile_validate = User::where('mobile', $mobile)->orWhere('full_mobile', $complete_phone)->first();

        if ($mobile_validate) {
            $error = ['error' => [__('Mobile number already exist')]];
            return ApiHelpers::validation($error);
        }

        $userName = make_username($data['firstname'], $data['lastname']);
        $check_user_name = User::where('username', $userName)->first();

        if ($check_user_name) {
            $userName = $userName . '-' . rand(123, 456);
        }
        $validated['refer_code']        = generate_unique_string("users", "refer_code", 8, 'number');
        $lastUid = $this->getLastUid();
        //User Create
        $user = new User();
        $user->firstname = isset($data['firstname']) ? $data['firstname'] : null;
        $user->lastname = isset($data['lastname']) ? $data['lastname'] : null;
        $user->email = strtolower(trim($data['email']));
        $user->mobile =  $mobile;
        $user->mobile_code =  $mobile_code;
        $user->full_mobile =    $complete_phone;
        $user->password = Hash::make($data['password']);
        $user->refer_code = $validated['refer_code'];
        $user->username = $userName;
        $user->uid = $this->generateNextUid($lastUid);
        // $user->image = 'default.png';
        $user->address = [
            'address' => isset($data['address']) ? $data['address'] : '',
            'city' => isset($data['city']) ? $data['city'] : '',
            'zip' => isset($data['zip_code']) ? $data['zip_code'] : '',
            'country' => isset($data['country']) ? $data['country'] : '',
            'state' => isset($data['state']) ? $data['state'] : '',
        ];
        $user->status = 1;
        $user->email_verified = true;
        $user->sms_verified =  ($basic_settings->sms_verification == true) ? true : true;
        $user->kyc_verified =  ($basic_settings->kyc_verification == true) ? false : true;
        $user->save();
        // if( $user && $basic_settings->kyc_verification == true){
        //     $create = [
        //         'user_id'       => $user->id,
        //         'data'          => json_encode($get_values),
        //         'created_at'    => now(),
        //     ];

        //     DB::beginTransaction();
        //     try{
        //         DB::table('user_kyc_data')->updateOrInsert(["user_id" => $user->id],$create);
        //         $user->update([
        //             'kyc_verified'  => GlobalConst::PENDING,
        //         ]);
        //         DB::commit();
        //     }catch(Exception $e) {
        //         DB::rollBack();
        //         $user->update([
        //             'kyc_verified'  => GlobalConst::DEFAULT,
        //         ]);
        //         $error = ['error'=>[_('Something went wrong! Please try again.')]];
        //         return ApiHelpers::validation($error);
        //     }

        //    }
        $token = $user->createToken('user_token')->accessToken;
        $this->createUserWallets($user);
        $this->createAsReferUserIfExists($request, $user);
        $this->createQr($user);
        $this->registerNotificationToAdminApi($user, 'api', "USER");
        $redirect_url = '';
        if($basic_settings->kyc_verification){
            $api = KycApi::first();
            $url = $api->env == 'sandbox' ? $api->credentials->sandbox_url : $api->credentials->production_url;

            // if(!$user->idenfy_token){
            try {
                $create_token = $this->createToken($api, $user->uid);
                $data = [
                    'gateway_response' => $create_token,
                ];
                $user->update([
                    'idenfy_token' => $create_token['authToken'],
                    'idenfy_scanRef' => $create_token['scanRef'],
                    'idenfy_response' => $data
                ]);
            }catch (Exception $e){
                $error =  [__('Something went wrong! Please try again')];
                return Response::error($error);
            }

            // }

            $redirect_url = $url . 'redirect?authToken=' .  $user->idenfy_token;
        }

        $data = ['token' => $token, 'user' => $user, 'url'  => $redirect_url];
        $message =  ['success' => [__('Registration Successful')]];
        return ApiHelpers::success($data, $message);
    }

     public function createToken($api, $uid)
    {
        $url = $api->env == 'sandbox' ? $api->credentials->sandbox_url : $api->credentials->production_url;
        $access_key = $api->credentials->access_key;
        $secret_key = $api->credentials->secret_key;
        $redirect_url = $url . 'token';
        $data = [
            'clientId' => $uid,
            'tokenType' => 'DOCUMENT',
            'successUrl' => route('api.idenfy.success',['uid' => $uid]),
            'errorUrl' => route('api.idenfy.failed'),
            'unverifiedUrl' => route('api.idenfy.cancel')
        ];

        return Http::withBasicAuth($access_key, $secret_key)
            ->post($redirect_url, $data)
            ->throw(function (ClientResponse $response, RequestException $exception) {
                // dd($exception);
                throw new Exception("Something went wrong! Please try again");
            })->json();
    }


    //kyc form
    // public function kycForm($id)
    // {
    //     $basic_settings   = $this->basic_settings;
    //     $page_title = __("Verify Kyc");
    //     $api = KycApi::first();
    //     $url = $api->env == 'sandbox' ? $api->credentials->sandbox_sdk_url : $api->credentials->production_sdk_url;
    //     $user_id = $id;
    //     return view('user.auth.kyc-verification-api', compact(
    //         'page_title',
    //         'api',
    //         'url',
    //         'user_id'
    //     ));
    // }

    // public function kycFormSubmit(Request $request)
    // {
    //     try {
    //         $basic_settings = $this->basic_settings;
    //         if (!$basic_settings->kyc_verification) {
    //             return Response::error(['KYC verification is disabled'], [], 403);
    //         }

    //         if (!$request->has('code')) {
    //             return Response::error(['Authorization code is required'], [], 422);
    //         }

    //         if (!$request->has('user_id')) {
    //             return Response::error(['User ID not found'], [], 422);
    //         }

    //         $api = KycApi::first();
    //         if (!$api) {
    //             return Response::error(['KYC API configuration not found'], [], 500);
    //         }

    //         $api_config = $this->getKycApiConfig($api);
    //         $response = $this->makeKycApiRequest($api_config, $request->code);
    //         if (!isset($response['id_token'])) {
    //             return Response::error(['Invalid response from KYC provider'], [], 500);
    //         }
    //         $user = User::active()->where('id', $request->user_id)->first();
    //         try {
    //             $decoded = JWT::decode($response['id_token'], new Key($api_config['public_key'], 'RS256'));
    //             $user->update([
    //                 'kyc_verified' => GlobalConst::APPROVED,
    //                 'digital_id_response' => $decoded
    //             ]);

    //             return Response::success(['KYC verification successful']);
    //         } catch (Exception $e) {
    //             return Response::error(['Invalid token received'], [], 500);
    //         }
    //     } catch (Exception $e) {
    //         return Response::error([$e->getMessage()], [], 500);
    //     }
    // }


    // private function getKycApiConfig($api)
    // {
    //     return [
    //         'api_url' => $api->env == 'sandbox' ? $api->credentials->sandbox_base_url : $api->credentials->production_base_url,
    //         'sdk_url' => $api->env == 'sandbox' ? $api->credentials->sandbox_sdk_url : $api->credentials->production_sdk_url,
    //         'client_id' => $api->credentials->client_id,
    //         'client_secret' => $api->credentials->client_secret,
    //         'public_key' => $this->formatPublicKey($api->credentials->public_key)
    //     ];
    // }

    // private function formatPublicKey($raw_key)
    // {
    //     $formatted_key = chunk_split($raw_key, 64, "\n");
    //     return "-----BEGIN PUBLIC KEY-----\n$formatted_key-----END PUBLIC KEY-----\n";
    // }

    // private function makeKycApiRequest($config, $code)
    // {
    //     $token = base64_encode($config['client_id'] . ':' . $config['client_secret']);
    //     $redirect_uri = $config['sdk_url'] . '/oauth2/echo';

    //     return Http::asForm()
    //         ->withHeaders(['Authorization' => "Basic $token"])
    //         ->post($config['api_url'] . '/oauth2/token', [
    //             'redirect_uri' => $redirect_uri,
    //             'grant_type' => 'authorization_code',
    //             'code' => $code,
    //         ])->json();
    // }
    //Function to get the last UID
    public function getLastUid()
    {
        $lastUser  = User::orderBy('uid', 'desc')->first();
        return $lastUser  ? $lastUser->uid : 'QUA000000';
    }
    // Function to generate the next UID
    public function generateNextUid($lastUid)
    {
        preg_match('/(QU[A-Z])(\d{6})/', $lastUid, $matches);

        if (count($matches) === 3) {
            $prefix = $matches[1];
            $number = (int)$matches[2];

            if ($number < 999999) {
                $number++;
            } else {

                $prefix = 'Q' . chr(ord($prefix[1]) + 1);
                $number = 1;
            }

            $newUid = $prefix . str_pad($number, 6, '0', STR_PAD_LEFT);
            return $newUid;
        }

        return null;
    }
    public function logout()
    {
        Auth::user()->token()->revoke();
        $message = ['success' => [__('Logout Successfully!')]];
        return ApiHelpers::onlysuccess($message);
    }
    public function createQr($user)
    {
        $user = $user;
        $qrCode = $user->qrCode()->first();
        $in['user_id'] = $user->id;;
        $in['qr_code'] =  $user->email;
        if (!$qrCode) {
            UserQrCode::create($in);
        } else {
            $qrCode->fill($in)->save();
        }
        return $qrCode;
    }
}
