<?php
    $price = 0;

    $active_package = \Modules\Superadmin\Entities\Subscription::active_subscription(auth()->user()->business_id);

    if ($active_package !== null) {
        $active_package = $active_package->where('subscription_status', 1)->first();
    }

    $newSetupFee = 0;
    $runningPackagePrice = 0;
?>

<form id="form_<?php echo e($k, false); ?>"
    action="<?php echo e(action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'initiateSSLComPayment'], [$package->id]), false); ?>"
    method="POST">

    <?php echo csrf_field(); ?>
    <input type="hidden" name="gateway" value="<?php echo e($k, false); ?>">
    <input type="hidden" value="<?php echo e($runningPackagePrice ?? 0, false); ?>">
    <input type="hidden" value="<?php echo e($newSetupFee ?? 0, false); ?>">
    <input type="hidden" id="ssl_calculated_package_price" value="<?php echo e($price ?? 0, false); ?>">
    <input type="hidden" id="ssl_month_count_value" name="ssl_month_count" value="1">
    <input type="hidden" id="ssl_total_payable_amount" name="ssl_total_package_price">

    <div class="gateway-display">
        <img src="<?php echo e(asset('images/gateways/sslcom.png'), false); ?>" alt="SSLCommerz" class="gateway-logo">
        
    </div>

    <button type="submit" class="btn" id="btn_<?php echo e($k, false); ?>" style="background-color: #295CAB !important; color: white; display: none;"> <i
            class="fas fa-handshake"></i> Pay with SSLCommerz (Bank/Card/Mobile Banking)</button>
</form>



<?php $__env->startPush('js'); ?>
    <script>
        function sslCom() {

            var price = $('#total_payable').val();
            var calculated_package_price = $('#ssl_calculated_package_price').val();


            var month_count = $('#month_count').val();

            var runningPackagePrice = "<?php echo e($runningPackagePrice, false); ?>";
            var newSetupFee = "<?php echo e($newSetupFee, false); ?>";
            var newPackagePrice = +newSetupFee + +$('#ssl_total_payable_amount').val();

            if (newSetupFee == 0) {
                price = +price + +calculated_package_price;
            } else {
                var price = newPackagePrice - runningPackagePrice;
            }

            $('#ssl_total_payable_amount').val(price);
        }
    </script>
<?php $__env->stopPush(); ?>
<?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/subscription/partials/pay_sslcom.blade.php ENDPATH**/ ?>