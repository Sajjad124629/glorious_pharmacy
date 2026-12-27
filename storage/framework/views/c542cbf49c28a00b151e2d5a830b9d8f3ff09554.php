<?php
    $price = 0;

    $active_package = \Modules\Superadmin\Entities\Subscription::active_subscription(auth()->user()->business_id);

    if ($active_package !== null) {
        $active_package = $active_package->where('subscription_status', 1)->first();
    }

    $newSetupFee = 0;
    $runningPackagePrice = 0;
?>


<input type="hidden" name="gateway" value="<?php echo e($k, false); ?>">
<input type="hidden" id="month_count_value" name="month_count" value="1">
<input type="hidden" id="total_payable_amount" name="total_package_price">
<input type="hidden" id="calculated_package_price" value="<?php echo e($price ?? 0, false); ?>">

<a class="gateway-display" id="btn_bkash" href="#">
    <img src="<?php echo e(asset('images/gateways/bkash.png'), false); ?>" alt="bKash" class="gateway-logo">
    
</a>




<?php $__env->startPush('js'); ?>
    <script>
        function changeURL() {
            var package_name = "<?php echo e($package->name, false); ?>";
            var package_id = "<?php echo e($package->id, false); ?>";
            var user_name = "<?php echo e($userName, false); ?>";
            var user_id = "<?php echo e($userId, false); ?>";
            var website_url = "<?php echo e(URL::to('/'), false); ?>";

            var price = $('#total_payable').val();
            var calculated_package_price = $('#calculated_package_price').val();

            $('#total_payable_amount').val(price);
            var month_count = $('#month_count').val();

            var runningPackagePrice = "<?php echo e($runningPackagePrice, false); ?>";
            var newSetupFee = "<?php echo e($newSetupFee, false); ?>";
            var newPackagePrice = +newSetupFee + +$('#total_payable_amount').val();

            if (+newSetupFee === 0) {
                price = +price + +calculated_package_price;
            } else {
                price = newPackagePrice - runningPackagePrice;
            }

            const returnTo = encodeURIComponent(website_url + '/api/subscribe/subscribecreate');

            const url =
                'https://bkash.sumondutta.com/bkash/payment' +
                '?packageId=' + encodeURIComponent(package_id) +
                '&packageName=' + encodeURIComponent(package_name) +
                '&price=' + encodeURIComponent(price) +
                '&userName=' + encodeURIComponent(user_name) +
                '&id=' + encodeURIComponent(user_id) +
                '&monthCount=' + encodeURIComponent(month_count) +
                '&from=pharmacy' +
                '&businessName=' + encodeURIComponent(<?php echo json_encode((string) session('business.name')); ?>) +
                '&return_to=' + returnTo;

            $('#btn_bkash').attr('href', url);
        }
    </script>
<?php $__env->stopPush(); ?>
<?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/subscription/partials/pay_bkash.blade.php ENDPATH**/ ?>