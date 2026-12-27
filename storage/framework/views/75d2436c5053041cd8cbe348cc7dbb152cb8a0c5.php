
<?php $__env->startSection('title', 'Message History'); ?>
<?php $__env->startSection('content'); ?>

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
        <h1><?php echo e(__('Message History'), false); ?> </h1>
    </section>
    <section class="content">
        <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>
            <div class="row">
                <div class="col-md-12">
                    <div class="card-box mt-3">
                        <h4 class="mb-2">Message History</h4>

                        <div class="row my-3">
                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
                                <div class="small-box bg-primary whitecolor mt-3">
                                    <div class="inner">
                                        <h4><span class="count-number"><?php echo e($sumSmsCount ?? 0, false); ?></span> </h4>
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
                                                class="count-number"><?php echo e(($sumSmsCount ?? 0) - ($business->sms_amount ?? 0), false); ?></span>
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
                                        <h4><span class="count-number"><?php echo e($business->sms_amount ?? 0, false); ?></span></h4>
                                        <p>Total Available SMS</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-sms"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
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
                                            
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $smsHistoryList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $smsHistoryInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td><?php echo e($loop->iteration, false); ?></td>
                                                <td><?php echo e($smsHistoryInfo->created_at->format('d F Y \T\i\m\e: g:i A'), false); ?>

                                                </td>
                                                <td>
                                                    <?php $__currentLoopData = json_decode($smsHistoryInfo->mobile_number); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mobileNumber): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <?php echo e($mobileNumber, false); ?><?php if(!$loop->last): ?>,<?php endif; ?>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </td>
                                                <td><?php echo e($smsHistoryInfo->message, false); ?></td>
                                                <td><?php echo e($smsHistoryInfo->sms_type, false); ?></td>
                                                <td><?php echo e($smsHistoryInfo->sms_count, false); ?></td>
                                                <td><?php echo e($smsHistoryInfo->message_count==0 ? 'N/A' : $smsHistoryInfo->message_count, false); ?></td>
                                                

                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>



                                <div class="d-flex justify-content-end">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php echo $__env->renderComponent(); ?>
    </section>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('js'); ?>
    <script>
        $(document).ready(function() {
            $('#msg-history-tbl').DataTable();
        });

    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/message/messageHistory.blade.php ENDPATH**/ ?>