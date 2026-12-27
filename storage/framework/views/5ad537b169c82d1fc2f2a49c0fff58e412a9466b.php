
<?php $__env->startSection('title', __('lang_v1.register')); ?>

<?php $__env->startSection('content'); ?>
    <div class="container-fluid" style="background-image: linear-gradient(313deg, #fbfbfb, #789183);"> 
        <div class="login-form col-md-12 col-xs-12 right-col-content-register">
               <div class="row">
                <div class="col-md-6 text-white" style="font-size: 25px; font-weight: 900;">Hotline: +88017 2472 1000</div>
                <div class="col-md-6 text-white text-right" style="font-size: 25px; font-weight: 900;">Sales: +88017 5956 8080</div>
               </div>
               
            
            <p class="form-header text-white"><?php echo app('translator')->get('business.register_and_get_started_in_minutes'); ?></p>
            <?php echo Form::open([
                'url' => route('business.postRegister'),
                'method' => 'post',
                'id' => 'business_register_form',
                'files' => true,
            ]); ?>

            <?php echo $__env->make('business.partials.register_form', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php echo Form::hidden('package_id', $package_id); ?>

            <?php echo Form::close(); ?>

        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('javascript'); ?>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#change_lang').change(function() {
                window.location = "<?php echo e(route('business.getRegister'), false); ?>?lang=" + $(this).val();
            });
        })
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth_login', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/business/register.blade.php ENDPATH**/ ?>