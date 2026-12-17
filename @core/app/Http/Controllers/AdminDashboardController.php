<?php

namespace App\Http\Controllers;

use App\Admin;
use App\Helpers\FlashMsg;
use App\Helpers\LanguageHelper;
use App\Language;
use App\User;
use App\Order;
use App\Service;
use App\PayoutRequest;
use App\Services\RevenueService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;
use DB;
use function GuzzleHttp\Promise\all;

class AdminDashboardController extends Controller
{
    public function __construct() {
        $this->middleware('auth:admin');
        $this->middleware('permission:appearance-menubar-settings',['only'=>['menubar_settings','update_menubar_settings']]);
        $this->middleware('permission:appearance-home-variant',['only'=>['home_variant','update_home_variant']]);
    }

    public function adminIndex(RevenueService $revenue)
    {
        // Platform revenue is not for every admin. Anyone without
        // 'dashboard-finance' gets the dashboard with the money left out —
        // and the figures are never calculated, so they cannot leak into the
        // page source or the chart scripts either.
        $admin = Auth::guard('admin')->user();

        $can_see_finance = $admin && $admin->can('dashboard-finance');

        // The dashboard's whole statistics area — how many sellers and buyers
        // there are, what is pending, which services sell best — is a picture
        // of the business. Roles that are not meant to have it get the page
        // without the numbers, and nothing is queried for them, so there is
        // nothing to read in the page source either.
        $can_see_stats = $admin && $admin->can('dashboard-stats');

        $total_admin = $can_see_stats ? Admin::count() : 0;
        $total_seller = $can_see_stats ? User::where('user_type',0)->count() : 0;
        $total_buyer = $can_see_stats ? User::where('user_type',1)->count() : 0;
        /*
         * Everything the platform earned, not just order commission. The
         * tile used to sum commission_amount alone, which on a site running
         * subscriptions, promoted services or rides understated the business
         * by most of it. RevenueService owns the list of streams so this
         * figure and the Revenue Breakdown page cannot disagree.
         */
        $total_earning = $can_see_finance ? $revenue->total() : 0;
        $pending_order = $can_see_stats ? Order::where('status',0)->whereNot('payment_status', '')->count() : 0;
        $pending_service = $can_see_stats ? Service::where('status',0)->count() : 0;
        $pending_payout_request = $can_see_stats ? PayoutRequest::where('status',0)->count() : 0;
        $new_user_today = $can_see_stats ? User::whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at',Carbon::now()->month)
            ->whereDay('created_at',Carbon::now()->day)
            ->count() : 0;


        $most_viewed_10_services = $can_see_stats ? Service::select('id','title','price','view')
        ->where(['status'=>1,'is_service_on'=>1])
        ->orderByDesc('view')
        ->take(10)
        ->get() : collect();

        $most_sell_10_services = $can_see_stats ? Order::selectRaw('service_id, COUNT(orders.service_id) as total')
            ->with('service')
            ->groupBy('service_id')
            ->orderBy('total','desc')
            ->take(10)
            ->get() : collect();


        //get last 12 months data
        $month_list = [];
        $monthly_income_list = [];
        $monthly_order_list = [];

        for($i= 0; $i < 12; $i++){

            $month = \Carbon\Carbon::parse(date('Y') . '-01-01')->addMonth($i);
            $month_list[] = $month->shortMonthName;

            $monthly_order_list[] = $can_see_stats
                ? Order::whereYear('created_at', Carbon::now()->year)
                    ->whereMonth('created_at', $month)
                    ->count()
                : 0;
        }

        // One bucketed query per revenue stream rather than one per month,
        // and the same streams the earning tile counts.
        $monthly_income_list = $can_see_finance
            ? $revenue->monthly(Carbon::now()->startOfYear(), Carbon::now()->endOfYear())
            : array_fill(0, 12, 0);


        //get last 30 days data
        $currentDateTime = Carbon::now()->format("d M");
        $days_list = [];
        $daily_income_list = [];
        $daily_order_list = [];

        for ($i=29; $i >= 0; $i--) { 
            $days_list[] = Carbon::parse($currentDateTime)->subDay($i)->format("d M");
            $daily_order_list[] = $can_see_stats
                ? Order::whereYear('created_at', Carbon::now()->year)
                    ->whereDay('created_at',Carbon::now()->subDay($i))
                    ->count()
                : 0;
        }

        $daily_income_list = $can_see_finance ? $revenue->daily(30) : array_fill(0, 30, 0);

        return view('backend.admin-home',compact(
            'total_admin',
            'total_seller',
            'total_buyer',
            'total_earning',
            'pending_order',
            'pending_service',
            'pending_payout_request',
            'new_user_today',
            'most_viewed_10_services',
            'most_sell_10_services',
            'month_list',
            'days_list',
            'daily_income_list',
            'monthly_income_list',
            'monthly_order_list',
            'daily_order_list',
            'can_see_finance',
            'can_see_stats'
        ));
    }

