@php
    $price = 0;

    $active_package = \Modules\Superadmin\Entities\Subscription::active_subscription(auth()->user()->business_id);

    if ($active_package !== null) {
        $active_package = $active_package->where('subscription_status', 1)->first();
    }

    $newSetupFee = 0;
    $runningPackagePrice = 0;
@endphp

{{-- <form id="form_{{ $k }}"
    action="{{ action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'], [$package->id]) }}"
    method="POST">
    @csrf --}}
<input type="hidden" name="gateway" value="{{ $k }}">
<input type="hidden" id="month_count_value" name="month_count" value="1">
<input type="hidden" id="total_payable_amount" name="total_package_price">
<input type="hidden" id="calculated_package_price" value="{{ $price ?? 0 }}">

<a class="gateway-display" id="btn_bkash" href="#">
    <img src="{{ asset('images/gateways/bkash.png') }}" alt="bKash" class="gateway-logo">
    {{-- <span class="gateway-name">Pay With Bkash</span> --}}
</a>
{{-- </form> --}}



@push('js')
    <script>
        function changeURL() {
            var package_name = "{{ $package->name }}";
            var package_id = "{{ $package->id }}";
            var user_name = "{{ $userName }}";
            var user_id = "{{ $userId }}";
            var website_url = "{{ URL::to('/') }}";

            var price = $('#total_payable').val();
            var calculated_package_price = $('#calculated_package_price').val();

            $('#total_payable_amount').val(price);
            var month_count = $('#month_count').val();

            var runningPackagePrice = "{{ $runningPackagePrice }}";
            var newSetupFee = "{{ $newSetupFee }}";
            var newPackagePrice = +newSetupFee + +$('#total_payable_amount').val();

            if (+newSetupFee === 0) {
                price = +price + +calculated_package_price;
            } else {
                price = newPackagePrice - runningPackagePrice;
            }

            const returnTo = encodeURIComponent(website_url + '/api/subscribe/subscribecreate');

            const url =
                'https://bkash.sumondutta.com/bkash/payment' +
                '?packageId=' + encodeURIComponent(package_id) +
                '&packageName=' + encodeURIComponent(package_name) +
                '&price=' + encodeURIComponent(price) +
                '&userName=' + encodeURIComponent(user_name) +
                '&id=' + encodeURIComponent(user_id) +
                '&monthCount=' + encodeURIComponent(month_count) +
                '&from=pharmacy' +
                '&businessName=' + encodeURIComponent({!! json_encode((string) session('business.name')) !!}) +
                '&return_to=' + returnTo;

            $('#btn_bkash').attr('href', url);
        }
    </script>
@endpush
