<?php

namespace Modules\Superadmin\Http\Controllers;

use App\System;
use Notification;
use Carbon\Carbon;
use Illuminate\Routing\Controller;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Notifications\NewSubscriptionNotification;

class BaseController extends Controller
{
    /**
     * Returns the list of all configured payment gateway
     *
     * @return Response
     */
    public function _payment_gateways()
    {
        $gateways = [];

        //Check if stripe is configured or not
        if (env('STRIPE_PUB_KEY') && env('STRIPE_SECRET_KEY')) {
            $gateways['stripe'] = 'Stripe';
        }

        //Check if paypal is configured or not
        if ((env('PAYPAL_SANDBOX_API_USERNAME') && env('PAYPAL_SANDBOX_API_PASSWORD') && env('PAYPAL_SANDBOX_API_SECRET')) || (env('PAYPAL_LIVE_API_USERNAME') && env('PAYPAL_LIVE_API_PASSWORD') && env('PAYPAL_LIVE_API_SECRET'))) {
            $gateways['paypal'] = 'PayPal';
        }

        //Check if Razorpay is configured or not
        if ((env('RAZORPAY_KEY_ID') && env('RAZORPAY_KEY_SECRET'))) {
            $gateways['razorpay'] = 'Razor Pay';
        }

        //Check if Pesapal is configured or not
        if ((config('pesapal.consumer_key') && config('pesapal.consumer_secret'))) {
            $gateways['pesapal'] = 'PesaPal';
        }

        //check if Paystack is configured or not
        $system = System::getCurrency();
        if (in_array($system->country, ['Nigeria', 'Ghana']) && (config('paystack.publicKey') && config('paystack.secretKey'))) {
            $gateways['paystack'] = 'Paystack';
        }

        //check if Flutterwave is configured or not
        if (env('FLUTTERWAVE_PUBLIC_KEY') && env('FLUTTERWAVE_SECRET_KEY') && env('FLUTTERWAVE_ENCRYPTION_KEY')) {
            $gateways['flutterwave'] = 'Flutterwave';
        }

        if (env('BKASH_PAYMET_ENABLED')) {
            $gateways['bkash'] = 'Bkash';
        }

        if (env('SSL_COMMERZE_PAYMET_ENABLED')) {
            $gateways['sslcom'] = 'SSL Commerz';
        }

        // check if offline payment is enabled or not
        $is_offline_payment_enabled = System::getProperty('enable_offline_payment');

        if ($is_offline_payment_enabled) {
            $gateways['offline'] = 'Offline';
        }

        return $gateways;
    }

    /**
     * Enter details for subscriptions
     *
     * @return object
     */

