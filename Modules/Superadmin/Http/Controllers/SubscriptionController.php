<?php

namespace Modules\Superadmin\Http\Controllers;

use Pesapal;
use App\User;
use Paystack;
use App\System;
use App\Business;
use Notification;
use Carbon\Carbon;
use Stripe\Charge;
use Stripe\Stripe;
use Stripe\Customer;
use Razorpay\Api\Api;
use App\SMSBuyHistory;
use App\Utils\SMSUtil;
use GuzzleHttp\Client;
use App\Utils\ModuleUtil;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\SslCommerzPaymentHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use Modules\Superadmin\Entities\Package;
use Yajra\DataTables\Facades\DataTables;
use Modules\Superadmin\Entities\Subscription;
use Srmklive\PayPal\Services\ExpressCheckout;
use Modules\Superadmin\Notifications\SubscriptionOfflinePaymentActivationConfirmation;

class SubscriptionController extends BaseController
{
    protected $provider;

    public function __construct(ModuleUtil $moduleUtil = null)
    {
        if (!defined('CURL_SSLVERSION_TLSv1_2')) {
            define('CURL_SSLVERSION_TLSv1_2', 6);
        }

        if (!defined('CURLOPT_SSLVERSION')) {
            define('CURLOPT_SSLVERSION', 6);
        }

        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (!auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        //Get active subscription and upcoming subscriptions.
        $active = null;

        $current_package = Subscription::where('business_id', $business_id)
            ->where('subscription_status', 1)
            ->where('is_force_stopped', 0)
            ->whereNull('merged_parent_id')
            ->whereDate('created_at', '<=', Carbon::today()->toDateString()) // Add condition for created_at
            ->whereDate('start_date', '<=', Carbon::today()->toDateString())
            ->whereDate('end_date', '>=', Carbon::today()->toDateString())
            ->orderByDesc('created_at')
            ->approved()
            ->first();

        $nexts = Subscription::upcoming_subscriptions($business_id);
        $waiting = Subscription::waiting_approval($business_id);

        $packages = Package::active()->orderby('sort_order')->get();

        //Get all module permissions and convert them into name => label
        $permissions = $this->moduleUtil->getModuleData('superadmin_package');
        $permission_formatted = [];
        foreach ($permissions as $permission) {
            foreach ($permission as $details) {
                $permission_formatted[$details['name']] = $details['label'];
            }
        }

        $intervals = ['days' => __('lang_v1.days'), 'months' => __('lang_v1.months'), 'years' => __('lang_v1.years')];

        return view('superadmin::subscription.index')
            ->with(compact('packages', 'active', 'current_package', 'nexts', 'waiting', 'permission_formatted', 'intervals'));
    }


    public function pay($package_id, $form_register = null)
    {

        if (!auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::beginTransaction();

            $business_id = request()->session()->get('user.business_id');
            $package = Package::active()->find($package_id);

            $subcriptions_check = Subscription::where('business_id', $business_id)
                ->where('package_id', $package_id)
                ->where('payment_transaction_id', 'FREE')
                ->first();

            if ($subcriptions_check != null) {


                if ($package_id == 1) {

                    $enrolleSubscriber = Subscription::where('business_id', $business_id)
                        ->where('status', 'approved')
                        ->count();

                    if ($enrolleSubscriber) {

                        $output = ['success' => 0, 'msg' => __("You are already our valuable customer. Downgrading your package is not possible. Please contact Glorious POS Administrator for further assistance.")];
                        return redirect()
                            ->back()
                            ->with('status', $output);
                    }
                }

                $current_package = Subscription::where('business_id', $business_id)
                    ->where('subscription_status', 1)
                    ->whereDate('created_at', '<=', date('Y-m-d')) // Add condition for created_at
                    ->orderByDesc('created_at')
                    ->first();


                if ($current_package->package_id > $package_id) {

                    $output = ['success' => 0, 'msg' => __("We're sorry, but you cannot downgrade your package at the moment. Please contact Glorious POS Administrator for further assistance.")];
                    return redirect()
                        ->back()
                        ->with('status', $output);
                }
            }


            $count_subcriptions = Subscription::where('business_id', $business_id)
                ->where('package_id', $package_id)
                ->where('payment_transaction_id', 'FREE')
                ->count();

            if ($count_subcriptions == 1) {

                $subcriptions_info = Subscription::where('business_id', $business_id)
                    ->where('package_id', $package_id)
                    ->where('payment_transaction_id', 'FREE')
                    ->first();

                $current_date = date('Y-m-d');

                if ($current_date < $subcriptions_info->trial_end_date) {
                    $output = ['success' => 0, 'msg' => __('Your Free Trial Period is ending soon - Upgrade now to keep enjoying POS.')];
                    return redirect()
                        ->back()
                        ->with('status', $output);
                }
            }

            if ($count_subcriptions > 0) {

                $output = ['success' => 0, 'msg' => __('Your Free Trial Period Has Ended - Upgrade Now to Enjoy Uninterrupted Access.')];
                return redirect()
                    ->back()
                    ->with('status', $output);
            }


            //Check if superadmin only package
            if ($package->is_private == 1 && !auth()->user()->can('superadmin')) {
                $output = ['success' => 0, 'msg' => __('superadmin::lang.not_allowed_for_package')];
                return redirect()
                    ->back()
                    ->with('status', $output);
            }

            //Check if one time only package
            if (empty($form_register) && $package->is_one_time) {
                $count_subcriptions = Subscription::where('business_id', $business_id)
                    ->where('package_id', $package_id)
                    ->count();

                if ($count_subcriptions > 0) {
                    $output = ['success' => 0, 'msg' => __('superadmin::lang.maximum_subscription_limit_exceed')];
                    return redirect()
                        ->back()
                        ->with('status', $output);
                }
            }

            //Check for free package & subscribe it.
            if ($package->price == 0) {
                $gateway = null;
                $payment_transaction_id = 'FREE';
                $user_id = request()->session()->get('user.id');
                $total_month = 0;
                $total_package_price = 0;

                $this->_add_subscription($business_id, $package, $gateway, $payment_transaction_id, $user_id, $total_month, $total_package_price);

                DB::commit();

                if (empty($form_register)) {
                    $output = ['success' => 1, 'msg' => __('lang_v1.success')];
                    return redirect()
                        ->action('\Modules\Superadmin\Http\Controllers\SubscriptionController@index')
                        ->with('status', $output);
                } else {
                    $output = ['success' => 1, 'msg' => __('superadmin::lang.registered_and_subscribed')];
                    return redirect()
                        ->action('\Modules\Superadmin\Http\Controllers\SubscriptionController@index')
                        ->with('status', $output);
                }
            }

            $gateways = $this->_payment_gateways();

            $system_currency = System::getCurrency();

            DB::commit();

            if (empty($form_register)) {
                $layout = 'layouts.app';
            } else {
                $layout = 'layouts.auth';
            }

            $user = request()->session()->get('user');

            $offline_payment_details = System::getProperty('offline_payment_details');

            return view('superadmin::subscription.pay')
                ->with(compact('package', 'gateways', 'system_currency', 'layout', 'user', 'offline_payment_details'));
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency("File:" . $e->getFile() . "Line:" . $e->getLine() . "Message:" . $e->getMessage());

            $output = ['success' => 0, 'msg' => "File:" . $e->getFile() . "Line:" . $e->getLine() . "Message:" . $e->getMessage()];

            return redirect()
                ->action('\Modules\Superadmin\Http\Controllers\SubscriptionController@index')
                ->with('status', $output);
        }
    }

    public function initiateSSLComPayment($package_id, Request $request)
    {
        $ssl_commerz_url = env('ssl_commerz_url', null);

        if (!$ssl_commerz_url) {
            DB::rollBack();
            Log::error('SSLCOMMERZ URL not set in .env file');
            $output = ['success' => 0, 'msg' => "Some Error Occured. Please Contact with Administrator."];
            return redirect()->back()->with('status', $output);
        }

        try {
            $website_url = URL::to("/");
            $business_id = request()->session()->get('user.business_id');
            $business_name = request()->session()->get('business.name');
            $user_id = request()->session()->get('user.id');
            $package = Package::active()->find($package_id);
            $business = Business::where('id', $business_id)->first();
            $location = $business->locations->first();

            $total_month = $request->ssl_month_count;
            $total_package_price = $request->ssl_total_package_price;
            $txn_code = uniqid('txn_');

            $needed_data = [
                'user_id' => Auth::user()->id,
                'business_id' => $business_id,
                'order_code' => $txn_code,
                'package_id' => $package_id,
                'total_package_price' => $total_package_price,
                'total_month' => $total_month,
                'payment_transaction_information' => json_encode([
                    'amount' => $total_package_price,
                ]),
                'monthley_pay_amount' => $request->input('monthley_pay_amount') ?? 0
            ];

            $payment = SslCommerzPaymentHistory::create([
                'transaction_id' => $txn_code,
                'amount' => $total_package_price,
                'payment_type' => 'subscription', // Modify if needed
                'business_id' => $business_id,
                'status' => 'pending',
                'needed_data' => json_encode($needed_data),
            ]);

            // Log::info('Initiate Request Payload:', $request->all());
            $payload = [
                'tran_id' => $txn_code,
                'return_to' => $website_url . '/sslcommerz-redirect', // or wherever you handle the callback
                'amount' => $total_package_price,
                'currency' => 'BDT',
                'cus_city' => $location->city,
                'cus_country' => $location->country,
                'cus_add1' => $location->landmark,
                'shipping_method' => "NO",
                'product_name' => $package->name ?? 'Subscription Package',
                'product_category' => 'subscription',
                'name' => $business->name ?? 'Glorious IT',
                'email' => $location->email ?? 'info.gloriousit@gmail.com',
                'phone' => $location->mobile ?? '01724721000',
            ];

            $client = new Client();
            $response = $client->post($ssl_commerz_url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $responseBody = json_decode($response->getBody()->getContents(), true);

            if (isset($responseBody['redirect_url'])) {
                $payment->update(['response_data' => json_encode($responseBody)]);
                DB::commit();
                return redirect()->away($responseBody['redirect_url']);
            } else {
                DB::rollBack();
                Log::error('SSLCOMMERZ payment initiation failed. Response: ', $responseBody);
                return redirect()->route('subscription.index')->with('status', [
                    'success' => 0,
                    'msg' => "Error occurred while initiating payment. Please try again."
                ]);
            }

        } catch (\Exception $e) {
            \Log::error('Payment Initiation Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Server Error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show pay form for a new package.
     *
     * @return Response
     */
    public function registerPay($package_id)
    {
        return $this->pay($package_id, 1);
    }

    /**
     * Save the payment details and add subscription details
     *
     * @return Response
     */
    public function confirm($package_id, Request $request)
    {
        if (!auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        try {

            //Disable in demo
            if (config('app.env') == 'demo') {
                $output = [
                    'success' => 0,
                    'msg' => 'Feature disabled in demo!!',
                ];

                return back()->with('status', $output);
            }

            //Confirm for pesapal payment gateway
            if (isset($this->_payment_gateways()['pesapal']) && (strpos($request->merchant_reference, 'PESAPAL') !== false)) {
                return $this->confirm_pesapal($package_id, $request);
            }

            DB::beginTransaction();

            $business_id = request()->session()->get('user.business_id');
            $business_name = request()->session()->get('business.name');
            $user_id = request()->session()->get('user.id');
            $package = Package::active()->find($package_id);

            //Call the payment method
            $pay_function = 'pay_' . request()->gateway;
            $payment_transaction_id = null;
            if (method_exists($this, $pay_function)) {
                $payment_transaction_id = $this->$pay_function($business_id, $business_name, $package, $request);
            }

            //Add subscription details after payment is succesful
            $this->_add_subscription($business_id, $package_id, request()->gateway, $payment_transaction_id, $user_id);
            DB::commit();

            $msg = __('lang_v1.success');
            if (request()->gateway == 'offline') {
                $msg = __('superadmin::lang.notification_sent_for_approval');
            }
            $output = ['success' => 1, 'msg' => $msg];
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            echo 'File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage();
            exit;
            $output = ['success' => 0, 'msg' => $e->getMessage()];
        }

        return redirect()
            ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'index'])
            ->with('status', $output);
    }

    /**
     * Confirm for pesapal gateway
     * when payment gateway is PesaPal payment gateway request package_id
     * is transaction_id & merchant_reference in session contains
     * the package_id.
     *
     * @return Response
     */
    protected function confirm_pesapal($transaction_id, $request)
    {
        $merchant_reference = $request->merchant_reference;
        $pesapal_session = $request->session()->pull('pesapal');

        if ($pesapal_session['ref'] == $merchant_reference) {
            $package_id = $pesapal_session['package_id'];

            $business_id = request()->session()->get('user.business_id');
            $business_name = request()->session()->get('business.name');
            $user_id = request()->session()->get('user.id');
            $package = Package::active()->find($package_id);

            $this->_add_subscription($business_id, $package, 'pesapal', $transaction_id, $user_id);
            $output = ['success' => 1, 'msg' => __('superadmin::lang.waiting_for_confirmation')];

            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'index'])
                ->with('status', $output);
        }
    }

    /**
     * Stripe payment method
     *
     * @return Response
     */
    protected function pay_stripe($business_id, $business_name, $package, $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET_KEY'));

        $metadata = ['business_id' => $business_id, 'business_name' => $business_name, 'stripe_email' => $request->stripeEmail, 'package_name' => $package->name];

        $customer = Customer::create([
            'name' => 'Stripe User',
            'email' => $request->stripeEmail,
            'source' => $request->stripeToken,
            'metadata' => $metadata,
            'description' => 'Stripe payment',
        ]);

        // "address" => ["city" => $city, "country" => $country, "line1" => $address, "line2" => "", "postal_code" => $zipCode, "state" => $state]

        $system_currency = System::getCurrency();

        $charge = Charge::create([
            'amount' => $package->price * 100,
            'currency' => strtolower($system_currency->code),
            //"source" => $request->stripeToken,
            'customer' => $customer,
            'metadata' => $metadata,
        ]);

        return $charge->id;
    }

    /**
     * Offline payment method
     *
     * @return Response
     */
    protected function pay_offline($business_id, $business_name, $package, $request)
    {

        //Disable in demo
        if (config('app.env') == 'demo') {
            $output = [
                'success' => 0,
                'msg' => 'Feature disabled in demo!!',
            ];

            return back()->with('status', $output);
        }

        //Send notification
        $email = System::getProperty('email');
        $business = Business::find($business_id);

        if (!$this->moduleUtil->IsMailConfigured()) {
            return null;
        }
        $system_currency = System::getCurrency();
        $package->price = $system_currency->symbol . number_format($package->price, 2, $system_currency->decimal_separator, $system_currency->thousand_separator);

        Notification::route('mail', $email)
            ->notify(new SubscriptionOfflinePaymentActivationConfirmation($business, $package));

        return null;
    }

    /**
     * Paypal payment method
     *
     * @return Response
     */
    protected function pay_paypal($business_id, $business_name, $package, $request)
    {
        //Set config to use the currency
        $system_currency = System::getCurrency();
        $provider = new ExpressCheckout();
        config(['paypal.currency' => $system_currency->code]);

        $provider = new ExpressCheckout();
        $response = $provider->getExpressCheckoutDetails($request->token);

        $token = $request->get('token');
        $PayerID = $request->get('PayerID');
        $invoice_id = $response['INVNUM'];

        // if response ACK value is not SUCCESS or SUCCESSWITHWARNING we return back with error
        if (!in_array(strtoupper($response['ACK']), ['SUCCESS', 'SUCCESSWITHWARNING'])) {
            return back()
                ->with('status', ['success' => 0, 'msg' => 'Something went wrong with paypal transaction']);
        }

        $data = [];
        $data['items'] = [
            [
                'name' => $package->name,
                'price' => (float) $package->price,
                'qty' => 1,
            ],
        ];
        $data['invoice_id'] = $invoice_id;
        $data['invoice_description'] = "Order #{$data['invoice_id']} Invoice";
        $data['return_url'] = action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'], [$package->id]);
        $data['cancel_url'] = action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay'], [$package->id]);
        $data['total'] = (float) $package->price;

        // if payment is not recurring just perform transaction on PayPal and get the payment status
        $payment_status = $provider->doExpressCheckoutPayment($data, $token, $PayerID);
        $status = isset($payment_status['PAYMENTINFO_0_PAYMENTSTATUS']) ? $payment_status['PAYMENTINFO_0_PAYMENTSTATUS'] : null;

        if (!empty($status) && $status != 'Invalid') {
            return $invoice_id;
        } else {
            $error = 'Something went wrong with paypal transaction';
            throw new \Exception($error);
        }
    }

    /**
     * Paypal payment method - redirect to paypal url for payments
     *
     * @return Response
     */
    public function paypalExpressCheckout(Request $request, $package_id)
    {

        //Disable in demo
        if (config('app.env') == 'demo') {
            $output = [
                'success' => 0,
                'msg' => 'Feature disabled in demo!!',
            ];

            return back()->with('status', $output);
        }

        // Get the cart data or package details.
        $package = Package::active()->find($package_id);

        $data = [];
        $data['items'] = [
            [
                'name' => $package->name,
                'price' => (float) $package->price,
                'qty' => 1,
            ],
        ];
        $data['invoice_id'] = Str::random(5);
        $data['invoice_description'] = "Order #{$data['invoice_id']} Invoice";
        $data['return_url'] = action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'], [$package_id]) . '?gateway=paypal';
        $data['cancel_url'] = action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay'], [$package_id]);
        $data['total'] = (float) $package->price;

        // send a request to paypal
        // paypal should respond with an array of data
        // the array should contain a link to paypal's payment system
        $system_currency = System::getCurrency();
        $provider = new ExpressCheckout();
        $response = $provider->setCurrency(strtoupper($system_currency->code))->setExpressCheckout($data);

        // if there is no link redirect back with error message
        if (!$response['paypal_link']) {
            return back()
                ->with('status', ['success' => 0, 'msg' => 'Something went wrong with paypal transaction']);
            //For the actual error message dump out $response and see what's in there
        }

        // redirect to paypal
        // after payment is done paypal
        // will redirect us back to $this->expressCheckoutSuccess
        return redirect($response['paypal_link']);
    }

    /**
     * Razor pay payment method
     *
     * @return Response
     */
    protected function pay_razorpay($business_id, $business_name, $package, $request)
    {
        $razorpay_payment_id = $request->razorpay_payment_id;
        $razorpay_api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));

        $payment = $razorpay_api->payment->fetch($razorpay_payment_id)->capture(['amount' => $package->price * 100]); // Captures a payment

        if (empty($payment->error_code)) {
            return $payment->id;
        } else {
            $error_description = $payment->error_description;
            throw new \Exception($error_description);
        }
    }

