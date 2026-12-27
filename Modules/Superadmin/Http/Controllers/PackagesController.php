<?php

namespace Modules\Superadmin\Http\Controllers;

use App\System;
use App\Business;
use Carbon\Carbon;
use App\Utils\SMSUtil;
use App\Utils\ModuleUtil;
use App\Utils\BusinessUtil;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\Subscription;

class PackagesController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil, ModuleUtil $moduleUtil)
    {
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $packages = Package::orderby('sort_order', 'asc')
                    ->paginate(20);

        //Get all module permissions and convert them into name => label
        $permissions = $this->moduleUtil->getModuleData('superadmin_package');
        $permission_formatted = [];
        foreach ($permissions as $permission) {
            foreach ($permission as $details) {
                $permission_formatted[$details['name']] = $details['label'];
            }
        }

        return view('superadmin::packages.index')
            ->with(compact('packages', 'permission_formatted'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $intervals = ['days' => __('lang_v1.days'), 'months' => __('lang_v1.months'), 'years' => __('lang_v1.years')];
        $currency = System::getCurrency();
        $permissions = $this->moduleUtil->getModuleData('superadmin_package');

        return view('superadmin::packages.create')
            ->with(compact('intervals', 'currency', 'permissions'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['name', 'description', 'location_count', 'user_count', 'product_count', 'invoice_count', 'interval', 'interval_count', 'trial_days', 'price', 'sort_order', 'is_active', 'custom_permissions', 'is_private', 'is_one_time', 'enable_custom_link', 'custom_link',
                'custom_link_text', ]);

            $currency = System::getCurrency();

            $input['price'] = $this->businessUtil->num_uf($input['price'], $currency);
            $input['is_active'] = empty($input['is_active']) ? 0 : 1;
            $input['created_by'] = $request->session()->get('user.id');

            $input['is_private'] = empty($input['is_private']) ? 0 : 1;
            $input['is_one_time'] = empty($input['is_one_time']) ? 0 : 1;
            $input['enable_custom_link'] = empty($input['enable_custom_link']) ? 0 : 1;

            $input['custom_link'] = empty($input['enable_custom_link']) ? '' : $input['custom_link'];
            $input['custom_link_text'] = empty($input['enable_custom_link']) ? '' : $input['custom_link_text'];

            $package = new Package;
            $package->fill($input);
            $package->save();

            $output = ['success' => 1, 'msg' => __('lang_v1.success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()
            ->action([\Modules\Superadmin\Http\Controllers\PackagesController::class, 'index'])
            ->with('status', $output);
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show()
    {
        return view('superadmin::show');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $packages = Package::where('id', $id)
                            ->first();

        $intervals = ['days' => __('lang_v1.days'), 'months' => __('lang_v1.months'), 'years' => __('lang_v1.years')];

        $permissions = $this->moduleUtil->getModuleData('superadmin_package', true);

        return view('superadmin::packages.edit')
               ->with(compact('packages', 'intervals', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $packages_details = $request->only(['name', 'id', 'description', 'location_count', 'user_count', 'product_count', 'invoice_count', 'interval', 'interval_count', 'trial_days', 'price', 'sort_order', 'is_active', 'custom_permissions', 'is_private', 'is_one_time', 'enable_custom_link', 'custom_link', 'custom_link_text']);

            $packages_details['is_active'] = empty($packages_details['is_active']) ? 0 : 1;
            $packages_details['custom_permissions'] = empty($packages_details['custom_permissions']) ? null : $packages_details['custom_permissions'];

            $packages_details['is_private'] = empty($packages_details['is_private']) ? 0 : 1;
            $packages_details['is_one_time'] = empty($packages_details['is_one_time']) ? 0 : 1;
            $packages_details['enable_custom_link'] = empty($packages_details['enable_custom_link']) ? 0 : 1;
            $packages_details['custom_link'] = empty($packages_details['enable_custom_link']) ? '' : $packages_details['custom_link'];
            $packages_details['custom_link_text'] = empty($packages_details['enable_custom_link']) ? '' : $packages_details['custom_link_text'];

            $package = Package::where('id', $id)
                            ->first();
            $package->fill($packages_details);
            $package->save();

            if (! empty($request->input('update_subscriptions'))) {
                $package_details = [
                    'location_count' => $package->location_count,
                    'user_count' => $package->user_count,
                    'product_count' => $package->product_count,
                    'invoice_count' => $package->invoice_count,
                    'name' => $package->name,
                ];
                if (! empty($package->custom_permissions)) {
                    foreach ($package->custom_permissions as $name => $value) {
                        $package_details[$name] = $value;
                    }
                }

                //Update subscription package details
                $subscriptions = Subscription::where('package_id', $package->id)
                                            ->whereDate('end_date', '>=', \Carbon::now())
                                            ->update(['package_details' => json_encode($package_details)]);
            }

            $output = ['success' => 1, 'msg' => __('lang_v1.success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()
            ->action([\Modules\Superadmin\Http\Controllers\PackagesController::class, 'index'])
            ->with('status', $output);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            Package::where('id', $id)
                ->delete();

            $output = ['success' => 1, 'msg' => __('lang_v1.success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()
            ->action([\Modules\Superadmin\Http\Controllers\PackagesController::class, 'index'])
            ->with('status', $output);
    }

    public function expire_send_sms()
    {
        $today = Carbon::today();

        foreach ([3, 'expired'] as $days) {
            //Join only each business's latest approved subscription. Joining all of
            //them matched an old, ended one of a business that had since renewed,
            //so active businesses were told they had expired. A paid renewal that
            //has not started yet is the latest, so renewed businesses get nothing.
            $businesses = Business::leftJoin('subscriptions as s', 's.id', '=', DB::raw(
                "(SELECT s2.id FROM subscriptions s2 WHERE s2.business_id = business.id AND s2.status = 'approved' AND s2.deleted_at IS NULL ORDER BY s2.end_date DESC, s2.id DESC LIMIT 1)"
            ))
                ->leftJoin('business_locations as bl', 'business.id', '=', 'bl.business_id')
                ->where('business.is_active', 1)
                ->select('business.id', 'business.name', 'bl.mobile', 's.end_date', 's.package_id')
                ->groupBy('business.id');

            if ($days === 3) {
                $businesses->whereDate('s.end_date', '=', $today->copy()->addDays(3));
            } else {
                $businesses->where(function ($q) use ($today) {
                    $q->whereDate('s.end_date', '<', $today)
                        ->orWhereNull('s.id');
                });
            }

            $day_exist = $days === 'expired' ? 0 : $days;

            foreach ($businesses->get() as $business) {
                //No subscription at all: no end date, so dedupe per month instead.
                $end_date = $business->end_date ?? date('m-Y');

                //One business failing (bad number, gateway, table) must not stop the rest.
                try {
                    $smsSent = DB::table('expire_send_sms_models')
                        ->where('business_id', $business->id)
                        ->where('end_date', $end_date)
                        ->where('day_exist', $day_exist)
                        ->where('sms_sent_status', 1)
                        ->exists();

                    if ($smsSent || empty($business->mobile)) {
                        continue;
                    }

                    $sms_text = $this->getSmsText($days, $business->name);
                    $response = SMSUtil::maskingSmsSend($sms_text, $business->mobile);

                    if ($days === 3) {
                        $latestSubscription = Subscription::where('business_id', $business->id)->orderBy('id', 'DESC')->first(['id', 'package_id', 'business_id']);

                        if ($latestSubscription && $latestSubscription->package_id != $business->package_id) {
                            DB::table('due_payment_invoices')->insert([
                                'business_id' => $business->id,
                                'package_id' => $latestSubscription->package_id,
                                'month' => date('Y-m'),
                                'is_paid' => 0,
                            ]);
                        }
                    }

                    //Status 0 when the gateway call failed, so dedupe does not count it as sent.
                    DB::table('expire_send_sms_models')->insert([
                        'business_id' => $business->id,
                        'package_id' => $business->package_id,
                        'end_date' => $end_date,
                        'sms_sent_status' => $response === false ? 0 : 1,
                        'day_exist' => $day_exist,
                        'mobile' => $business->mobile,
                        'sms_text' => $sms_text,
                        'sending_date_time' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    \Log::error('expire_send_sms failed for business ' . $business->id . ': ' . $e->getMessage());
                }
            }
        }
    }

    // Function to generate SMS text
    private function getSmsText($days, $businessName)
    {
        if ($days == 'expired') {
            return "Dear $businessName,
Your Glorious POS subscription has expired, Don't worry.
Please make payment to renew your subscription as soon as possible to continue Software service.
Best regards,
Glorious IT
www.gloriousit.com
Hotline: 01724721000";
        } else {
            return "Dear $businessName,

Reminder Alert: Your Glorious POS subscription will expire within 3 days.
Please make the renewal payment to continue enjoying uninterrupted service.

Best regards,
Glorious IT
www.gloriousit.com
Hotline: 01724721000";
        }
    }
}
