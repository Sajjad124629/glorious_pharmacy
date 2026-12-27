<?php
    $is_sell = $type == 'sell';
    $report_title = $is_sell ? __('lang_v1.due_collection_report') : __('lang_v1.due_payment_report');
?>
<?php $__env->startSection('title', $report_title); ?>

<?php $__env->startSection('content'); ?>
<section class="content-header">
    <h1><?php echo e($report_title, false); ?>

        <small><?php echo e($is_sell ? __('lang_v1.due_collection_report_help') : __('lang_v1.due_payment_report_help'), false); ?></small>
    </h1>
</section>

<section class="content no-print">
    <div class="row">
        <div class="col-md-12">
            <?php $__env->startComponent('components.filters', ['title' => __('report.filters')]); ?>
                <?php echo Form::open(['url' => '#', 'method' => 'get', 'id' => 'due_report_form']); ?>

                <div class="col-md-3">
                    <div class="form-group">
                        <?php echo Form::label('due_report_date_filter', __('report.date_range') . ':'); ?>

                        <?php echo Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'due_report_date_filter', 'readonly']); ?>

                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <?php echo Form::label('contact_id', ($is_sell ? __('contact.customer') : __('purchase.supplier')) . ':'); ?>

                        <?php echo Form::select('contact_id', $contacts, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]); ?>

                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <?php echo Form::label('location_id', __('purchase.business_location') . ':'); ?>

                        <?php echo Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]); ?>

                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <?php echo Form::label('payment_method', __('lang_v1.payment_method') . ':'); ?>

                        <?php echo Form::select('payment_method', $payment_types, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]); ?>

                    </div>
                </div>
                <?php if($is_sell): ?>
                    <div class="col-md-3">
                        <div class="form-group">
                            <?php echo Form::label('customer_group_id', __('lang_v1.customer_group') . ':'); ?>

                            <?php echo Form::select('customer_group_id', $customer_groups, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]); ?>

                        </div>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <div class="form-group">
                        <?php echo Form::label('created_by', __('report.user') . ':'); ?>

                        <?php echo Form::select('created_by', $users, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]); ?>

                    </div>
                </div>
                <?php echo Form::close(); ?>

            <?php echo $__env->renderComponent(); ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="due_report_table" style="width:100%">
                        <thead>
                            <tr>
                                <th><?php echo app('translator')->get('lang_v1.paid_on'); ?></th>
                                <th><?php echo app('translator')->get('purchase.ref_no'); ?></th>
                                <th><?php echo e($is_sell ? __('sale.invoice_no') : __('purchase.ref_no'), false); ?></th>
                                <th><?php echo app('translator')->get('messages.date'); ?></th>
                                <th><?php echo e($is_sell ? __('contact.customer') : __('purchase.supplier'), false); ?></th>
                                <th><?php echo app('translator')->get('purchase.business_location'); ?></th>
                                <th><?php echo app('translator')->get('lang_v1.payment_method'); ?></th>
                                <th><?php echo app('translator')->get('report.user'); ?></th>
                                <th><?php echo app('translator')->get('sale.amount'); ?></th>
                                <th><?php echo app('translator')->get('messages.action'); ?></th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td colspan="8"><strong><?php echo app('translator')->get('sale.total'); ?>:</strong></td>
                                <td><span class="display_currency" id="due_report_total" data-currency_symbol="true"></span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php echo $__env->renderComponent(); ?>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('javascript'); ?>
    <script src="<?php echo e(asset('js/payment.js?v=' . $asset_v), false); ?>"></script>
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
                    url: '<?php echo e($is_sell ? action([\App\Http\Controllers\ReportController::class, 'dueCollectionReport']) : action([\App\Http\Controllers\ReportController::class, 'duePaymentReport']), false); ?>',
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
                    { data: 'invoice_no', name: '<?php echo e($is_sell ? 't.invoice_no' : 't.ref_no', false); ?>' },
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/report/due_report.blade.php ENDPATH**/ ?>