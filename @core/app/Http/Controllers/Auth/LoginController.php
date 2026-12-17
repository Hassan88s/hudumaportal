<?php

namespace App\Http\Controllers\Auth;

use App\Accountdeactive;
use App\Country;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Mail\BasicMail;
use App\User;
use Session;
use Str;
use Twilio\Rest\Client;
use Exception;
use App\Admin;
use App\Mail\AdminLoginOtpMail;
use Carbon\Carbon;
class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
//    protected $redirectTo = '/';
    public function redirectTo()
    {
        return route('homepage');
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('guest:admin')->except('logout');
    }

    /**
     * Override username functions
     * @since 1.0.0
     * */
    public function username()
    {
        return 'username';
    }

    /**
     * show admin login page
     * @since 1.0.0
     * */
    public function showAdminLoginForm()
    {
        
        return view('auth.admin.login');
    }

    /**
     * admin login system
     * */
    // public function adminLogin(Request $request)
    // {
        
    //     $email_or_username = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

    //     $this->validate($request, [
    //         'username' => 'required|string',
    //         'password' => 'required|min:6'
    //     ], [
    //         'username.required' => sprintf(__('required').'%s',$email_or_username),
    //         'password.required' => __('password required')
    //     ]);

    //     if (Auth::guard('admin')->attempt([$email_or_username => $request->username, 'password' => $request->password], $request->get('remember'))) {

    //         return response()->json([
    //             'msg' => __('Login Success Redirecting'),
    //             'type' => 'success',
    //             'status' => 'ok'
    //         ]);
    //     }
    //     return response()->json([
    //         'msg' => sprintf(__('Your or Password Is Wrong !!').'%s',$email_or_username),
    //         'type' => 'danger',
    //         'status' => 'not_ok'
    //     ]);
    // }
    
    public function adminLogin(Request $request)
    {
        $email_or_username = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
    
        $this->validate($request, [
            'username' => 'required|string',
            'password' => 'required|min:6'
        ], [
            'username.required' => sprintf(__('required') . '%s', $email_or_username),
            'password.required' => __('password required')
        ]);
    
        // Find admin
        $admin = Admin::where($email_or_username, $request->username)->first();
    
        if (!$admin || !Hash::check($request->password, $admin->password)) {
            // Record the attempt against the account that was aimed at, so a run
            // of these against one admin is visible in the log.
            \App\Services\AdminActivityLogger::log(
                'login_failed',
                __('Failed admin login attempt'),
                ['username_tried' => $request->username],
                $admin
            );

            return response()->json([
                'msg' => sprintf(__('Your Username or Password Is Wrong !!') . '%s', $email_or_username),
                'type' => 'danger',
                'status' => 'not_ok'
            ]);
        }
    
        // Dev escape hatch: set static_options.admin_otp_disabled = 1 to log in with
        // password only, for servers where outgoing email is unreliable.
        if ((string) (get_static_option('admin_otp_disabled') ?? '') === '1') {
            Auth::guard('admin')->login($admin, (bool) $request->get('remember'));
            \Log::warning('[Admin OTP] skipped — admin_otp_disabled is on', ['admin_id' => $admin->id, 'ip' => $request->ip()]);
            \App\Services\AdminActivityLogger::log('login', __('Logged in to the admin panel (OTP disabled)'), [], $admin);
            return response()->json([
                'status' => 'ok',
                'type'   => 'success',
                'msg'    => __('Login Success Redirecting'),
            ]);
        }

        // Optional: throttle resend (basic)
        if ($admin->otp_last_sent_at && Carbon::parse($admin->otp_last_sent_at)->diffInSeconds(now()) < 30) {
            return response()->json([
                'msg' => __('Please wait a few seconds before requesting OTP again.'),
                'type' => 'warning',
                'status' => 'not_ok'
            ]);
        }
    
        // Generate OTP
        $otpMinutes = 5;
        $otp = (string) random_int(100000, 999999);
    
        $admin->otp_code = Hash::make($otp); // store hashed OTP
        $admin->otp_expires_at = now()->addMinutes($otpMinutes);
        $admin->otp_attempts = 0;
        $admin->otp_last_sent_at = now();
        $admin->save();
        
            // Send email — never fail silently: a broken SMTP setup must say so
            try {
                Mail::to($admin->email)->send(new \App\Mail\AdminLoginOtpMail([
                    'otp' => $otp,
                    'minutes' => $otpMinutes,
                    'username' => $admin->username ?? ($admin->name ?? 'Admin'),
                ]));
            } catch (\Throwable $e) {
                \Log::error('[Admin OTP] email failed: ' . $e->getMessage(), ['admin_id' => $admin->id, 'email' => $admin->email]);
                return response()->json([
                    'status' => 'not_ok',
                    'type'   => 'danger',
                    'msg'    => __('Could not send the OTP email. Check the email/SMTP settings.') . ' (' . Str::limit($e->getMessage(), 140) . ')',
                ]);
            }


        // Return response for frontend to show OTP screen
        return response()->json([
            'status' => 'otp_required',
            'type' => 'success',
            'msg' => __('OTP sent to your email. Please enter it to continue.'),
            'admin_id' => $admin->id,
            // You can also return masked email:
            'email_masked' => Str::mask($admin->email, '*', 2, 6),
        ]);
    }
    
    public function verifyAdminOtp(Request $request)
{
    $this->validate($request, [
        'admin_id' => 'required|integer',
        'otp' => 'required|string|min:6|max:6',
        'remember' => 'nullable'
    ]);

    $admin = Admin::find($request->admin_id);

    if (!$admin || !$admin->otp_code || !$admin->otp_expires_at) {
        return response()->json([
            'status' => 'not_ok',
            'type' => 'danger',
            'msg' => __('Invalid OTP session. Please login again.'),
        ]);
    }

    if (now()->greaterThan($admin->otp_expires_at)) {
        $admin->otp_code = null;
        $admin->otp_expires_at = null;
        $admin->save();

        return response()->json([
            'status' => 'not_ok',
            'type' => 'danger',
            'msg' => __('OTP expired. Please login again.'),
        ]);
    }

    // Limit attempts
    if ($admin->otp_attempts >= 5) {
        return response()->json([
            'status' => 'not_ok',
            'type' => 'danger',
            'msg' => __('Too many attempts. Please login again.'),
        ]);
    }

    $admin->otp_attempts += 1;
    $admin->save();

    if (!Hash::check($request->otp, $admin->otp_code)) {
        \App\Services\AdminActivityLogger::log(
            'otp_failed',
            __('Entered the wrong admin OTP'),
            ['attempt' => $admin->otp_attempts],
            $admin
        );

        return response()->json([
            'status' => 'not_ok',
            'type' => 'danger',
            'msg' => __('Invalid OTP code.'),
        ]);
    }

    // OTP correct → clear OTP and login
    $admin->otp_code = null;
    $admin->otp_expires_at = null;
    $admin->otp_attempts = 0;
    $admin->save();

    Auth::guard('admin')->login($admin, (bool) $request->remember);

    \App\Services\AdminActivityLogger::log('login', __('Logged in to the admin panel'), [], $admin);

    return response()->json([
        'status' => 'ok',
        'type' => 'success',
        'msg' => __('Login Success Redirecting'),
    ]);
}
public function resendAdminOtp(Request $request)
{
    $this->validate($request, [
        'admin_id' => 'required|integer',
    ]);

    $admin = Admin::find($request->admin_id);
    if (!$admin) {
        return response()->json([
            'status' => 'not_ok',
            'type' => 'danger',
            'msg' => __('Invalid request.')
        ]);
    }

   // throttle
    if ($admin->otp_last_sent_at && Carbon::parse($admin->otp_last_sent_at)->diffInSeconds(now()) < 30) {
        return response()->json([
            'status' => 'not_ok',
            'type' => 'warning',
            'msg' => __('Please wait before resending OTP.')
        ]);
    }

    $otpMinutes = 5;
    $otp = (string) random_int(100000, 999999);

    $admin->otp_code = Hash::make($otp);
    $admin->otp_expires_at = now()->addMinutes($otpMinutes);
    $admin->otp_attempts = 0;
    $admin->otp_last_sent_at = now();
    $admin->save();

  
    try {
        Mail::to($admin->email)->send(new \App\Mail\AdminLoginOtpMail([
            'otp' => $otp,
            'minutes' => $otpMinutes,
            'username' => $admin->username ?? ($admin->name ?? 'Admin'),
        ]));
    } catch (\Throwable $e) {
        \Log::error('[Admin OTP] resend failed: ' . $e->getMessage(), ['admin_id' => $admin->id]);
        return response()->json([
            'status' => 'not_ok',
            'type'   => 'danger',
            'msg'    => __('Could not send the OTP email. Check the email/SMTP settings.') . ' (' . Str::limit($e->getMessage(), 140) . ')',
        ]);
    }

    return response()->json([
        'status' => 'ok',
        'type' => 'success',
        'msg' => __('OTP resent to your email.'),
    ]);
}


    /**
     * Show the application's login form.
     *
     * @return \Illuminate\Http\Response
     */
    public function userLogin(Request $request)
    {
        if($request->isMethod('post')){
            $email_or_username = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $request->validate([
                'username' => 'required|string',
                'password' => 'required|min:6'
            ],
                [
                    'username.required' => sprintf(__('required').'%s',$email_or_username),
                    'password.required' => __('password required')
                ]);

            if (Auth::guard('web')->attempt([$email_or_username => $request->username, 'password' => $request->password],$request->get('remember'))){
                // check account delete status
                $user = Accountdeactive::select(['user_id','status'])
                    ->where('user_id', Auth::guard('web')->user()->id)
                    ->where('status', 1)
                    ->first();

                if (!empty($user)){
                    if ($user->account_status?->status === 1){
                        return response()->json([
                            'msg' => __('Your account has been deleted'),
                            'type' => 'danger',
                            'status' => 'account-delete'
                        ]);
                    }
                }else{

                    if(Auth::user()->user_type==0){
                        return response()->json([
                            'msg' => __('Login Success Redirecting'),
                            'type' => 'success',
                            'status' => 'seller-login'
                        ]);

                    }else{
                        return response()->json([
                            'msg' => __('Login Success Redirecting'),
                            'type' => 'success',
                            'status' => 'buyer-login'
                        ]);
                    }


                }
            }

            return response()->json([
                'msg' => sprintf(__('Your %s or Password Is Wrong !!'),$email_or_username),
                'type' => 'danger',
                'status' => 'not_ok'
            ]);
        }

        return view('frontend.user.login');
    }



    // user login page get
    public function setPhoneNumber(Request $request)
    {

        if($request->isMethod('post')){
            if(!empty($request->full_number)){
                $user_details = User::where('phone', $request->full_number)->first();
                if (empty($user_details)){
                    $cleaned_number = str_replace('-', '', $request->phone);
                    $remove_plus_number = str_replace('+', '', $request->full_number);
                    $trim_first_two_string = substr($request->full_number, 2);
                    $trim_first_three_string = substr($request->full_number, 3);
                    $trim_first_four_string = substr($request->full_number, 4);

                    $user_details = User::where(function ($query) use ($cleaned_number, $request, $remove_plus_number, $trim_first_two_string, $trim_first_three_string, $trim_first_four_string) {
                        $query->where('phone', $cleaned_number)
                            ->orWhere('phone', $request->input('full_number'))
                            ->orWhere('phone', $remove_plus_number)
                            ->orWhere('phone', $trim_first_two_string)
                            ->orWhere('phone', $trim_first_three_string)
                            ->orWhere('phone', $trim_first_four_string);
                    })->first();

                    if (!empty($user_details->phone) && strpos($user_details->phone, '+') !== 0) {
                        // update phone number
                        $user_details->update([
                            'phone' => $request->full_number,
                        ]);
                    }

                }
            }else{
                return redirect()->back()->with([ 'msg' => __('Phone Number is required'), 'type' => 'danger' ]);
            }

            if (!empty($user_details)){
                if($user_details->otp_code && now()->isAfter($user_details->otp_expire_at) || is_null($user_details->otp_code)){
                        /* Generate An OTP */
                        $this->generateOtp($user_details->phone);
                        $this->sendSMS($user_details->phone);
                }
                return view('frontend.user.otp-verification',compact('user_details'));
            }else{
                return back()->with(['msg' => __('Your Phone Number is Not match'),'type' => 'danger']);
            }
        }

        $countries = Country::where('status', 1)->get();
        $restricted_countries = $countries->pluck('country_code')->toJson();
        return view('frontend.user.set-phone-number-to-login-otp-code', compact('restricted_countries'));
    }


    // login with OTP
    public function loginWithOtpCode(Request $request)
    {

        $user_details = User::where(['id' => $request->user_id,'otp_code' => $request->otp_code])->first();
        if (empty($request->otp_code)){
            return back()->with(['msg' => __('OTP code is required'),'type' => 'danger']);
        }

        if (empty($user_details)){
            $user_details = User::findOrFail($request->user_id);
            toastr()->error(__('OTP code doesn’t match.'));
            return view('frontend.user.otp-verification', compact('user_details'));
        }

        if ($user_details->otp_code && now()->isAfter($user_details->otp_expire_at)){
            $user_details = User::findOrFail($request->user_id);
            toastr()->error(__('Your OTP has been expired.'));
            return view('frontend.user.otp-verification', compact('user_details'));
        }

        if(!is_null($user_details)){
            Auth::login($user_details);
            if($user_details->user_type==0){
                return redirect()->route('seller.dashboard');
            }else{
                return redirect()->route('buyer.dashboard');
            }
        }

    }

    public function resentOtpCodeLogin($user_id){

        $user_details = User::findOrFail($user_id);
        if(!empty($user_details->otp_code)) {
            /* Generate An OTP */
            if($user_details->otp_code && now()->isAfter($user_details->otp_expire_at)){
                $userOtp = $this->generateOtp($user_details->phone);
                $this->sendSMS($user_details->phone);
            }
        }

        return view('frontend.user.otp-verification', compact('user_details'));
    }


    public function generate(Request $request)
    {
        /* Generate An OTP */
        $userOtp = $this->generateOtp($request->phone);
        $this->sendSMS($request->phone);
        return redirect()->route('otp.verification', ['user_id' => $userOtp->id])
            ->with('success',  __("OTP has been sent on Your Mobile Number."));
    }

    // todo: first user get then user otp create in user table
    public function generateOtp($phone_no)
    {
            $userOtp = User::select('id', 'otp_code', 'otp_expire_at', 'phone')->where('phone', $phone_no)->first();
            /* Create a New OTP */
            if (!empty($userOtp)){
                $now = now();
                if (!empty(get_static_option('user_otp_expire_time'))){
                    if (get_static_option('user_otp_expire_time') == 30){
                        $add_second = get_static_option('user_otp_expire_time');
                        User::where('id', $userOtp->id)->update([
                            'otp_code' => rand(123456, 999999),
                            'otp_expire_at' => $now->addSecond($add_second)
                        ]);
                    }else{
                        $add_minutes = get_static_option('user_otp_expire_time');
                        User::where('id', $userOtp->id)->update([
                            'otp_code' => rand(123456, 999999),
                            'otp_expire_at' => $now->addMinutes($add_minutes)
                        ]);
                    }
                }else{
                    User::where('id', $userOtp->id)->update([
                        'otp_code' => rand(123456, 999999),
                        'otp_expire_at' => $now->addMinutes(1)
                    ]);
                }

            }


    }


    //todo: otp send code with Twilio
    public function sendSMS($receiverNumber)
    {
        // find user
        $user_details = User::select('id', 'otp_code', 'otp_expire_at')->where('phone', $receiverNumber)->first();
        $otp_with_message = __('Login OTP is');
        $message = $otp_with_message. ': ' .$user_details->otp_code;
        try{
            $account_sid = getenv("TWILIO_SID");
            $auth_token = getenv("TWILIO_AUTH_TOKEN");
            $twilio_number = getenv("TWILIO_NUMBER");
            $client = new Client($account_sid, $auth_token);

            $client->messages->create($receiverNumber,  [
                'from' => $twilio_number,
                'body' => $message
            ]);
            info(__('SMS Sent Successfully.'));

        } catch (Exception $e) {
            info("Error: ". $e->getMessage());
        }
    }


    public function userLoginOnline(Request $request)
    {
        $email_or_username = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|min:6'
        ],
            [
                'username.required' => sprintf(__('required').'%s',$email_or_username),
                'password.required' => __('password required')
            ]);

        if (Auth::guard('web')->attempt([$email_or_username => $request->username, 'password' => $request->password],$request->get('remember'))){

            return redirect()->back();

        }
        return redirect()->back();
    }

    public function userForgetPassword(Request $request){

        if($request->isMethod('post')){
            $this->validate($request,[
                'email' => 'required|email'
            ],[
                'email.required' => __('Email is required')
            ]);

            $email = User::select('email')->where('email',$request->email)->count();
            if($email >= 1){
                $password = Str::random(6);
                $new_password = Hash::make($password );
                User::where('email',$request->email)->update(['password'=>$new_password]);
                try {
                    $message_body = __('Here is your new password').' <span class="verify-code">'.$password.'</span>';
                    Mail::to($request->email)->send(new BasicMail([
                        'subject' => __('Your new password send'),
                        'message' => $message_body
                    ]));
                }catch (\Exception $e){

                }

                return redirect()->back()->with(['msg' => __('Password generate success.Check email for new password'),'type' => 'success' ]);
            }
            return redirect()->back()->with(Session::flash('msg', __('Email does not exists') ));
        }
        return view('frontend.user.forget-password-form');
    }


}