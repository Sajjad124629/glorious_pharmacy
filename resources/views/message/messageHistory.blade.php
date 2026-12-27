@extends('layouts.app')
@section('title', 'Message History')
@section('content')

    <style scoped>
        .small-box {
            background-color: #f0f0f0;
            border-radius: 4px;
            padding: 10px;
            position: relative;
            margin-bottom: 15px;
        }

        .whitecolor {
            color: #fff;
        }

        .inner {
            text-align: center;
        }

        .inner h4 {
            font-size: 24px;
            margin: 0;
        }

        .inner p {
            font-size: 14px;
            margin: 0;
        }

        .icon {
            position: absolute;
            top: 10px;
            right: 10px;
            bottom: 10px;
            left: 10px;
            font-size: 40px;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bg-primary {
            background-color: #007bff;
        }

        .bg-darkgreen {
            background-color: #17a2b8;
        }

        .bg-success {
            background-color: #28a745;
        }
    </style>

    <section class="content-header">
        <h1>{{ __('Message History') }} </h1>
    </section>
    <section class="content">
        @component('components.widget', ['class' => 'box-primary'])
            <div class="row">
                <div class="col-md-12">
                    <div class="card-box mt-3">
                        <h4 class="mb-2">Message History</h4>

                        <div class="row my-3">
                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
                                <div class="small-box bg-primary whitecolor mt-3">
                                    <div class="inner">
                                        <h4><span class="count-number">{{ $sumSmsCount ?? 0 }}</span> </h4>
                                        <p>Total Purchase SMS</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-sms"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
                                <div class="small-box bg-darkgreen whitecolor mt-3">
                                    <div class="inner">
                                        <h4><span
                                                class="count-number">{{ ($sumSmsCount ?? 0) - ($business->sms_amount ?? 0) }}</span>
                                        </h4>
                                        <p>Total Used SMS</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-sms"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
                                <div class="small-box bg-success whitecolor mt-3">
                                    <div class="inner">
                                        <h4><span class="count-number">{{ $business->sms_amount ?? 0 }}</span></h4>
                                        <p>Total Available SMS</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-sms"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- <form action="">
                            <div class="d-flex justify-content-end row" style="gap: 16px">
                                <div class="col-md-3">
                                    <input class="form-control datepicker startdate" value="" type="text"
                                        placeholder="Start Date" name="start" data-date-format="mm-dd-yyyy"
                                        autocomplete="off">
                                </div>
                                <div class="col-md-3">
                                    <input class="form-control datepicker enddate" value="" type="text"
                                        placeholder="End Date" name="end" data-date-format="mm-dd-yyyy" autocomplete="off">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" style="cursor: pointer;"
                                        class="btn btn-outline-primary">Search</button>
                                </div>
                            </div>
                        </form> --}}
                        <div class="row" style="margin-top: 20px;">
                            <div class="col-md-12">
                                <table class="table table-bordered table-responsive" id="msg-history-tbl">
                                    <thead>
                                        <tr>
                                            <th>Sl</th>
                                            <th>Date</th>
                                            <th>Mobile Number</th>
                                            <th>Message</th>
                                            <th>SMS Type</th>
                                            <th>Word Count</th>
                                            <th>Sms Count</th>
                                            {{-- <th>Response</th> --}}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($smsHistoryList as $smsHistoryInfo)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $smsHistoryInfo->created_at->format('d F Y \T\i\m\e: g:i A') }}
                                                </td>
                                                <td>
                                                    @foreach (json_decode($smsHistoryInfo->mobile_number) as $mobileNumber)
                                                        {{ $mobileNumber }}@if (!$loop->last),@endif
                                                    @endforeach
                                                </td>
                                                <td>{{ $smsHistoryInfo->message }}</td>
                                                <td>{{ $smsHistoryInfo->sms_type }}</td>
                                                <td>{{ $smsHistoryInfo->sms_count }}</td>
                                                <td>{{ $smsHistoryInfo->message_count==0 ? 'N/A' : $smsHistoryInfo->message_count }}</td>
                                                {{-- <td>{{ $smsHistoryInfo->response }}</td> --}}

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>



                                <div class="d-flex justify-content-end">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endcomponent
    </section>
@endsection
@push('js')
    <script>
        $(document).ready(function() {
            $('#msg-history-tbl').DataTable();
        });

    </script>
@endpush
