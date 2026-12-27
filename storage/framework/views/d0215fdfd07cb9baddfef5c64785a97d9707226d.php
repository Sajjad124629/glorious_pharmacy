<div class="col-md-12">
	<form action="<?php echo e(action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'], [$package->id]), false); ?>" method="POST">
	 	<?php echo e(csrf_field(), false); ?>

	 	<input type="hidden" name="gateway" value="<?php echo e($k, false); ?>">

	 	<?php
            $price = 0;

            if (auth()->user()->sub_status == 0) {
                if ($package->id == 2) {
                    $price += 4990;
                } elseif ($package->id == 3) {
                    $price += 4999;
                }elseif ($package->id == 4) {
                    $price += 4999;
                }elseif ($package->id == 5) {
                    $price += 14990;
                } else {
                    $price = 0;
                }
            }
        ?>

        <input type="hidden" id="calculated_package_price" value="<?php echo e($price, false); ?>">

        <button type="submit" class="btn btn-success"> <i class="fas fa-handshake"></i> <?php echo e($v, false); ?></button>
        <a id="bkash_payment_button" href="#"
            target="_blank" class="btn btn-info">Pay with bkash</a>
    </form>
    <p class="help-block"><?php echo app('translator')->get('superadmin::lang.offline_pay_helptext'); ?></p>
    <p class="help-block"><?php echo nl2br($offline_payment_details) ?? ''; ?></p>
</div>

<?php $__env->startPush('js'); ?>
    
<script>


    function changeURL(){
        var package_name = "<?php echo e($package->name, false); ?>";
        var package_id = "<?php echo e($package->id, false); ?>";
        var user_name = "<?php echo e($userName, false); ?>";
        var user_id = "<?php echo e($userId, false); ?>";
        var price = $('#total_payable').val();
        var calculated_package_price = $('#calculated_package_price').val();
        price = +price + +calculated_package_price;


        $('#bkash_payment_button').attr('href', 'https://bkash.sumondutta.com/bkash/payment?packageId='+package_id+'&packageName='+package_name+'&price='+price+'&userName='+user_name+'&id='+user_id+'&from=pharmacy');
    }
</script>

<?php $__env->stopPush(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/Modules/Superadmin/Providers/../Resources/views/subscription/partials/pay_offline.blade.php ENDPATH**/ ?>