    public function lang_change_backend(Request $request)
    {
        $data = $request->lang ?? LanguageHelper::default_slug();
        return response()->json($data);
    }

    public function admin_settings(){
        return view('auth.admin.settings');
    }

    public function admin_profile_update(Request $request){
        $this->validate($request,[
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
            'image' => 'nullable|string',
             'description'=> 'nullable',
            'designation'=> 'nullable'
        ]);

        Admin::find(Auth::user()->id)->update([
            'name'=>$request->name,
            'email' => $request->email ,
            'image' => $request->image ,
            'description' => $request->description ,
            'designation' => $request->designation
        ]);
        return redirect()->back()->with(['msg' => __('Profile Update Success' ), 'type' => 'success']);
    }

    public function admin_password_chagne(Request $request){
        $this->validate($request, [
            'old_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed'
        ]);

        $user = Admin::findOrFail(Auth::guard('admin')->user()->id);

        if (Hash::check($request->old_password ,$user->password)){

            $user->password = Hash::make($request->password);
            $user->save();
            \App\Services\AdminActivityLogger::log('update', __('Changed their own admin password'));

            // Was Auth::logout() - the default guard, which left the admin signed in.
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login')->with(['msg'=> __('Password Changed Successfully'),'type'=> 'success']);
        }

        return redirect()->back()->with(['msg'=> __('Somethings Going Wrong! Please Try Again or Check Your Old Password'),'type'=> 'danger']);
    }

    public function adminLogout(Request $request){
        // Log before the session goes, or there is no admin left to attribute it to.
        \App\Services\AdminActivityLogger::log('logout', __('Logged out of the admin panel'));

        /*
         * This was Auth::logout(), which acts on the default 'web' guard and so
         * never touched the admin session - the admin stayed signed in after
         * clicking Log out. Clear the right guard, then drop the session
         * entirely so the old cookie cannot be replayed.
         */
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with(['msg'=>__('You Logged Out !!'),'type'=> 'danger']);
    }

    public function admin_profile(){
        return view('auth.admin.edit-profile');
    }

    public function admin_password(){
        return view('auth.admin.change-password');
    }

    public function menubar_settings(){
        $all_languages = Language::all();
        return view('backend.pages.menubar-settings')->with(['all_languages' => $all_languages]);;
    }

    public function update_menubar_settings(Request $request){
        $all_languages = Language::all();

        foreach ($all_languages as $lang){
            $this->validate($request, [
                'menubar_button_'.$lang->slug.'_text'=> 'nullable|string',
                'menubar_button_'.$lang->slug.'_url'=> 'nullable|string',
            ]);

            $fields = [
                'menubar_button_'.$lang->slug.'_text',
                'menubar_button_'.$lang->slug.'_url',
            ];
            foreach ($fields as $field){
                if ($request->has($field)){
                    update_static_option($field,$request->$field);
                }
            }
            update_static_option('menubar_button',$request->menubar_button);
        }

        return redirect()->back()->with(FlashMsg::settings_update());
    }

    public function cache_settings(){
          return view('backend.general-settings.cache-settings');
    }

    public function update_cache_settings(Request $request){

         $this->validate($request,[
            'cache_type' => 'required|string'
        ]);

        Artisan::call($request->cache_type.':clear');

        return redirect()->back()->with(['msg'=> __('Cache Cleaned...') ,'type'=> 'success']);
    }

    public function dark_mode_toggle(Request $request){
        
        $data = get_static_option('site_admin_dark_mode');
        if($request->mode == 'off' || empty($data)){
            update_static_option('site_admin_dark_mode','on');
        }
        if($request->mode == 'on'){
            update_static_option('site_admin_dark_mode','off');
        }

        return response()->json(['status'=>'done']);
    }

    // buyer seller dashboard variant
    public function dashboard_variant()
    {
        return view('backend.theme-variant.dashboard-variant');
    }

    public function update_dashboard_variant_buyer_seller(Request $request)
    {

            $this->validate($request, [
                'start_week_from' => 'required'
            ]);
            update_static_option('start_week_from', $request->start_week_from);
            return redirect()->back()->with(['msg' => __('Updated..'), 'type' => 'success']);

    }

}