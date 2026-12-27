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
                <div class="col-md-12">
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
                        <input type="hidden" id="interval" value="<?php echo e($package->interval, false); ?>">
                        <input type="hidden" id="interval_count" value="<?php echo e($package->interval_count, false); ?>">

                    </ul>

                    <input type="hidden" id="package_price" value=" <?php echo e($package->price, false); ?> ">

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
                                <input type="number" id="total_payable" readonly value="<?php echo e($package->price, false); ?>"
                                    class="form-control">
                            </div>
                        </div>
                        
                        
                    </div>

                    
                    <div style="text-align: center; margin-top: 20px; margin-bottom:10px;"><span style="font-size: 22px; color: green;">পেমেন্ট অপশন সিলেক্ট করুন</span></div>
                    <ul class="payment-gateway-list">
                        
                        <?php $__currentLoopData = $gateways; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($k == 'offline' && !auth()->user()->hasRole('Super Admin#1')): ?>
                                <?php continue; ?>
                            <?php endif; ?>
                            <?php
                                $view = 'superadmin::subscription.partials.pay_' . $k;
                            ?>
                            <li class="payment-gateway-item">
                                <div class="gateway-card"
                                    onclick="document.querySelector('#btn_<?php echo e($k, false); ?>').click();">
                                    <div class="gateway-content" id="paymentdiv_<?php echo e($k, false); ?>">
                                        <?php if ($__env->exists($view)) echo $__env->make($view, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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

<?php $__env->stopSection(); ?>

<?php $__env->startPush('js'); ?>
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make($layout, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/subscription/pay.blade.php ENDPATH**/ ?>