<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="icon" href="uploads/Glorious_IT_famicom_logo_.png" type="image/png" sizes="16x16">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?php echo e(csrf_token(), false); ?>">

    <title><?php echo $__env->yieldContent('title'); ?> - <?php echo e(config('app.name', 'POS'), false); ?></title>

    <?php echo $__env->make('layouts.partials.css', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <style>
        .service_link {
            text-decoration: none;
            cursor: pointer;
            z-index: 10;
            position: absolute;
            top: 20px;
            left: 10%;
            color: 004d7a;
            font-weight: 500;
            transition: 2ms
        }

        .service_link:hover {
            color: #2ecc71;
        }

        .service_link:active {
            color: #2ecc71 !important;
        }
        
        body, html{
            height: 100% !important;
        }
    </style>
    <?php echo $__env->yieldPushContent('css'); ?>
</head>

<body>

    <?php $request = app('Illuminate\Http\Request'); ?>
    <?php if(session('status')): ?>
        <input type="hidden" id="status_span" data-status="<?php echo e(session('status.success'), false); ?>"
            data-msg="<?php echo e(session('status.msg'), false); ?>">
    <?php endif; ?>

    
        

        
        <?php echo $__env->yieldContent('content'); ?>

    


    <?php echo $__env->make('layouts.partials.javascripts', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <!-- Scripts -->
    <script src="<?php echo e(asset('js/login.js?v=' . $asset_v), false); ?>"></script>

    <?php echo $__env->yieldContent('javascript'); ?>

    <script type="text/javascript">
        $(document).ready(function() {
            $('.select2_register').select2();

            $('input').iCheck({
                checkboxClass: 'icheckbox_square-blue',
                radioClass: 'iradio_square-blue',
                increaseArea: '20%' // optional
            });
        });
    </script>
</body>

</html>
<?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/layouts/auth_login.blade.php ENDPATH**/ ?>