    /**
     * Redirect the User to Paystack Payment Page
     *
     * @return Url
     */
    public function getRedirectToPaystack()
    {
        return Paystack::getAuthorizationUrl()->redirectNow();
    }

    /**
     * Obtain Paystack payment information
     *
     * @return void
     */
    public function postPaymentPaystackCallback()
    {
        $payment = Paystack::getPaymentData();
        $business_id = $payment['data']['metadata']['business_id'];
        $package_id = $payment['data']['metadata']['package_id'];
        $gateway = $payment['data']['metadata']['gateway'];
        $payment_transaction_id = $payment['data']['reference'];
        $user_id = $payment['data']['metadata']['user_id'];

        if ($payment['status']) {
            //Add subscription
            $this->_add_subscription($business_id, $package_id, $gateway, $payment_transaction_id, $user_id);

            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'index'])
                ->with('status', ['success' => 1, 'msg' => __('lang_v1.success')]);
        } else {
            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay'], [$package_id])
                ->with('status', ['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * Obtain Flutterwave payment information
     *
     * @return response
     */
    public function postFlutterwavePaymentCallback(Request $request)
    {
        $url = 'https://api.flutterwave.com/v3/transactions/' . $request->get('transaction_id') . '/verify';
        $header = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . env('FLUTTERWAVE_SECRET_KEY'),
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => $header,
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        $payment = json_decode($response, true);

        if ($payment['status'] == 'success') {
            //Add subscription
            $business_id = $payment['data']['meta']['business_id'];
            $package_id = $payment['data']['meta']['package_id'];
            $gateway = $payment['data']['meta']['gateway'];
            $payment_transaction_id = $payment['data']['tx_ref'];
            $user_id = $payment['data']['meta']['user_id'];

            $this->_add_subscription($business_id, $package_id, $gateway, $payment_transaction_id, $user_id);

            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'index'])
                ->with('status', ['success' => 1, 'msg' => __('lang_v1.success')]);
        } else {
            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay'], [$package_id])
                ->with('status', ['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    public function sslcommerz_redirect(Request $request)
    {
        $paidStatus = 1;
        $order_id = 'OFFLINE';
        $status = request('status', null);
        $tran_id = request('tran_id', null);

        $sslCommerzPayPaymentHistory = SslCommerzPaymentHistory::where('transaction_id', $tran_id)->first();
        $paymentBy = 'sslcommerz';
        $paymentType = $sslCommerzPayPaymentHistory->payment_type;
        $all_needed_data = $sslCommerzPayPaymentHistory->needed_data;

        if ($status && $status != 'success') {
            $paidStatus = 0;
        }

        $value1_decode = json_decode($all_needed_data);
        $paymentData = $value1_decode;
        $code = $paymentData->order_code;
        $business_id = $value1_decode->business_id;
        $user_id = $value1_decode->user_id;
        $today = date("Y-m-d");

        $business = Business::where('id', $business_id)->first();
        $location = $business->locations->first();

        if ($paymentType == 'purchase_sms') {

            if ($paidStatus == 0) {
                $sslCommerzPayPaymentHistory->update(['status' => $status]);
                $output = [
                    'success' => false,
                    'msg' => 'Payment is Failed to Process! Please try again.',
                ];

                return Redirect()->route('message.buySms')->with('status', $output);
            }

            $smsBuyHistory = SMSBuyHistory::where('rand_number', $code)->first();
            $smsBuyHistory->status = 1;
            // $smsBuyHistory->paid_by = $paymentBy;
            $smsBuyHistory->update();

            $sslCommerzPayPaymentHistory->update(['status' => $status]);

            $smsAmount = $business->sms_amount;

            $availableSMS = $smsAmount + $value1_decode->sms_count;

            $final = $business->update([
                'sms_amount' => $availableSMS,
            ]);

            $smsUtility = new SMSUtil();

            $message = "Dear, $business->name, Your SMS purchase payment is successful. Thank you for your payment.";
            if ($location->mobile) {
                $smsUtility->maskingSmsSend($message, $location->mobile);
            }


            $output = [
                'success' => true,
                'msg' => 'SMS Payment received successfully.',
            ];

            return Redirect()->route('message.buySms')->with('status', $output);
        } else {

            if ($paidStatus == 0) {
                $sslCommerzPayPaymentHistory->update(['status' => $status]);
                return Redirect()->route('subscription.index')->with('error', 'Payment is Failed to Process! Please try again.');
            }


            // $sslCommerzPayPaymentHistory->update(['status' => $status]);
            $package = Package::active()->find($value1_decode->package_id);
            if (!empty($package)) {
                $business_id = User::where('id', $user_id)->first()->business_id;
                $payment_transaction_id = $request->transaction_id;
                $subscription = $this->_add_subscription($business_id, $value1_decode->package_id, $paymentBy, $tran_id, $user_id, $value1_decode->total_month, $value1_decode->total_package_price);
                $user = User::where('id', $user_id)->first();
                $user->sub_status = 1;
                $user->save();
            }

            $smsUtility = new SMSUtil();

            $message = "Dear $business->name, 
Your Glorious POS $value1_decode->total_month month(s) subscription payment is successful.
Exp Date : {$subscription->end_date->format('d-M-Y')}
Thank You
Glorious IT
www.gloriousit.com
Hotline: : 01724721000";
            if ($location->mobile) {
                $smsUtility->maskingSmsSend($message, $location->mobile);
            }

            $output = ['success' => 1, 'msg' => "Payment received successfully."];
            return redirect()->route('subscription.index')->with('status', $output);
        }
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($id)
    {
        if (!auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $subscription = Subscription::where('business_id', $business_id)
            ->with(['package', 'created_user', 'business'])
            ->find($id);

        $system_settings = System::getProperties([
            'invoice_business_name',
            'email',
            'invoice_business_landmark',
            'invoice_business_city',
            'invoice_business_zip',
            'invoice_business_state',
            'invoice_business_country',
        ]);
        $system = [];
        foreach ($system_settings as $setting) {
            $system[$setting['key']] = $setting['value'];
        }

        return view('superadmin::subscription.show_subscription_modal')
            ->with(compact('subscription', 'system'));
    }

    /**
     * Retrieves list of all subscriptions for the current business
     *
     * @return \Illuminate\Http\Response
     */
    public function allSubscriptions()
    {
        if (!auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $subscriptions = Subscription::where('subscriptions.business_id', $business_id)
            ->leftjoin(
                'packages as P',
                'subscriptions.package_id',
                '=',
                'P.id'
            )
            ->leftjoin(
                'users as U',
                'subscriptions.created_id',
                '=',
                'U.id'
            )
            ->addSelect(
                'P.name as package_name',
                'P.interval as interval',
                'P.interval_count as interval_count',
                DB::raw("CONCAT(COALESCE(U.surname, ''), ' ', COALESCE(U.first_name, ''), ' ', COALESCE(U.last_name, '')) as created_by"),
                'subscriptions.*'
            );
        return Datatables::of($subscriptions)
            ->editColumn('package_name', function ($row) {
                $badges = [];

                if ($row->is_force_stopped == 1) {
                    $badges[] = '<span class="badge bg-red">Migration</span>';
                }

                if (
                    Carbon::today()->between($row->start_date, $row->end_date) && $row->merged_parent_id == null &&
                    $row->subscription_status == 1 && $row->status == 'approved' && $row->is_force_stopped == 0
                ) {
                    $badges[] = '<span class="badge bg-green">Continued</span>';
                }

                return $row->package_name . (!empty($badges) ? '<br>' . implode('<br>', $badges) : '');
            })
            ->editColumn(
                'start_date',
                '@if(!empty($start_date)){{@format_date($start_date)}}@endif'
            )
            ->editColumn(
                'end_date',
                '@if(!empty($end_date)){{@format_date($end_date)}}@endif'
            )
            ->editColumn(
                'trial_end_date',
                '@if(!empty($trial_end_date)){{@format_date($trial_end_date)}}@endif'
            )
            ->editColumn(
                'package_price',
                '<span class="display_currency" data-currency_symbol="true">{{$total_package_price ?? $package_price }}</span>'
            )
            ->editColumn(
                'created_at',
                '@if(!empty($created_at)){{@format_date($created_at)}}@endif'
            )
            ->filterColumn('created_by', function ($query, $keyword) {
                $query->whereRaw("CONCAT(COALESCE(U.surname, ''), ' ', COALESCE(U.first_name, ''), ' ', COALESCE(U.last_name, '')) like ?", ["%{$keyword}%"]);
            })
            ->addColumn('action', function ($row) {
                return '<a class="btn btn-primary btn-xs " href="' . action("\Modules\Superadmin\Http\Controllers\SubscriptionController@show_invoice", $row->id) . '" >View Invoice</a>';
            })
            ->addColumn('payment_status', function ($row) {
                return $row->payment_transaction_id ? '<span class="text-success">Paid</span>' : '<span class="text-danger">Unpaid</span>';
            })->addColumn('duration', function ($row) {
                return $row->total_month ? $row->total_month . ' months' : $row->interval_count . ' ' . $row->interval;
            })
            ->rawColumns(['package_price', 'package_name', 'duration', 'action', 'payment_status'])
            ->make(true);
    }

    public function getSubscribeLog()
    {
        $subscribedata = Subscription::get();
        return [
            "status" => 1,
            "data" => $subscribedata
        ];
    }

    public function getClientSubscribeLog(Request $request)
    {
        $Id = $request->business_id;

        $subscribedata = DB::table('subscriptions')
            ->join('users', 'users.business_id', '=', 'subscriptions.business_id')
            ->select('subscriptions.*', 'users.first_name', 'users.last_name', 'users.nid', 'users.contact_number', 'users.email')
            ->where('subscriptions.business_id', $Id)
            ->get();

        if ($subscribedata->isEmpty()) {
            return "Collection is Empty";
        } else {
            return [
                "status" => 1,
                "data" => $subscribedata
            ];
        }
    }


    public function subscriptionCreate(Request $request)
    {
        $user_id = $request->user_id;
        $package_id = $request->package_id;
        $package = Package::find($request->package_id);
        $paid_via = 'bkash';
        $user = User::where('id', $user_id)->first();

        if (!empty($package)) {
            $business_id = User::where('id', $user_id)->first()->business_id;
            $payment_transaction_id = $request->transaction_id;
            $total_month = $request->month_number;
            $total_package_price = $request->final_amount;
            $business = Business::where('id', $business_id)->first();
            $location = $business->locations->first();
            $subscription = $this->_add_subscription($business_id, $package_id, $paid_via, $payment_transaction_id, $user_id, $total_month, $total_package_price);
            $user->sub_status = 1;
            $user->save();

            $smsUtility = new SMSUtil();

            $message = "Dear $business->name, 
Your Glorious POS $total_month month(s) subscription payment is successful.
Exp Date : {$subscription->end_date->format('d-M-Y')}
Thank You
Glorious IT
www.gloriousit.com
Hotline: : 01724721000";
            if ($location->mobile) {
                $smsUtility->maskingSmsSend($message, $location->mobile);
            }



            return response()->json([
                'status' => 'success',
                'message' => 'Success!',
                'business_name' => $business->name,
                'start_date' => optional($subscription->start_date)->format('Y-m-d'),
                'end_date' => optional($subscription->end_date)->format('Y-m-d'),
            ]);
        } else {
            return 'Invalid Package Id';
        }
    }


    public function clientPackageApproval(Request $request)
    {

        $bId = $request->business_id;
        $uId = $request->user_id;
        $pId = $request->package_id;
        $sId = $request->status;

        $updatedata = DB::table('subscriptions')
            ->where('business_id', '=', $bId)
            ->where('created_id', '=', $uId)
            ->where('package_id', '=', $pId)
            ->update(['status' => $sId]);


        if ($updatedata > 0) {

            DB::table('users')
                ->where('id', '=', $uId)
                ->update(['sub_status' => 1]);

            return [
                "status" => 1,
                "data" => 'Success'
            ];
        } else {
            return [
                "status" => 1,
                "data" => 'Success'
            ];
        }
    }

    public function paybkashpayment(Request $request)
    {
        // Retrieve form data
        $packageId = $request->input('packageId');
        $packageName = $request->input('packageName');
        $price = $request->input('price');
        $userName = $request->input('userName');
        $id = $request->input('id');

        $website_url = URL::to("/");
        // Redirect the user to the external URL
        $url = 'https://bkash.sumondutta.com/bkash/payment' .
            '?packageId=' . urlencode($packageId) .
            '&packageName=' . urlencode($packageName) .
            '&price=' . urlencode($price) .
            '&userName=' . urlencode($userName) .
            '&id=' . urlencode($id) .
            '&from=pos' .
            '&businessName=' . urlencode((string) session('business.name')) .
            '&return_to=' . urlencode($website_url . '/api/subscribe/subscribecreate');

        // return Response::redirectTo($url);

        return Redirect::away($url);
    }

    public function forceActive($id)
    {

        $current_date = Carbon::today();

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            try {
                $now_time = date('d-m-Y h:i:s A');
                $subscription = Subscription::find($id);
                $subscription_payment_month = $subscription->total_month ?? 1;
                $package = Package::find($subscription->package_id);
                //Get active subscription
                $active = Subscription::active_subscription($business_id);

                if ($active) {

                    if ($active->package_id == $subscription->package_id) {

                        $old_child_ids = $active->merged_child_id;
                        $old_merged_note = $active->merged_note;
                        $end_date = $this->calculate_end_date_with_start_date($package, $active->end_date, $subscription_payment_month);
                        $active->end_date = $end_date;
                        $active->is_merged_with_another = 1;
                        $active->merged_child_id = $old_child_ids == '' ? $subscription->id : "$old_child_ids,$subscription->id";
                        $active->merged_note = "$old_merged_note $now_time Merged with $subscription->code <br>";
                        $active->update();

                        $subscription->is_merged_with_another = 1;
                        $subscription->merged_parent_id = $active->id;
                        $subscription->merged_note = "$now_time This subscription has been merged with another subscription";
                        // $subscription->start_date = null;
                        // $subscription->end_date = null;
                        $subscription->update();

                    } else {

                        $active->end_date = $current_date->subDays(1)->toDateString();
                        $active->is_force_stopped = 1;
                        $active->update();

                        //here Update subscription info

                        $end_date = $this->calculate_end_date($package, $subscription_payment_month);

                        $current_date = Carbon::today();
                        $subscription->start_date = $current_date->toDateString();
                        $subscription->end_date = $end_date;
                        $subscription->is_force_activated = 1;
                        $subscription->update();
                    }
                } else {
                    $package = Package::find($subscription->package_id);
                    $end_date = $this->calculate_end_date($package, $subscription_payment_month);

                    $current_date = Carbon::today();
                    $subscription->start_date = $current_date->toDateString();
                    $subscription->end_date = $end_date;
                    $subscription->is_force_activated = 1;
                    $subscription->update();
                }

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];

            } catch (\Exception $e) {
                DB::rollBack();
                \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => $e->getMessage(),
                ];
            }

            return $output;
        }
    }

    public function calculate_end_date_with_start_date($package, $start_date, $subscription_payment_month)
    {
        if ($package->interval == 'days') {
            $end_date = $start_date->addDays($subscription_payment_month)->toDateString();
        } elseif ($package->interval == 'months') {
            $end_date = $start_date->addMonths($subscription_payment_month)->toDateString();
        } elseif ($package->interval == 'years') {
            $end_date = $start_date->addYears($subscription_payment_month)->toDateString();
        }

        return $end_date;

    }

    public function calculate_end_date($package, $subscription_payment_month)
    {

        $start_date = Carbon::today();
        if ($package->interval == 'days') {
            $end_date = $start_date->addDays($subscription_payment_month)->toDateString();
        } elseif ($package->interval == 'months') {
            $end_date = $start_date->addMonths($subscription_payment_month)->toDateString();
        } elseif ($package->interval == 'years') {
            $end_date = $start_date->addYears($subscription_payment_month)->toDateString();
        }

        return $end_date;
    }

    public function show_invoice($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $subscription = Subscription::where('subscriptions.business_id', $business_id)
            ->where('subscriptions.id', $id)
            ->leftjoin(
                'packages as P',
                'subscriptions.package_id',
                '=',
                'P.id'
            )
            ->leftjoin(
                'business_locations as B',
                'subscriptions.business_id',
                '=',
                'B.business_id'
            )
            ->leftjoin(
                'users as U',
                'subscriptions.created_id',
                '=',
                'U.id'
            )
            ->addSelect(
                'P.name as package_name',
                'P.interval as interval',
                'P.interval_count as interval_count',
                DB::raw("CONCAT(COALESCE(U.surname, ''), ' ', COALESCE(U.first_name, ''), ' ', COALESCE(U.last_name, '')) as created_by"),
                'subscriptions.*',
                'B.name as business_name',
                'B.landmark as business_address'
            )->first();

        // dd($subscription);
        return view('superadmin::subscription.show_invoice', compact('subscription'));
    }

}
