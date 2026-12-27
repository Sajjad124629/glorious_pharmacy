
<?php $__env->startSection('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.subscription')); ?>

<?php $__env->startSection('content'); ?>

    <!-- Main content -->
    <section class="content">

        <?php echo $__env->make('superadmin::layouts.partials.currency', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <div class="row">

            <?php if(session('error')): ?>
                <div class="col-md-12">
                    <div class="alert alert-danger">
                        <?php echo e(session('error'), false); ?>

                    </div>
                </div>
            <?php endif; ?>

            <?php if(session('success')): ?>
                <div class="col-md-12">
                    <div class="alert alert-success">
                        <?php echo e(session('success'), false); ?>

                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="box">
            <div class="box-header">
                <h3 class="box-title"><?php echo app('translator')->get('superadmin::lang.active_subscription'); ?></h3>
            </div>

            <div class="box-body">

                <?php if(!empty($active)): ?>
                    <?php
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

                    ?>
                    <div class="col-md-4">
                        <div class="box box-success">
                            <div class="box-header with-border text-center">
                                <h2 class="box-title">
                                    <?php echo e($active->package_details['name'], false); ?>

                                </h2>

                                <div class="box-tools pull-right">
                                    <?php if($now->gt($endDate)): ?>
                                        <span class="badge bg-red">
                                            <?php echo app('translator')->get('Expired'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-green">
                                            <?php echo app('translator')->get('superadmin::lang.running'); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="box-body text-center">
                                <?php echo app('translator')->get('superadmin::lang.start_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($active->start_date))->format(session('business.date_format')), false); ?> <br />
                                <?php echo app('translator')->get('superadmin::lang.end_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($active->end_date))->format(session('business.date_format')), false); ?> <br />
                                <span style="font-size: 20px">Remaining <?php echo e($remaining, false); ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php if($current_package): ?>
                        <?php
                            $remaining_days = \Carbon::today()->diffInDays($current_package->end_date, false);
                        ?>
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        <?php echo e($current_package->package_details['name'], false); ?>

                                    </h2>

                                    <div class="box-tools pull-right">
                                        <?php if($remaining_days < 0): ?>
                                            <span class="badge bg-red">
                                                <?php echo app('translator')->get('Expired'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-green">
                                                <?php echo app('translator')->get('superadmin::lang.running'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="box-body text-center">
                                    <?php echo app('translator')->get('superadmin::lang.start_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($current_package->start_date))->format(session('business.date_format')), false); ?> <br />
                                    <?php echo app('translator')->get('superadmin::lang.end_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($current_package->end_date))->format(session('business.date_format')), false); ?> <br />
                                    <span style="font-size: 20px"><?php echo app('translator')->get('superadmin::lang.remaining', ['days' => max(0, $remaining_days)]); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <h3 class="text-danger"><?php echo app('translator')->get('superadmin::lang.no_active_subscription'); ?></h3>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if(!empty($nexts)): ?>
                    <div class="clearfix"></div>
                    <?php $__currentLoopData = $nexts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $next): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        <?php echo e($next->package_details['name'], false); ?>

                                    </h2>
                                    <div class="box-tools pull-right">
                                        <?php if($next->start_date > \Carbon::today()): ?>
                                            <span class="badge bg-blue">
                                                <?php echo app('translator')->get('Upcoming'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-green">
                                                <?php echo app('translator')->get('Running'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="box-body text-center">
                                    <?php echo app('translator')->get('superadmin::lang.start_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($next->start_date))->format(session('business.date_format')), false); ?> <br />
                                    <?php echo app('translator')->get('superadmin::lang.end_date'); ?> : <?php echo e(\Carbon::createFromTimestamp(strtotime($next->end_date))->format(session('business.date_format')), false); ?>

                                </div>
                                <div class="box-footer bg-gray disabled text-center">

                                    <a href="<?php echo e(route('force-active', $next->id), false); ?>"
                                        class="btn btn-block btn-success force_activate_now">
                                        <?php echo app('translator')->get('Package Change'); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>

                <?php if(!empty($waiting)): ?>
                    <div class="clearfix"></div>
                    <?php $__currentLoopData = $waiting; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="col-md-4">
                            <div class="box box-success">
                                <div class="box-header with-border text-center">
                                    <h2 class="box-title">
                                        <?php echo e($row->package_details['name'], false); ?>

                                    </h2>
                                </div>
                                <div class="box-body text-center">
                                    <?php if($row->paid_via == 'offline'): ?>
                                        <?php echo app('translator')->get('superadmin::lang.waiting_approval'); ?>
                                    <?php else: ?>
                                        <?php echo app('translator')->get('superadmin::lang.waiting_approval_gateway'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>

            </div>
        </div>
        <div class="box">
            <div class="box-header">
                <h3 class="box-title"><?php echo app('translator')->get('superadmin::lang.all_subscriptions'); ?></h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-xs-12">
                        <div class="table-responsive">
                            <!-- location table-->
                            <table class="table table-bordered table-hover" id="all_subscriptions_table">
                                <thead>
                                    <tr>
                                        <th><?php echo app('translator')->get('superadmin::lang.package_name'); ?></th>
                                        <th><?php echo app('translator')->get('superadmin::lang.start_date'); ?></th>
                                        <th><?php echo app('translator')->get('superadmin::lang.end_date'); ?></th>
                                        <th><?php echo app('translator')->get('superadmin::lang.price'); ?></th>
                                        <th><?php echo app('translator')->get('Duration'); ?></th>
                                        <th><?php echo app('translator')->get('superadmin::lang.paid_via'); ?></th>
                                        <th><?php echo app('translator')->get('superadmin::lang.payment_transaction_id'); ?></th>
                                        <th><?php echo app('translator')->get('Status'); ?></th>
                                        <th><?php echo app('translator')->get('lang_v1.created_at'); ?></th>
                                        <th><?php echo app('translator')->get('business.created_by'); ?></th>
                                        <th>Payment Status</th>
                                        <th><?php echo app('translator')->get('messages.action'); ?></th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        

    </section>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('javascript'); ?>

    <script type="text/javascript">
        $(document).ready(function() {
            $('#all_subscriptions_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '<?php echo e(action('\Modules\Superadmin\Http\Controllers\SubscriptionController@allSubscriptions'), false); ?>',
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/subscription/index.blade.php ENDPATH**/ ?>