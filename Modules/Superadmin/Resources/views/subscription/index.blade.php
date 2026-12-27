@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.subscription'))

@section('content')

    <!-- Main content -->
    <section class="content">

        @include('superadmin::layouts.partials.currency')
        <div class="row">

            @if (session('error'))
                <div class="col-md-12">
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div class="col-md-12">
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                </div>
            @endif
        </div>

        <div class="box">
            <div class="box-header">
                <h3 class="box-title">@lang('superadmin::lang.active_subscription')</h3>
            </div>

            <div class="box-body">

                @if (!empty($active))
                    @php
                        $endDate = $active->end_date; // assuming this is a Carbon instance or date string
                        $now = \Carbon::today();
                        $diff = $now->diff($endDate); // returns DateInterval

                        $parts = [];

                        if ($diff->y) {
                            $parts[] = $diff->y . ' year' . ($diff->y > 1 ? 's' : '');
                        }
                        if ($diff->m) {
                            $parts[] = $diff->m . ' month' . ($diff->m > 1 ? 's' : '');
                        }
                        if ($diff->d) {
                            $parts[] = $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
                        }

                        $remaining = implode(' ', $parts);

                    @endphp
                    <div class="col-md-4">
                        <div class="box box-success">
                            <div class="box-header with-border text-center">
                                <h2 class="box-title">
                                    {{ $active->package_details['name'] }}
                                </h2>

                                <div class="box-tools pull-right">
                                    @if ($now->gt($endDate))
                                        <span class="badge bg-red">
                                            @lang('Expired')
                                        </span>
                                    @else
                                        <span class="badge bg-green">
                                            @lang('superadmin::lang.running')
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="box-body text-center">
                                @lang('superadmin::lang.start_date') : {{ @format_date($active->start_date) }} <br />
                                @lang('superadmin::lang.end_date') : {{ @format_date($active->end_date) }} <br />
                                <span style="font-size: 20px">Remaining {{$remaining}}</span>
                            </div>
                        </div>
                    </div>
                @else
                    @if ($current_package)
                        @php
                            $remaining_days = \Carbon::today()->diffInDays($current_package->end_date, false);
                        @endphp
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        {{ $current_package->package_details['name'] }}
                                    </h2>

                                    <div class="box-tools pull-right">
                                        @if ($remaining_days < 0)
                                            <span class="badge bg-red">
                                                @lang('Expired')
                                            </span>
                                        @else
                                            <span class="badge bg-green">
                                                @lang('superadmin::lang.running')
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="box-body text-center">
                                    @lang('superadmin::lang.start_date') : {{ @format_date($current_package->start_date) }} <br />
                                    @lang('superadmin::lang.end_date') : {{ @format_date($current_package->end_date) }} <br />
                                    <span style="font-size: 20px">@lang('superadmin::lang.remaining', ['days' => max(0, $remaining_days)])</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <h3 class="text-danger">@lang('superadmin::lang.no_active_subscription')</h3>
                    @endif
                @endif

                @if (!empty($nexts))
                    <div class="clearfix"></div>
                    @foreach ($nexts as $next)
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        {{ $next->package_details['name'] }}
                                    </h2>
                                    <div class="box-tools pull-right">
                                        @if ($next->start_date > \Carbon::today())
                                            <span class="badge bg-blue">
                                                @lang('Upcoming')
                                            </span>
                                        @else
                                            <span class="badge bg-green">
                                                @lang('Running')
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="box-body text-center">
                                    @lang('superadmin::lang.start_date') : {{ @format_date($next->start_date) }} <br />
                                    @lang('superadmin::lang.end_date') : {{ @format_date($next->end_date) }}
                                </div>
                                <div class="box-footer bg-gray disabled text-center">

                                    <a href="{{ route('force-active', $next->id) }}"
                                        class="btn btn-block btn-success force_activate_now">
                                        @lang('Package Change')
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                @if (!empty($waiting))
                    <div class="clearfix"></div>
                    @foreach ($waiting as $row)
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        {{ $row->package_details['name'] }}
                                    </h2>
                                </div>
                                <div class="box-body text-center">
                                    @if ($row->paid_via == 'offline')
                                        @lang('superadmin::lang.waiting_approval')
                                    @else
                                        @lang('superadmin::lang.waiting_approval_gateway')
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

            </div>
        </div>
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">@lang('superadmin::lang.all_subscriptions')</h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-xs-12">
                        <div class="table-responsive">
                            <!-- location table-->
                            <table class="table table-bordered table-hover" id="all_subscriptions_table">
                                <thead>
                                    <tr>
                                        <th>@lang('superadmin::lang.package_name')</th>
                                        <th>@lang('superadmin::lang.start_date')</th>
                                        <th>@lang('superadmin::lang.end_date')</th>
                                        <th>@lang('superadmin::lang.price')</th>
                                        <th>@lang('Duration')</th>
                                        <th>@lang('superadmin::lang.paid_via')</th>
                                        <th>@lang('superadmin::lang.payment_transaction_id')</th>
                                        <th>@lang('Status')</th>
                                        <th>@lang('lang_v1.created_at')</th>
                                        <th>@lang('business.created_by')</th>
                                        <th>Payment Status</th>
                                        <th>@lang('messages.action')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- <div class="box">
            <div class="box-header">
                <h3 class="box-title">@lang('superadmin::lang.packages')</h3>
            </div>

            <div class="box-body">
                @include('superadmin::subscription.partials.packages')
            </div>
        </div> --}}

    </section>
@endsection

@section('javascript')

    <script type="text/javascript">
        $(document).ready(function() {
            $('#all_subscriptions_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ action('\Modules\Superadmin\Http\Controllers\SubscriptionController@allSubscriptions') }}',
                order: [
                    [8, 'desc']
                ],
                columns: [{
                        data: 'package_name',
                        name: 'P.name'
                    },
                    {
                        data: 'start_date',
                        name: 'start_date'
                    },
                    {
                        data: 'end_date',
                        name: 'end_date'
                    },
                    {
                        data: 'package_price',
                        name: 'package_price'
                    },
                    {
                        data: 'duration',
                        name: 'duration'
                    },
                    {
                        data: 'paid_via',
                        name: 'paid_via'
                    },

                    {
                        data: 'payment_transaction_id',
                        name: 'payment_transaction_id'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'created_by',
                        name: 'created_by'
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        searchable: false,
                        orderable: false
                    },
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#all_subscriptions_table'), true);
                }
            });

            $(document).on('click', '.force_activate_now', function(e) {
                e.preventDefault();
                swal({
                    title: 'This will End your current plan and activate this plan from today. Do you want to continue?',
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                }).then((willActive) => {
                    if (willActive) {
                        var href = $(this).attr('href');
                        $.ajax({
                            method: "GET",
                            url: href,
                            dataType: "json",
                            success: function(result) {
                                if (result.success == true) {
                                    toastr.success(result.msg);
                                    location.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });
        });
    </script>
@endsection