    public function _add_subscription($business_id, $package, $gateway, $payment_transaction_id, $user_id, $total_month = null, $total_package_price = null, $is_superadmin = false)
    {
        if (!is_object($package)) {
            $package = Package::active()->find($package);
        }

        $current_package = Subscription::active_subscription($business_id);

        if ($current_package && $current_package->payment_transaction_id == 'FREE') {

            $start = $current_package->start_date;
            $end = $current_package->end_date;

            $startDate = Carbon::parse($start);
            $endDate = Carbon::parse($end);

            $trailDayCount = Carbon::today()->diffInDays($endDate);
            $total_months = $total_month;
            $currentDate = Carbon::now();
            $futureDate = $currentDate->copy()->addMonths($total_months);
            $dayCount = $currentDate->diffInDays($futureDate);
            $remainingDays = $trailDayCount + $dayCount;

            $subscription = [
                'business_id' => $business_id,
                'package_id' => $package->id,
                'paid_via' => $gateway,
                'payment_transaction_id' => $payment_transaction_id
            ];

            if ($package->price != 0 && (in_array($gateway, ['offline', 'pesapal']) && !$is_superadmin)) {
                //If offline then dates will be decided when approved by superadmin
                $subscription['start_date'] = null;
                $subscription['end_date'] = null;
                $subscription['trial_end_date'] = null;
                $subscription['total_month'] = $total_month;
                $subscription['total_package_price'] = $total_package_price;
                $subscription['status'] = 'waiting';
            } else {

                $dates = $this->_get_new_package_dates($business_id, $package, $remainingDays);

                $subscription['start_date'] = $dates['start'];
                $subscription['end_date'] = $dates['end'];
                $subscription['trial_end_date'] = $dates['trial'];
                $subscription['total_month'] = $total_month;
                $subscription['total_package_price'] = $total_package_price;
                $subscription['subscription_status'] = 1;
                $subscription['status'] = 'approved';
            }


            if ($package->id == 1) {
                $dates = $this->_get_package_dates($business_id, $package);
            } else {

                $start = $current_package->start_date;
                $end = $current_package->end_date;

                $startDate = Carbon::parse($start);
                $endDate = Carbon::parse($end);

                $trailDayCount = Carbon::today()->diffInDays($endDate);
                $total_months = $total_month;
                $currentDate = Carbon::now();
                $futureDate = $currentDate->copy()->addMonths($total_months);
                $dayCount = $currentDate->diffInDays($futureDate);
                $remainingDays = $trailDayCount + $dayCount;

                $subscription['start_date'] = $dates['start'];
                $subscription['end_date'] = $dates['end'];
                $subscription['trial_end_date'] = $dates['trial'];
                $subscription['total_month'] = $total_month;
                $subscription['total_package_price'] = $total_package_price;
                $subscription['subscription_status'] = 1;
                $subscription['payment_transaction_id'] = $gateway == 'offline' ? 'GHX58F' : $payment_transaction_id;
                $subscription['status'] = 'approved';

                $freeTrailInfo = Subscription::where('payment_transaction_id', 'FREE')
                    ->where('business_id', $business_id)
                    ->first();

                if ($freeTrailInfo) {
                    $freeTrailInfo->start_date = null;
                    $freeTrailInfo->end_date = null;
                    $freeTrailInfo->trial_end_date = null;
                    $freeTrailInfo->save();
                }

            }

            $subscription['package_price'] = $package->price;
            $subscription['package_details'] = [
                'location_count' => $package->location_count,
                'user_count' => $package->user_count,
                'product_count' => $package->product_count,
                'invoice_count' => $package->invoice_count,
                'name' => $package->name
            ];
            //Custom permissions.
            if (!empty($package->custom_permissions)) {
                foreach ($package->custom_permissions as $name => $value) {
                    $subscription['package_details'][$name] = $value;
                }
            }

            $subscription['created_id'] = $user_id;
            $subscription = Subscription::create($subscription);

            if (!$is_superadmin) {
                $email = System::getProperty('email');
                $is_notif_enabled = System::getProperty('enable_new_subscription_notification');

                if (!empty($email) && $is_notif_enabled == 1) {
                    Notification::route('mail', $email)
                        ->notify(new NewSubscriptionNotification($subscription));
                }
            }
        } else {

            $dates = $this->_get_package_dates($business_id, $package, $total_month);
            $subscription = [
                'business_id' => $business_id,
                'package_id' => $package->id,
                'paid_via' => $gateway,
                'payment_transaction_id' => $payment_transaction_id
            ];

            if ($package->price != 0 && (in_array($gateway, ['offline', 'pesapal']) && !$is_superadmin)) {
                //If offline then dates will be decided when approved by superadmin
                $subscription['start_date'] = null;
                $subscription['end_date'] = null;
                $subscription['trial_end_date'] = null;
                $subscription['total_month'] = $total_month;
                $subscription['total_package_price'] = $total_package_price;
                $subscription['status'] = 'waiting';
            } else {
                $subscription['start_date'] = $dates['start'];
                $subscription['end_date'] = $dates['end'];
                $subscription['trial_end_date'] = $dates['trial'];
                $subscription['status'] = 'approved';
            }


            $start = Carbon::now();
            $end = $start->copy()->addMonths($total_month);

            $startDate = Carbon::parse($start);
            $endDate = Carbon::parse($end);

            $trailDayCount = Carbon::today()->diffInDays($endDate);
            $total_months = $total_month;
            $currentDate = Carbon::now();
            $futureDate = $currentDate->copy()->addMonths($total_months);
            $dayCount = $currentDate->diffInDays($futureDate);
            $remainingDays = $trailDayCount + $dayCount;

            $subscription['start_date'] = $dates['start'];
            $subscription['end_date'] = $dates['end'];
            $subscription['trial_end_date'] = $dates['trial'];
            $subscription['total_month'] = $total_month;
            $subscription['total_package_price'] = $total_package_price;
            $subscription['subscription_status'] = 1;
            $subscription['payment_transaction_id'] = $gateway == 'offline' ? 'GHX58F' : $payment_transaction_id;
            $subscription['status'] = 'approved';

            $freeTrailInfo = Subscription::where('payment_transaction_id', 'FREE')
                ->where('business_id', $business_id)
                ->first();

            if ($freeTrailInfo) {
                $freeTrailInfo->start_date = null;
                $freeTrailInfo->end_date = null;
                $freeTrailInfo->trial_end_date = null;
                $freeTrailInfo->save();
            }


            $subscription['package_price'] = $package->price;
            $subscription['package_details'] = [
                'location_count' => $package->location_count,
                'user_count' => $package->user_count,
                'product_count' => $package->product_count,
                'invoice_count' => $package->invoice_count,
                'name' => $package->name
            ];
            //Custom permissions.
            if (!empty($package->custom_permissions)) {
                foreach ($package->custom_permissions as $name => $value) {
                    $subscription['package_details'][$name] = $value;
                }
            }

            $subscription['created_id'] = $user_id;
            $subscription = Subscription::create($subscription);

            if (!$is_superadmin) {
                $email = System::getProperty('email');
                $is_notif_enabled = System::getProperty('enable_new_subscription_notification');

                if (!empty($email) && $is_notif_enabled == 1) {
                    Notification::route('mail', $email)
                        ->notify(new NewSubscriptionNotification($subscription));
                }
            }
        }

        if ($current_package && $subscription->package_id == $current_package->package_id) {
            $now_time = date('d-m-Y h:i:s A');
            $subscription_payment_month = $subscription->total_month ?? 1;
            $old_child_ids = $current_package->merged_child_id;
            $old_merged_note = $current_package->merged_note;
            $end_date = $subscription->end_date;
            $current_package->end_date = $end_date;
            $current_package->is_merged_with_another = 1;
            $current_package->merged_child_id = $old_child_ids == '' ? $subscription->id : "$old_child_ids,$subscription->id";
            $current_package->merged_note = "$old_merged_note $now_time Merged with $subscription->code <br>";
            $current_package->update();

            $subscription->is_merged_with_another = 1;
            $subscription->merged_parent_id = $current_package->id;
            $subscription->merged_note = "$now_time This subscription has been merged with another subscription";
            // $subscription->start_date = null;
            // $subscription->end_date = null;
            $subscription->update();

        }

        return $subscription;
    }

    /**
     * The function returns the start/end/trial end date for a package.
     *
     * @param  int  $business_id
     * @param  object  $package
     * @return array
     */
    protected function _get_package_dates($business_id, $package, $month_count = null)
    {
        $output = ['start' => '', 'end' => '', 'trial' => ''];

        //calculate start date
        $start_date = Subscription::end_date($business_id);
        $output['start'] = $start_date->toDateString();
        if ($month_count) {
            $output['end'] = $start_date->addMonths($month_count)->toDateString();
        } else {
            //Calculate end date
            if ($package->interval == 'days') {
                $output['end'] = $start_date->addDays($package->interval_count)->toDateString();
            } elseif ($package->interval == 'months') {
                $output['end'] = $start_date->addMonths($package->interval_count)->toDateString();
            } elseif ($package->interval == 'years') {
                $output['end'] = $start_date->addYears($package->interval_count)->toDateString();
            }
        }

        $output['trial'] = $start_date->addDays($package->trial_days);

        return $output;
    }
}
