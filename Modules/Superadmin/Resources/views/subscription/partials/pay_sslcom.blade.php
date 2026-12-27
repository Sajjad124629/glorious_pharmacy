@php
    $price = 0;

    $active_package = \Modules\Superadmin\Entities\Subscription::active_subscription(auth()->user()->business_id);

    if ($active_package !== null) {
        $active_package = $active_package->where('subscription_status', 1)->first();
    }

    $newSetupFee = 0;
    $runningPackagePrice = 0;
@endphp

<form id="form_{{ $k }}"
    action="{{ action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'initiateSSLComPayment'], [$package->id]) }}"
    method="POST">

    @csrf
    <input type="hidden" name="gateway" value="{{ $k }}">
    <input type="hidden" value="{{ $runningPackagePrice ?? 0 }}">
    <input type="hidden" value="{{ $newSetupFee ?? 0 }}">
    <input type="hidden" id="ssl_calculated_package_price" value="{{ $price ?? 0 }}">
    <input type="hidden" id="ssl_month_count_value" name="ssl_month_count" value="1">
    <input type="hidden" id="ssl_total_payable_amount" name="ssl_total_package_price">

    <div class="gateway-display">
        <img src="{{ asset('images/gateways/sslcom.png') }}" alt="SSLCommerz" class="gateway-logo">
        {{-- <span class="gateway-name">বিকাশ অটো পে</span> --}}
    </div>

    <button type="submit" class="btn" id="btn_{{ $k }}" style="background-color: #295CAB !important; color: white; display: none;"> <i
            class="fas fa-handshake"></i> Pay with SSLCommerz (Bank/Card/Mobile Banking)</button>
</form>



@push('js')
    <script>
        function sslCom() {

            var price = $('#total_payable').val();
            var calculated_package_price = $('#ssl_calculated_package_price').val();


            var month_count = $('#month_count').val();

            var runningPackagePrice = "{{ $runningPackagePrice }}";
            var newSetupFee = "{{ $newSetupFee }}";
            var newPackagePrice = +newSetupFee + +$('#ssl_total_payable_amount').val();

            if (newSetupFee == 0) {
                price = +price + +calculated_package_price;
            } else {
                var price = newPackagePrice - runningPackagePrice;
            }

            $('#ssl_total_payable_amount').val(price);
        }
    </script>
@endpush
