<?php

namespace App\Http\Controllers;

use App\User;
use App\Group;
use App\Contact;
use App\Business;
use App\Template;
use App\Transaction;
use App\GroupContact;
use App\SMSBuyHistory;
use App\Utils\SMSUtil;
use GuzzleHttp\Client;
use App\MessageHistory;
use App\MessageSetting;
use App\NotificationSms;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\SslCommerzPaymentHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class MessageController extends ContactController
{
    public function index()
    {

        $businessId = request()->user()->business_id;

        $sumSmsCount = SMSBuyHistory::where('status', 1)
            ->where('business_id', $businessId)
            ->sum('sms_count');

        $settings = MessageSetting::where('business_id', auth()->user()->business_id)->first();
        $business = Business::where('id', $businessId)->first();

        return view('message.index', compact('settings', 'sumSmsCount', 'business'));
    }

    public function sendSms()
    {
        $draftMessages = NotificationSms::all();

        $business_id = request()->user()->business_id;

        $template = Template::where('business_id', $business_id)->get();

        $contacts = Contact::where('business_id', $business_id)
            ->whereNotNull('mobile') // Ensure mobile is not null
            ->whereNotIn('mobile', ["", 0]) // Ensure mobile is not empty or 0
            ->distinct() // Get distinct mobile numbers
            ->orderBy('type', 'asc') // Order by type (customers first)
            ->orderBy('name', 'asc') // Then order by name alphabetically
            ->get(['mobile', 'name', 'type']); // Retrieve mobile, name, and type fields

        $sms_amount = Business::where('id', $business_id)->first()->sms_amount;
        $groups = Group::where('business_id', $business_id)->get();

        return view('message.sendSms', compact('draftMessages', 'template', 'contacts', 'groups', 'sms_amount'));
    }

    public function messageHistory()
    {
        $business_id = request()->user()->business_id;
        $smsHistoryList = MessageHistory::where('business_id', $business_id)->latest('created_at')->get();

        $sumSmsCount = SMSBuyHistory::where('status', 1)
            ->where('business_id', $business_id)
            ->sum('sms_count');
        $business = Business::where('id', $business_id)->first();

        return view('message.messageHistory', compact('smsHistoryList', 'sumSmsCount', 'business'));
    }

    public function smsHistory()
    {
        $business_id = request()->user()->business_id;
        $smsHistoryList = MessageHistory::where('business_id', $business_id)->get();

        $sumSmsCount = SMSBuyHistory::where('status', 1)
            ->where('business_id', $business_id)
            ->sum('sms_count');
        $business = Business::where('id', $business_id)->first();

        return view('message.messageHistory', compact('smsHistoryList', 'sumSmsCount', 'business'));
    }

    public function smsTemplate()
    {

        $business_id = request()->user()->business_id;
        $templateListings = Template::where('business_id', $business_id)->paginate(10);

        return view('message.smsTemplate', compact('templateListings'));
    }

    public function groupSms()
    {
        $business_id = request()->user()->business_id;
        $groupListings = Group::where('business_id', $business_id)->get();
        return view('message.groupSms', compact('groupListings'));
    }

    public function buySms()
    {

        $business_id = request()->user()->business_id;
        $buySMSListings = SMSBuyHistory::where('business_id', $business_id)
            ->where('status', 1)
            ->get();

        return view('message.buySms', compact('buySMSListings'));
    }

    public function pay(Request $request)
    {

        $quantity = $request->input('quantity');
        $amount = $request->input('amount');
        $payment_method = $request->input('payment_method');
        $business_id = request()->session()->get('user.business_id');
        $user_id = request()->session()->get('user.id');
        $user = User::where('id', $user_id)->first();
        $business = Business::where('id', $business_id)->first();
        $location = $business->locations->first();
        // Retrieve form data
        $packageId = 10;
        $packageName = 'SMS Pack';

        $userName = $user->first_name;
        $id = $user_id;

        $randomNumber = rand(100, 999);

        $template = SMSBuyHistory::create([
            'business_id' => $business_id,
            'mobile_number' => '',
            'sms_count' => $quantity,
            'rand_number' => $randomNumber,
            'purches__date' => date('Y-m-d H:i:s'),
            'amount' => $amount,
            'status' => 0,
        ]);


        $needed_data = [
            'user_id' => Auth::user()->id,
            'business_id' => $business_id,
            'order_code' => $randomNumber,
            'sms_count' => $quantity,
            'purches__date' => now(),
            'paid_by' => $payment_method,
            'amount' => $amount,
        ];

        session()->put('all_needed_data', json_encode($needed_data, true));
        session()->put('paymentBy', $payment_method);
        session()->put('paymentType', 'purchase_sms');
        $website_url = URL::to("/");
        // return redirect()->route('message.buySms')->with('success', 'Template Purcshes successfully');
        if ($payment_method == 'bkash') {
            $url = 'https://bkash.sumondutta.com/bkash/payment' .
                '?packageId=' . urlencode($packageId) .
                '&packageName=' . urlencode($packageName) .
                '&price=' . urlencode($request->amount) .
                '&userName=' . urlencode($userName) .
                '&rand_number=' . urlencode($randomNumber) .
                '&sms_count=' . urlencode($quantity) .
                '&id=' . urlencode($id) .
                '&from=pharmacy-sms' .
                '&businessName=' . urlencode($business->name) .
                '&return_to=' . urlencode($website_url . '/api/message/subscribeactive');
            return Redirect::away($url);
        } elseif ($payment_method == 'sslcommerz') {
            $ssl_commerz_url = env('ssl_commerz_url', null);

            if (!$ssl_commerz_url) {
                DB::rollBack();
                Log::error('SSLCOMMERZ URL not set in .env file');
                $output = ['success' => 0, 'msg' => "Some Error Occured. Please Contact with Administrator."];
                return redirect()->route('subscription.index')->with('status', $output);
            }
            try {

                $payment = SslCommerzPaymentHistory::create([
                    'transaction_id' => $randomNumber,
                    'amount' => $amount,
                    'payment_type' => 'purchase_sms', // Modify if needed
                    'business_id' => $business_id,
                    'status' => 'pending',
                    'needed_data' => json_encode($needed_data),
                ]);

                // Log::info('Initiate Request Payload:', $request->all());
                $payload = [
                    'tran_id' => $randomNumber,
                    'return_to' => $website_url . '/sslcommerz-redirect', // or wherever you handle the callback
                    'amount' => $amount,
                    'currency' => 'BDT',
                    'cus_city' => $location->city,
                    'cus_country' => $location->country,
                    'cus_add1' => $location->landmark,
                    'shipping_method' => "NO",
                    'product_name' => 'SMS Package Subscription',
                    'product_category' => 'purchase_sms',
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
                    return redirect()->route('message.message.buySms')->with('status', [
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
        } else {
            return redirect()->route('message.buySms')->with('fail', 'Please select a valid payment method');

        }
    }

    // Template Create
    public function templateListing()
    {
        return view('message.templateCreate');
    }

    public function templateCreate(Request $request)
    {
        $title_template = $request->input('title_template');
        $template_message = $request->input('template_message');

        $business_id = request()->session()->get('user.business_id');

        $template = Template::create([
            'title_template' => $title_template,
            'template_message' => $template_message,
            'business_id' => $business_id,
        ]);
        return redirect()->route('message.smsTemplate')->with('success', 'Template Created successfully');
    }

    public function templateEdit($id)
    {
        $template = Template::findOrFail($id);
        return view('message.templateEdit', compact('template'));
    }

    public function templateUpdate(Request $request, $id)
    {
        $template = Template::findOrFail($id);
        $template->title_template = $request->input('title_template');
        $template->template_message = $request->input('template_message');
        $template->save();
        return redirect()->route('message.smsTemplate')->with('success', 'Template updated successfully');
    }

    public function templateDestroy($id)
    {
        $template = Template::findOrFail($id);
        $template->delete();
        return redirect()->route('message.smsTemplate')->with('success', 'Template deleted successfully');
    }

    // Group Create
    public function groupListing()
    {
        $contacts = Contact::where('business_id', request()->session()->get('user.business_id'))
            ->whereNotNull('mobile') // Ensure mobile is not null
            ->whereNotIn('mobile', ["", 0]) // Ensure mobile is not empty or 0
            ->distinct() // Get distinct mobile numbers
            ->orderBy('type', 'asc') // Order by type (customers first)
            ->orderBy('name', 'asc') // Then order by name alphabetically
            ->get(['mobile', 'name', 'type']); // Retrieve mobile, name, and type fields

        return view('message.groupCreate', compact('contacts'));
    }

    public function groupCreate(Request $request)
    {
        $group_name = $request->input('group_name');
        $group_contacts = $request->input('group_contacts');
        $business_id = request()->session()->get('user.business_id');

        $group = Group::create([
            'group_name' => $group_name,
            'business_id' => $business_id,
        ]);

        foreach ($group_contacts as $contact) {
            GroupContact::create([
                'group_id' => $group->id,
                'mobile_number' => $contact,
            ]);
        }

        return redirect()->route('message.groupSms')->with('success', 'Group created successfully');
    }

    public function groupEdit($id)
    {
        $group = Group::with('GroupContact')->findOrFail($id);
        $contacts = Contact::where('business_id', request()->session()->get('user.business_id'))
            ->whereNotNull('mobile') // Ensure mobile is not null
            ->whereNotIn('mobile', ["", 0]) // Ensure mobile is not empty or 0
            ->distinct() // Get distinct mobile numbers
            ->orderBy('type', 'asc') // Order by type (customers first)
            ->orderBy('name', 'asc') // Then order by name alphabetically
            ->get(['mobile', 'name', 'type']); // Retrieve mobile, name, and type fields
        return view('message.groupEdit', compact('group', 'contacts'));
    }

    // public function groupUpdate(Request $request, $id)
    // {
    //     $group = Group::findOrFail($id);
    //     $group->group_name = $request->input('group_name');
    //     $group->group_contacts = $request->input('group_contacts');
    //     $group->save();
    //     return redirect()->route('message.groupSms')->with('success', 'Group updated successfully');
    // }

    public function groupUpdate(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        $group->group_name = $request->input('group_name');
        $group->save();

        // Update contacts
        $group_contacts = $request->input('group_contacts');
        $group->GroupContact()->delete(); // Remove existing contacts

        foreach ($group_contacts as $contact) {
            $group->GroupContact()->create([
                'mobile_number' => $contact,
            ]);
        }

        return redirect()->route('message.groupSms')->with('success', 'Group updated successfully');
    }

    public function groupDestroy($id)
    {
        $group = Group::findOrFail($id);

        // Delete the associated contacts
        $group->GroupContact()->delete();

        // Delete the group
        $group->delete();

        return redirect()->route('message.groupSms')->with('success', 'Group deleted successfully');
    }

    public function templateSMSFind($id)
    {
        $message = Template::where('id', $id)->first();

        // dd('shanto');

        return $message;
    }

    public function singleSMSSend(Request $request)
    {
        $request->validate([
            'mobile_number' => 'required',
            'message' => 'required',
        ]);

        $business_id = request()->session()->get('user.business_id');
        $mobileNumbers = $request->input('mobile_number');
        $message = $request->input('message');

        $smsUtil = new SMSUtil();
        $smsResponse = $smsUtil->sendSMS($business_id, $mobileNumbers, $message);

        if ($smsResponse['status']) {
            return redirect()->route('message.sendSms')->with('success', 'SMS Sent Successfully');
        } else {
            return redirect()->route('message.sendSms')->with('fail', $smsResponse['message']);
        }
    }

    public function groupSMSSend(Request $request)
    {
        $request->validate([
            'group_user_type' => 'required',
            'groupmessage' => 'required',
        ]);
        $smsUtil = new SMSUtil();
        $business_id = request()->session()->get('user.business_id');
        $message = $request->groupmessage;

        if ($request->group_user_type == 'all_customer') {
            $getmobileNumbers = Contact::where('type', 'customer')
                ->where('business_id', $business_id)
                ->whereNotNull('mobile')
                ->distinct()
                ->pluck('mobile')
                ->toArray();

            $mobileNumbers = array_filter($getmobileNumbers, function ($value) {
                return ($value !== "" && $value !== "0");
            });

        } elseif ($request->group_user_type == 'all_supplier') {

            $getmobileNumbers = Contact::where('type', 'supplier')
                ->where('business_id', $business_id)
                ->whereNotNull('mobile')
                ->distinct()
                ->pluck('mobile')
                ->toArray();

            $mobileNumbers = array_filter($getmobileNumbers, function ($value) {
                return ($value !== "" && $value !== "0");
            });
        } elseif ($request->group_user_type == 'due_customer') {
            $customerMobileNumbers = Contact::join('transactions', 'contacts.id', '=', 'transactions.contact_id')
                ->where('contacts.type', 'customer')
                ->where('contacts.business_id', $business_id)
                ->where('transactions.payment_status', 'due')
                ->whereNotNull('contacts.mobile')
                ->whereNotIn('contacts.mobile', ["", 0])
                ->pluck('contacts.id', 'contacts.mobile');

            if (preg_match('/\[(name|due)\]/', $message) === 1) {
                foreach ($customerMobileNumbers as $customer_number => $customer_id) {
                    $customer_due = $this->transactionUtil->getContactDue($customer_id);
                    // QUERY TO FETCH ADDITIONAL CONTACT DATA
                    $customer = Contact::where('id', $customer_id)->first();
                    $message = str_replace("[name]", ucwords(trim($customer->name)), $message);
                    $message = str_replace("[due]", $customer_due, $message);

                    // Send SMS to the customer
                    $smsResponse = $smsUtil->sendSMS($business_id, [$customer_number], $message);
                    if (!$smsResponse['status']) {
                        return redirect()->route('message.sendSms')->with('fail', $smsResponse['message']);
                    }
                }
                return redirect()->route('message.sendSms')->with('success', 'SMS Sent Successfully');
            } else {
                $mobileNumbers = $customerMobileNumbers->keys()->toArray();
            }
        } else {
            $getmobileNumbers = GroupContact::where('group_id', $request->group_user_type)->pluck('mobile_number')->toArray();
            $mobileNumbers = array_filter($getmobileNumbers, function ($value) {
                return ($value !== "" && $value !== "0");
            });
        }

        $smsResponse = $smsUtil->sendSMS($business_id, $mobileNumbers, $message);
        if ($smsResponse['status']) {
            return redirect()->route('message.sendSms')->with('success', 'SMS Sent Successfully');
        } else {
            return redirect()->route('message.sendSms')->with('fail', $smsResponse['message']);
        }
    }

    public function saveSettings(Request $request)
    {
        $enableSale = $request->input('enable_sale') ? true : false;
        $enableSaleReturn = $request->input('enable_sale_return') ? true : false;
        $enableSaleReplace = $request->input('enable_sale_replace') ? true : false;
        $enableDueReceive = $request->input('enable_due_receive') ? true : false;
        $enableDuePayment = $request->input('enable_due_payment') ? true : false;
        $enableInstallment = $request->input('enable_installment') ? true : false;

        $businessId = request()->user()->business_id;

        $smsBuyHistoriesNotExist = SMSBuyHistory::where('business_id', $businessId)->where('status', '1')->doesntExist();

        if ($smsBuyHistoriesNotExist) {
            return redirect()->back()->with('fail', 'Please buy SMS pack to send SMS notification.');
        }

        // Check if a setting already exists for the business ID
        $setting = MessageSetting::where('business_id', $businessId)->first();

        if ($setting) {
            // Update the existing setting
            $setting->enable_sale = $enableSale;
            $setting->enable_sale_return = $enableSaleReturn;
            $setting->enable_sale_replace = $enableSaleReplace;
            $setting->enable_due_receive = $enableDueReceive;
            $setting->enable_due_payment = $enableDuePayment;
            $setting->enable_installment = $enableInstallment;
            $setting->save();
        } else {
            // Create a new setting
            $setting = new MessageSetting();
            $setting->business_id = $businessId;
            $setting->enable_sale = $enableSale;
            $setting->enable_sale_return = $enableSaleReturn;
            $setting->enable_sale_replace = $enableSaleReplace;
            $setting->enable_due_receive = $enableDueReceive;
            $setting->enable_due_payment = $enableDuePayment;
            $setting->enable_installment = $enableInstallment;
            $setting->save();
        }

        return redirect()->back()->with('success', 'Settings saved successfully');
    }

    public function subscribeactive(Request $request)
    {
        $uId = $request->user_id;
        $pId = $request->package_id;
        $tId = $request->transaction_id;
        $famount = $request->final_amount;
        $rNumber = $request->rand_number;
        $sCount = $request->sms_count;

        $business_id = User::where('id', $uId)->first()->business_id;
        $business = Business::where('id', $business_id)->first();
        $location = $business->locations->first();
        $updatedata = DB::table('s_m_s_buy_histories')->where('business_id', $business_id)
            ->where('rand_number', $rNumber)->where('status', '=', 0)->first();


        if ($updatedata) {
            DB::table('s_m_s_buy_histories')->where('id', $updatedata->id)->update(['status' => 1]);

            $smsAmount = $business->sms_amount;

            $availableSMS = (int) $smsAmount + (int) $sCount;

            $final = $business->update([
                'sms_amount' => $availableSMS,
            ]);

            $smsUtility = new SMSUtil();
            $message = "Dear, $business->name, Your SMS purchase payment is successful. Thank you for your payment.";
            if ($location->mobile) {
                $smsUtility->maskingSmsSend($message, $location->mobile);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Success!',
                'business_name' => $business->name,
                'sms_count' => (int) $sCount,
            ]);
        } else {
            return response()->json(['message' => 'Buy SMS Issue Found']);
        }
    }
}
