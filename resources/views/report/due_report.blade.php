@extends('layouts.app')
@php
    $is_sell = $type == 'sell';
    $report_title = $is_sell ? __('lang_v1.due_collection_report') : __('lang_v1.due_payment_report');
@endphp
@section('title', $report_title)

@section('content')
<section class="content-header">
    <h1>{{ $report_title }}
        <small>{{ $is_sell ? __('lang_v1.due_collection_report_help') : __('lang_v1.due_payment_report_help') }}</small>
    </h1>
</section>

<section class="content no-print">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
                {!! Form::open(['url' => '#', 'method' => 'get', 'id' => 'due_report_form']) !!}
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('due_report_date_filter', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'due_report_date_filter', 'readonly']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('contact_id', ($is_sell ? __('contact.customer') : __('purchase.supplier')) . ':') !!}
                        {!! Form::select('contact_id', $contacts, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('location_id', __('purchase.business_location') . ':') !!}
                        {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('payment_method', __('lang_v1.payment_method') . ':') !!}
                        {!! Form::select('payment_method', $payment_types, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                    </div>
                </div>
                @if ($is_sell)
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('customer_group_id', __('lang_v1.customer_group') . ':') !!}
                            {!! Form::select('customer_group_id', $customer_groups, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                        </div>
                    </div>
                @endif
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('created_by', __('report.user') . ':') !!}
                        {!! Form::select('created_by', $users, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                    </div>
                </div>
                {!! Form::close() !!}
            @endcomponent
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary'])
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="due_report_table" style="width:100%">
                        <thead>
                            <tr>
                                <th>@lang('lang_v1.paid_on')</th>
                                <th>@lang('purchase.ref_no')</th>
                                <th>{{ $is_sell ? __('sale.invoice_no') : __('purchase.ref_no') }}</th>
                                <th>@lang('messages.date')</th>
                                <th>{{ $is_sell ? __('contact.customer') : __('purchase.supplier') }}</th>
                                <th>@lang('purchase.business_location')</th>
                                <th>@lang('lang_v1.payment_method')</th>
                                <th>@lang('report.user')</th>
                                <th>@lang('sale.amount')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td colspan="8"><strong>@lang('sale.total'):</strong></td>
                                <td><span class="display_currency" id="due_report_total" data-currency_symbol="true"></span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>
@endsection

@section('javascript')
    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            var $date = $('#due_report_date_filter');
            //Opens on today, same as the dashboard tile.
            $date.daterangepicker($.extend({}, dateRangeSettings, { startDate: moment(), endDate: moment() }), function(start, end) {
                $date.val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                due_report_table.ajax.reload();
            });
            $date.val(moment().format(moment_date_format) + ' ~ ' + moment().format(moment_date_format));
            $date.on('cancel.daterangepicker', function() {
                $date.val('');
                due_report_table.ajax.reload();
            });

            var due_report_table = $('#due_report_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [[0, 'desc']],
                ajax: {
                    url: '{{ $is_sell ? action([\App\Http\Controllers\ReportController::class, 'dueCollectionReport']) : action([\App\Http\Controllers\ReportController::class, 'duePaymentReport']) }}',
                    data: function(d) {
                        var picker = $date.data('daterangepicker');
                        if ($date.val() && picker) {
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                        $('#due_report_form').find('select').each(function() {
                            d[$(this).attr('name')] = $(this).val();
                        });
                    },
                },
                columns: [
                    { data: 'paid_on', name: 'transaction_payments.paid_on' },
                    { data: 'payment_ref_no', name: 'transaction_payments.payment_ref_no' },
                    { data: 'invoice_no', name: '{{ $is_sell ? 't.invoice_no' : 't.ref_no' }}' },
                    { data: 'transaction_date', name: 't.transaction_date', searchable: false },
                    { data: 'contact_name', name: 'c.name' },
                    { data: 'location_name', name: 'bl.name' },
                    { data: 'method', name: 'transaction_payments.method', searchable: false },
                    { data: 'added_by', name: 'added_by', searchable: false, orderable: false },
                    { data: 'amount', name: 'transaction_payments.amount', searchable: false },
                    { data: 'action', name: 'action', searchable: false, orderable: false },
                ],
                fnDrawCallback: function(oSettings) {
                    var json = oSettings.json || {};
                    $('#due_report_total').text(json.total_amount || 0);
                    __currency_convert_recursively($('#due_report_table'));
                },
            });

            $('#due_report_form select').change(function() {
                due_report_table.ajax.reload();
            });
        });
    </script>
@endsection
