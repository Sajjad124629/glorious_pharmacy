@extends($layout)

@section('title', __('superadmin::lang.subscription'))

@section('content')

    <!-- Main content -->
    <section class="content">

        @include('superadmin::layouts.partials.currency')

        <div class="box box-success">
            <div class="box-header">
                <h3 class="box-title">@lang('superadmin::lang.pay_and_subscribe')</h3>
            </div>
            <div class="box-body">
                <div class="col-md-12">
                    <h3>
                        {{ $package->name }}
                        @php
                            $userName = Auth::user()->username;
                            $userId = Auth::user()->id;
                            // $userMobile = \App\BusinessLocation::where('name',$userName)->first();
                            // $mobile = $userMobile->mobile;
                        @endphp

                        (<span class="display_currency" data-currency_symbol="true">{{ $package->price }}</span>

                        <small>
                            / {{ $package->interval_count }} {{ ucfirst($package->interval) }}
                        </small>)
                    </h3>
                    <ul>
                        <li>
                            @if ($package->location_count == 0)
                                @lang('superadmin::lang.unlimited')
                            @else
                                {{ $package->location_count }}
                            @endif

                            @lang('business.business_locations')
                        </li>

                        <li>
                            @if ($package->user_count == 0)
                                @lang('superadmin::lang.unlimited')
                            @else
                                {{ $package->user_count }}
                            @endif

                            @lang('superadmin::lang.users')
                        </li>

                        <li>
                            @if ($package->product_count == 0)
                                @lang('superadmin::lang.unlimited')
                            @else
                                {{ $package->product_count }}
                            @endif

                            @lang('superadmin::lang.products')
                        </li>

                        <li>
                            @if ($package->invoice_count == 0)
                                @lang('superadmin::lang.unlimited')
                            @else
                                {{ $package->invoice_count }}
                            @endif

                            @lang('superadmin::lang.invoices')
                        </li>

                        @if ($package->trial_days != 0)
                            <li>
                                {{ $package->trial_days }} @lang('superadmin::lang.trial_days')
                            </li>
                        @endif
                        <input type="hidden" id="interval" value="{{ $package->interval }}">
                        <input type="hidden" id="interval_count" value="{{ $package->interval_count }}">

                    </ul>

                    <input type="hidden" id="package_price" value=" {{ $package->price }} ">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="month_count">Select Month</label>
                                <select name="month_count" id="month_count" class="form-control">
                                    <option value="1" selected>1 Months</option>
                                    <option value="2">2 Months</option>
                                    <option value="3">3 Months</option>
                                    <option value="4">4 Months</option>
                                    <option value="5">5 Months</option>
                                    <option value="6">6 Months</option>
                                    <option value="7">7 Months</option>
                                    <option value="8">8 Months</option>
                                    <option value="9">9 Months</option>
                                    <option value="10">10 Months</option>
                                    <option value="11">11 Months</option>
                                    <option value="12">1 Year</option>
                                    <option value="24">2 Years</option>
                                    <option value="36">3 Years</option>
                                    <option value="48">4 Years</option>
                                    <option value="60">5 Years</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <p style="font-size: 22px; color: red;">আপনার সফটওয়্যারটি নির্বিচ্ছন্ন ভাবে ব্যবহার করতে বিল পরিশোধ করুন</p>
                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="payable">Total Payable</label>
                                <input type="number" id="total_payable" readonly value="{{ $package->price }}"
                                    class="form-control">
                            </div>
                        </div>
                        
                        
                    </div>

                    {{-- <ul class="list-group">
                        @foreach ($gateways as $k => $v)
                            @if ($k == 'offline' && !auth()->user()->hasRole('Super Admin#1'))
                                @continue
                            @endif
                            <div class="list-group-item">
                                <div class="row" id="paymentdiv_{{ $k }}">
                                    @php
                                        $view = 'superadmin::subscription.partials.pay_' . $k;
                                    @endphp
                                    @includeIf($view)
                                </div>
                            </div>
                        @endforeach
                    </ul> --}}
                    <div style="text-align: center; margin-top: 20px; margin-bottom:10px;"><span style="font-size: 22px; color: green;">পেমেন্ট অপশন সিলেক্ট করুন</span></div>
                    <ul class="payment-gateway-list">
                        
                        @foreach ($gateways as $k => $v)
                            @if ($k == 'offline' && !auth()->user()->hasRole('Super Admin#1'))
                                @continue
                            @endif
                            @php
                                $view = 'superadmin::subscription.partials.pay_' . $k;
                            @endphp
                            <li class="payment-gateway-item">
                                <div class="gateway-card"
                                    onclick="document.querySelector('#btn_{{ $k }}').click();">
                                    <div class="gateway-content" id="paymentdiv_{{ $k }}">
                                        @includeIf($view)
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div style="text-align: center; margin-top: 20px;"><span style="font-size: 22px; color: red;">If you want to pay offline, contact our account team.
Phone: 01724721000 Mobile: 01768881955</span></div>
                </div>
            </div>
        </div>
    </section>
    <style>
        .payment-gateway-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .payment-gateway-item {
            margin-bottom: 15px;
        }

        .gateway-card {
            border: 2px solid #ccc;
            border-radius: 8px;
            padding: 12px 20px;
            /* display: flex;
                align-items: center; */
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: #fff;
        }

        .gateway-card:hover {
            border-color: #28a745;
            background-color: #c1e1c1;
        }

        .gateway-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .gateway-logo {
            width: 100%;
            height: 70px;
            object-fit: contain;
        }

        .gateway-name {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
    </style>

@endsection

@push('js')
    <script>
        $(document).ready(function() {

            var interval = $('#interval').val();
            if (interval == 'years') {
                $('#month_count').html(`
                    <option value="12">1 Year</option>
                    <option value="24">2 Years</option>
                    <option value="36">3 Years</option>
                    <option value="48">4 Years</option>
                    <option value="60">5 Years</option>
                `);
            } else {
                $('#month_count').html(`
                    <option value="1" selected>1 Month</option>
                    <option value="2">2 Months</option>
                    <option value="3">3 Months</option>
                    <option value="4">4 Months</option>
                    <option value="5">5 Months</option>
                    <option value="6">6 Months</option>
                    <option value="7">7 Months</option>
                    <option value="8">8 Months</option>
                    <option value="9">9 Months</option>
                    <option value="10">10 Months</option>
                    <option value="11">11 Months</option>
                    <option value="12">1 Year</option>
                    <option value="24">2 Years</option>
                    <option value="36">3 Years</option>
                    <option value="48">4 Years</option>
                    <option value="60">5 Years</option>
                `);
            }

            calculate_total_payable();
            changeURL();
            sslCom();
        })

        function calculate_total_payable() {
            var selected_months = parseInt($('#month_count').val());
            var package_price = parseFloat($('#package_price').val());
            var interval = $('#interval').val();
            var interval_count = parseInt($('#interval_count').val());

            var multiplier = 1;

            // Convert the interval to month-equivalents for comparison
            switch (interval) {
                case 'months' || 'month':
                    multiplier = selected_months / interval_count;
                    break;
                case 'years' || 'year':
                    multiplier = (selected_months / 12) / interval_count;
                    break;
                case 'days' || 'day':
                    // Approximate: 1 month = 30 days
                    var selected_days = selected_months * 30;
                    multiplier = selected_days / interval_count;
                    break;
                default:
                    multiplier = 1; // fallback
            }

            // Optional: round up to nearest whole unit of package interval
            // multiplier = Math.ceil(multiplier);

            var total_payable = Math.ceil(multiplier * package_price);
            $('#total_payable').val(total_payable.toFixed(2));
        }

        $(document).on('change', '#month_count', function() {
            calculate_total_payable();
            changeURL();
            sslCom();
            $('#month_count_value').val($(this).val());
            $('#ssl_month_count_value').val($(this).val());
        })
    </script>
@endpush
