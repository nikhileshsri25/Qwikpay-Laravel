<?php

namespace App\Http\Controllers\User\Auth;

use Exception;
use Carbon\Carbon;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Arr;
use App\Models\Admin\KycApi;
use Illuminate\Http\Request;
use App\Constants\GlobalConst;
use App\Models\Admin\SetupKyc;
use App\Models\UserAuthorization;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Response;
use App\Traits\User\RegisteredUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Session;
use App\Traits\ControlDynamicInputFields;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Notification;
use App\Providers\Admin\BasicSettingsProvider;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Validation\ValidationException;
use App\Notifications\User\Auth\SendVerifyCode;
use App\Traits\AdminNotifications\AuthNotifications;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as ClientResponse;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers, RegisteredUsers, ControlDynamicInputFields, AuthNotifications;

    protected $basic_settings;

    public function __construct()
    {
        $this->basic_settings = BasicSettingsProvider::get();
    }

    /**
     * Show the application registration form.
     *
     * @return \Illuminate\View\View
     */
    public function showRegistrationForm($refer = null)
    {
        if ($refer && !User::where('refer_code', $refer)->exists()) {
            $refer = "";
        }

        //for testing purpose remove this line after testing
        if ($this->basic_settings->kyc_verification) {
            return redirect()->route('user.kyc');
        }
        Session::put('refer', $refer);
        $client_ip = request()->ip() ?? false;
        $user_country = geoip()->getLocation($client_ip)['country'] ?? "";

        $page_title = __("User Registration");
        return view('user.auth.register', compact(
            'page_title',
            'user_country',
        ));
    }
    //========================before registration======================================

    public function sendVerifyCode(Request $request)
    {
        $basic_settings = $this->basic_settings;
        if ($basic_settings->agree_policy) {
            $agree = 'required';
        } else {
            $agree = '';
        }
        $validator = Validator::make($request->all(), [
            'email'         => 'required|email',
            'agree'         =>  $agree,

        ]);
        $validated = $validator->validate();

        $field_name = "username";
        if (check_email($validated['email'])) {
            $field_name = "email";
        }

        $exist = User::where($field_name, $validated['email'])->first();
        if ($exist) return back()->with(['error' => [__('User already  exists, please try with another email')]]);
        $code = generate_random_code();
        $data = [
            'user_id'       =>  0,
            'email'         => $validated['email'],
            'code'          => $code,
            'token'         => generate_unique_string("user_authorizations", "token", 200),
            'created_at'    => now(),
        ];
        DB::beginTransaction();
        try {
            if ($basic_settings->email_verification == false) {
                Session::put('register_email', $validated['email']);
                return redirect()->route("user.register.form");
            }
            DB::table("user_authorizations")->insert($data);
            Session::put('register_email', $validated['email']);
            try {
                if ($basic_settings->email_notification == true && $basic_settings->email_verification == true) {
                    Notification::route("mail", $validated['email'])->notify(new SendVerifyCode($validated['email'], $code));
                }
            } catch (Exception $e) {
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with(['error' => [__('Something went wrong! Please try again.')]]);
        };

        return redirect()->route('user.email.verify', $data['token'])->with(['success' => [__('Verification code sended to your email address.')]]);
    }
    public function verifyCode(Request $request, $token)
    {
        $request->merge(['token' => $token]);
        $request->validate([
            'token'     => "required|string|exists:user_authorizations,token",
            'code'      => "required|array",
            'code.*'    => "required|numeric",
        ]);
        $code = $request->code;
        $code = implode("", $code);
        $otp_exp_sec = BasicSettingsProvider::get()->otp_exp_seconds ?? GlobalConst::DEFAULT_TOKEN_EXP_SEC;
        $auth_column = UserAuthorization::where("token", $request->token)->where("code", $code)->first();
        if (!$auth_column) {
            return back()->with(['error' => [__('The verification code does not match')]]);
        }
        if ($auth_column->created_at->addSeconds($otp_exp_sec) < now()) {
            $auth_column->delete();
            return redirect()->route('user.register')->with(['error' => [__('Session expired. Please try again')]]);
        }
        try {
            $auth_column->delete();
        } catch (Exception $e) {
            return redirect()->route('user.register')->with(['error' => [__('Something went wrong! Please try again.')]]);
        }

        return redirect()->route("user.register.form")->with(['success' => [__('Otp successfully verified')]]);
    }
    public function resendCode()
    {
        $email = session()->get('register_email');
        $resend = UserAuthorization::where("email", $email)->first();
        if ($resend) {
            if (Carbon::now() <= $resend->created_at->addMinutes(GlobalConst::USER_VERIFY_RESEND_TIME_MINUTE)) {
                throw ValidationException::withMessages([
                    'code'      => __('You can resend the verification code after') . ' ' . Carbon::now()->diffInSeconds($resend->created_at->addMinutes(GlobalConst::USER_PASS_RESEND_TIME_MINUTE)) . ' ' . __('seconds'),
                ]);
            }
        }

        $code = generate_random_code();
        $data = [
            'user_id'       =>  0,
            'email'         => $email,
            'code'          => $code,
            'token'         => generate_unique_string("user_authorizations", "token", 200),
            'created_at'    => now(),
        ];
        DB::beginTransaction();
        try {
            $oldToken = UserAuthorization::where("email", $email)->get();
            if ($oldToken) {
                foreach ($oldToken as $token) {
                    $token->delete();
                }
            }
            DB::table("user_authorizations")->insert($data);
            try {
                Notification::route("mail", $email)->notify(new SendVerifyCode($email, $code));
            } catch (Exception $e) {
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with(['error' => [__('Something went wrong! Please try again.')]]);
        }
        return redirect()->route('user.email.verify', $data['token'])->with(['success' => [__('Verification code resend success')]]);
    }
    public function registerView()
    {
        $basic_settings   = $this->basic_settings;
        $email =   session()->get('register_email');
        $refer = session()->get('refer');

        if ($email == null) {
            return redirect()->route('user.register');
        }
        $page_title = __("User Registration");
        return view('user.auth.register-kyc', compact(
            'page_title',
            'email',
            'refer'
            // 'api',
            // 'url'

        ));
    }
    //========================before registration======================================

    /**
     * Handle a registration request for the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $basic_settings             = $this->basic_settings;
        $validated = $this->validator($request->all())->validate();

        try {
            $validated['phone_code'] = get_country_phone_code($validated['country']);
        } catch (Exception $e) {
            return $this->breakAuthentication($e->getMessage());
        }

        $validated['mobile']        = remove_speacial_char($validated['phone']);
        $validated['mobile_code']   = remove_speacial_char($validated['phone_code']);
        $complete_phone             = $validated['mobile_code'] . $validated['mobile'];

        if (User::where('full_mobile', $complete_phone)->exists()) {
            throw ValidationException::withMessages([
                'phone'     => __('Phone number is already exists'),
            ]);
        }
        $userName = make_username($validated['firstname'], $validated['lastname']);
        $check_user_name = User::where('username', $userName)->first();
        if ($check_user_name) {
            $userName = $userName . '-' . rand(123, 456);
        }

        $lastUid = $this->getLastUid();

        $validated['uid'] = $this->generateNextUid($lastUid);
        $validated['full_mobile']       = $complete_phone;
        $validated = Arr::except($validated, ['agree', 'phone_code', 'phone']);
        // $validated['email_verified']    = ($basic_settings->email_verification == true) ? false : true;
        $validated['email_verified']    = true;
        $validated['sms_verified']      = ($basic_settings->sms_verification == true) ? false : true;
        $validated['kyc_verified']      = ($basic_settings->kyc_verification == true) ? false : true;
        $validated['password']          = Hash::make($validated['password']);
        $validated['username']          = $userName;
        $validated['refer_code']        = generate_unique_string("users", "refer_code", 8, 'number');
        $validated['address']           = [
            'country' => $validated['country'],
            'city' => $validated['city'],
            'zip' => $validated['zip_code'],
            'state' => '',
            'address' => '',
        ];
        $data = event(new Registered($user = $this->create($validated)));
        $request->session()->forget('register_info');
        // session()->forget('register_email');
        // session()->forget('refer');
        $this->guard()->login($user);
        return $this->registered($request, $user);
    }


    public function verifyKyc()
    {
        // $basic_settings   = $this->basic_settings;
        // $page_title = __("Verify Kyc");
        $api = KycApi::first();
        // $user = auth()->user();
        // if(!$user->idenfy_response){
        //     $create_token = $this->createToken($api);
        //     $user->idenfy_response = $create_token['authToken'];
        //     $user->update([
        //         'idenfy_response' => $create_token
        //     ]);
        // }
            $create_token = $this->createToken($api);

        $url = $api->env == 'sandbox' ? $api->credentials->sandbox_url : $api->credentials->production_url;
        // $redirect_url = $url . 'redirect?authToken=' .  $user->idenfy_response;
        $redirect_url = $url . 'redirect?authToken=' . $create_token['authToken'];

        return redirect()->away($redirect_url);

        // $update_data = json_decode(json_encode($user->idenfy_response), true);
        // $update_data['token_response'] = $response;
        // return view('user.auth.kyc-verification', compact(
        //     'page_title',
        //     'api',
        //     'url'
        // ));
    }

    public function createToken($api)
    {
        $url = $api->env == 'sandbox' ? $api->credentials->sandbox_url : $api->credentials->production_url;
        $access_key = $api->credentials->access_key;
        $secret_key = $api->credentials->secret_key;
        $redirect_url = $url . 'token';
        $client_id = auth()->user()->uid ?? 'FC4F6B';
        $data = [
            'clientId' => $client_id,
            'tokenType' => 'DOCUMENT',
            // 'successUrl' => route('user.idenfy.success'),
            // 'errorUrl' => route('user.idenfy.failed'),
            // 'unverifiedUrl' => route('user.idenfy.cancel'),
            // 'callbackUrl'  => 'https://webhook.site/1fb63dc2-5363-415c-90e9-e29471f55cae'
        ];

        return Http::withBasicAuth($access_key, $secret_key)
            ->post($redirect_url, $data)
            ->throw(function (ClientResponse $response, RequestException $exception) {
                dd($exception);
                throw new Exception("Something went wrong! Please try again");
            })->json();
    }

    public function successIdenfy(Request $request)
    {
       dd($request->all());
    }

    public function cancelIdenfy(Request $request)
    {
        return redirect()->route('user.kyc')->with(['error' => [__('KYC verification canceled! Please try again')]]);
    }

    public function failedIdenfy(Request $request)
    {
        return redirect()->route('user.kyc')->with(['error' => [__('KYC verification failed! Please try again')]]);
    }

    public function submitKyc(Request $request)
    {
        try {
            $basic_settings = $this->basic_settings;
            if (!$basic_settings->kyc_verification) {
                return Response::error(['KYC verification is disabled'], [], 403);
            }

            if (!$request->has('code')) {
                return Response::error(['Grant code is required'], [], 422);
            }

            $user = auth()->user();
            $api = KycApi::first();
            if (!$api) {
                return Response::error(['KYC API configuration not found'], [], 500);
            }

            // Set API configurations
            $api_config = [
                'api_url' => $api->env == 'sandbox' ? $api->credentials->sandbox_base_url : $api->credentials->production_base_url,
                'sdk_url' => $api->env == 'sandbox' ? $api->credentials->sandbox_sdk_url : $api->credentials->production_sdk_url,
                'client_id' => $api->credentials->client_id,
                'client_secret' => $api->credentials->client_secret,
                'public_key' => $this->formatPublicKey($api->credentials->public_key)
            ];

            $response = $this->makeKycApiRequest($api_config, $request->code);
            if (!isset($response['id_token'])) {
                return Response::error(['Invalid response from KYC provider'], [], 500);
            }

            try {
                $decoded = JWT::decode($response['id_token'], new Key($api_config['public_key'], 'RS256'));
            } catch (Exception $e) {
                return Response::error(['Invalid token received'], [], 500);
            }

            $user->update([
                'kyc_verified' => GlobalConst::APPROVED,
                'digital_id_response' => $decoded
            ]);

            Session::flash('success', [__("KYC verification successful!")]);
            return Response::success(['KYC verification successful!']);
        } catch (Exception $e) {
            return Response::error([$e->getMessage()], [], 500);
        }
    }

    private function formatPublicKey($raw_key)
    {
        $formatted_key = chunk_split($raw_key, 64, "\n");
        return "-----BEGIN PUBLIC KEY-----\n$formatted_key-----END PUBLIC KEY-----\n";
    }

    private function makeKycApiRequest($config, $code)
    {
        $token = base64_encode($config['client_id'] . ':' . $config['client_secret']);
        $redirect_uri = $config['sdk_url'] . '/oauth2/echo';

        return Http::asForm()
            ->withHeaders(['Authorization' => "Basic $token"])
            ->post($config['api_url'] . '/oauth2/token', [
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code',
                'code' => $code,
            ]);
    }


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

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    public function validator(array $data)
    {

        $basic_settings = $this->basic_settings;
        $passowrd_rule = "required|string|min:6|confirmed";
        if ($basic_settings->secure_password) {
            $passowrd_rule = ["required", "confirmed", Password::min(8)->letters()->mixedCase()->numbers()->symbols()->uncompromised()];
        }
        if ($basic_settings->agree_policy) {
            $agree = 'required';
        } else {
            $agree = '';
        }

        return Validator::make($data, [
            'firstname'     => 'required|string|max:60',
            'lastname'      => 'required|string|max:60',
            'email'         => 'required|string|email|max:150|unique:users,email',
            'password'      => $passowrd_rule,
            'country'       => 'required|string|max:150',
            'city'          => 'required|string|max:150',
            'phone_code'    => 'required|string|max:10',
            'phone'         => 'required|string|max:20',
            'zip_code'         => 'required|string|max:8',
            'agree'         =>  $agree,
        ]);
    }


    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        return User::create($data);
    }


    /**
     * The user has been registered.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function registered(Request $request, $user)
    {
        try {
            $basic_settings = $this->basic_settings;
            $user->createQr();
            $this->createUserWallets($user);
            $this->createAsReferUserIfExists($request, $user);
            $this->registerNotificationToAdmin($user);
            if ($basic_settings->kyc_verification) {
                return redirect()->route('user.kyc');
            }
            return redirect()->intended(route('user.dashboard'));
        } catch (Exception $e) {
            $this->guard()->logout();
            $user->delete();
            return redirect()->back()->with(['error' => [__('Something went wrong! Please try again')]]);
        }
    }
}
