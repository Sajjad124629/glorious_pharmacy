<?php $__env->startSection('title', __('superadmin::lang.subscription')); ?>

<?php $__env->startSection('content'); ?>

    <!-- Main content -->
    <section class="content">

        <?php echo $__env->make('superadmin::layouts.partials.currency', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        <div class="box box-success">
            <div class="box-header">
                <h3 class="box-title"><?php echo app('translator')->get('superadmin::lang.pay_and_subscribe'); ?></h3>
            </div>
            <div class="box-body">
                <div class="col-md-8">
                    <h3>
                        <?php echo e($package->name, false); ?>

                        <?php
                            $userName = Auth::user()->username;
                            $userId = Auth::user()->id;
                            // $userMobile = \App\BusinessLocation::where('name',$userName)->first();
                            // $mobile = $userMobile->mobile;
                        ?>

                        (<span class="display_currency" data-currency_symbol="true"><?php echo e($package->price, false); ?></span>

                        <small>
                            / <?php echo e($package->interval_count, false); ?> <?php echo e(ucfirst($package->interval), false); ?>

                        </small>)
                    </h3>
                    <ul>
                        <li>
                            <?php if($package->location_count == 0): ?>
                                <?php echo app('translator')->get('superadmin::lang.unlimited'); ?>
                            <?php else: ?>
                                <?php echo e($package->location_count, false); ?>

                            <?php endif; ?>

                            <?php echo app('translator')->get('business.business_locations'); ?>
                        </li>

                        <li>
                            <?php if($package->user_count == 0): ?>
                                <?php echo app('translator')->get('superadmin::lang.unlimited'); ?>
                            <?php else: ?>
                                <?php echo e($package->user_count, false); ?>

                            <?php endif; ?>

                            <?php echo app('translator')->get('superadmin::lang.users'); ?>
                        </li>

                        <li>
                            <?php if($package->product_count == 0): ?>
                                <?php echo app('translator')->get('superadmin::lang.unlimited'); ?>
                            <?php else: ?>
                                <?php echo e($package->product_count, false); ?>

                            <?php endif; ?>

                            <?php echo app('translator')->get('superadmin::lang.products'); ?>
                        </li>

                        <li>
                            <?php if($package->invoice_count == 0): ?>
                                <?php echo app('translator')->get('superadmin::lang.unlimited'); ?>
                            <?php else: ?>
                                <?php echo e($package->invoice_count, false); ?>

                            <?php endif; ?>

                            <?php echo app('translator')->get('superadmin::lang.invoices'); ?>
                        </li>

                        <?php if($package->trial_days != 0): ?>
                            <li>
                                <?php echo e($package->trial_days, false); ?> <?php echo app('translator')->get('superadmin::lang.trial_days'); ?>
                            </li>
                        <?php endif; ?>


                    </ul>

                    <input type="hidden" id="package_price" value=" <?php echo e($package->price, false); ?> ">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="">Select Month</label>
                                <select name="month_count" id="month_count" class="form-control">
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
                                    <option value="12">12 Months</option>
                                </select>
                            </div>
                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="payable">Total Payable</label>
                                <input type="number" id="total_payable" readonly value="<?php echo e($package->price, false); ?>"
                                    class="form-control">
                            </div>
                        </div>

                    </div>

                    <ul class="list-group">
                        <?php $__currentLoopData = $gateways; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="list-group-item">
                                <b><?php echo app('translator')->get('superadmin::lang.pay_via', ['method' => $v]); ?></b>

                                <div class="row" id="paymentdiv_<?php echo e($k, false); ?>">
                                    <?php
                                        $view = 'superadmin::subscription.partials.pay_' . $k;
                                    ?>
                                    <?php if ($__env->exists($view)) echo $__env->make($view, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>


<?php $__env->stopSection(); ?>

<?php $__env->startPush('js'); ?>
    <script>

		$(document).ready(function(){
			calculate_total_payable();
			changeURL();
		})

        function calculate_total_payable() {
            var month = $('#month_count').val();
            var package_price = $('#package_price').val();
            var total_payable = month * package_price;
            $('#total_payable').val(total_payable);


        }
        $(document).on('change', '#month_count', function() {
            calculate_total_payable();
			changeURL();
        })
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make($layout, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/gloriousit/pharmacy.gloriousit.xyz/Modules/Superadmin/Providers/../Resources/views/subscription/pay.blade.php ENDPATH**/ ?>