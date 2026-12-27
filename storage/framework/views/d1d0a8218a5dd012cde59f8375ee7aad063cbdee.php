
<?php $__env->startSection('title', 'Superadmin Subscription'); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('superadmin::layouts.nav', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1><?php echo app('translator')->get('superadmin::lang.subscription'); ?>
            <small><?php echo app('translator')->get('superadmin::lang.view_subscription'); ?></small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">

        <?php echo $__env->make('superadmin::layouts.partials.currency', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        <div class="box box-solid">
            <div class="box-body">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('superadmin')): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="superadmin_subscription_table">
                            <thead>
                                <tr>
                                    <th><?php echo app('translator')->get('superadmin::lang.business_name'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.package_name'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.status'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.start_date'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.end_date'); ?></th>
                                    <th><?php echo app('translator')->get('Total Price'); ?></th>
                                    <th><?php echo app('translator')->get('Duration'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.paid_via'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.payment_transaction_id'); ?></th>
                                    <th><?php echo app('translator')->get('Subcription Date'); ?></th>
                                    <th><?php echo app('translator')->get('superadmin::lang.action'); ?></th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
        <div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"></div>

    </section>
    <!-- /.content -->

<?php $__env->stopSection(); ?>

<?php $__env->startSection('javascript'); ?>
    <script>
        $(document).ready(function() {
            $('#superadmin_subscription_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '/superadmin/superadmin-subscription',
                order: [[9, 'desc']],
                columns: [{
                        data: 'business_name',
                        name: 'business.name'
                    },
                    {
                        data: 'package_name',
                        name: 'packages.name'
                    },
                    {
                        data: 'status',
                        name: 'subscriptions.status'
                    },
                    {
                        data: 'start_date',
                        name: 'subscriptions.start_date'
                    },
                    {
                        data: 'end_date',
                        name: 'subscriptions.end_date'
                    },
                    {
                        data: 'package_price',
                        name: 'package_price'
                    },
                    {
                        data: 'duration',
                        name: 'duration',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'paid_via',
                        name: 'subscriptions.paid_via'
                    },
                    {
                        data: 'payment_transaction_id',
                        name: 'subscriptions.payment_transaction_id'
                    },
                    {
                        data: 'created_at',
                        name: 'subscriptions.created_at'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#superadmin_subscription_table'), true);
                }
            });

            // capital_account_table = $('#capital_account_table').DataTable({
            //     processing: true,
            //     serverSide: true,
            //     ajax: '/account/account?account_type=capital',
            //     columnDefs:[{
            //             "targets": 5,
            //             "orderable": false,
            //             "searchable": false
            //         }],
            //     columns: [
            //         {data: 'name', name: 'name'},
            //         {data: 'account_number', name: 'account_number'},
            //         {data: 'note', name: 'note'},
            //         {data: 'balance', name: 'balance', searchable: false},
            //         {data: 'action', name: 'action'}
            //     ],
            //     "fnDrawCallback": function (oSettings) {
            //         __currency_convert_recursively($('#capital_account_table'));
            //     }
            // });


            // change_status button
            $(document).on('click', 'button.change_status', function() {
                $("div#statusModal").load($(this).data('href'), function() {
                    $(this).modal('show');
                    $("form#status_change_form").submit(function(e) {
                        e.preventDefault();
                        var url = $(this).attr("action");
                        var data = $(this).serialize();
                        $.ajax({
                            method: "POST",
                            dataType: "json",
                            data: data,
                            url: url,
                            success: function(result) {
                                if (result.success == true) {
                                    $("div#statusModal").modal('hide');
                                    toastr.success(result.msg);
                                    superadmin_subscription_table.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    });
                });
            });

            $(document).on('shown.bs.modal', '.view_modal', function() {
                $('.edit-subscription-modal .datepicker').datepicker({
                    autoclose: true,
                    format: datepicker_date_format
                });
                $("form#edit_subscription_form").submit(function(e) {
                    e.preventDefault();
                    var url = $(this).attr("action");
                    var data = $(this).serialize();
                    $.ajax({
                        method: "POST",
                        dataType: "json",
                        data: data,
                        url: url,
                        success: function(result) {
                            if (result.success == true) {
                                $("div.view_modal").modal('hide');
                                toastr.success(result.msg);
                                superadmin_subscription_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                });
            });

        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/superadmin_subscription/index.blade.php ENDPATH**/ ?>