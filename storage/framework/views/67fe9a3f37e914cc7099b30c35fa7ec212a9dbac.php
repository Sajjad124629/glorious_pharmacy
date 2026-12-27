
<?php $__env->startSection('title', __('lang_v1.login')); ?>

<?php $__env->startSection('content'); ?>
    <style>
        .bg-color-g {
            padding: 50px;
            /* width: 38%; */
            border-radius: 5px;
            color: #0c0c0c;
            background: rgba(255, 255, 255, 0.55);
            /* box-shadow: 0 8px 32px 0 rgba(78, 78, 78, 0.37); */
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 10px 0px 0px 10px;
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .form-control {
            padding: 20px 15px;
            border-color: #e3f3fd;
            border-radius: 5px;
            background: #f7fcff;
        }

        .form-control-feedback {
            top: 4px;
        }

        .btn-login {
            padding: 10px 0px !important;
            border-radius: 5px !important;
            background-color: #179d50;
            color: white;
            border: #2ecc71;
        }

        .btn-login:hover {
            background-color: #2ecc71;
        }

        .btn-login:active {
            background-color: #2ecc71 !important;
        }

        .right-col-content {
            z-index: 1;
            padding-top: 6% !important;
        }

        @media screen and (min-width: 991px) {
            .login-card {
                display: flex;
            }

            .login-image {
                background-image: url('<?php echo e(asset('uploads/contact-bg.jpg'), false); ?>');
                background-repeat: no-repeat;
                background-size: cover;
                background-position-y: 90%;
                position: relative;
            }
        }
    </style>
    <div class="container-fluid" style="background-image: linear-gradient(313deg, #fbfbfb, #789183);  height: 100%">
        <div class="login-form col-md-12 col-xs-12 right-col-content">
            <div class="row login-card" style="border: 1px solid #a7a7a7;">
                <div class="col-md-6 col-lg-8 login-image">
                    <div style="position: absolute; top: 35%; left: 2%">
                        <h6 style="text-align: center; font-family: inherit !important; color: #fff;">Welcome to
                        </h6>
                        <h2
                            style="text-align: center; font-weight: 700; font-family: inherit !important; color: #fff; font-size: 32px;">
                            Pharmacy Software</h2>
                        <h6 style="text-align: center; font-family: inherit !important; color: #fff;">The smart way to manage your pharmacy.
                        </h6>
                    </div>

                </div>

                

                <div class="col-md-12 col-lg-4 bg-color-g">
                    
                    <div style="margin-bottom: 10px;">
                        <img src="<?php echo e(asset('uploads/logo.png'), false); ?>" alt="" width="100%">
                    </div>
                    <form method="POST" action="<?php echo e(route('login'), false); ?>" id="login-form">
                        <?php echo e(csrf_field(), false); ?>

                        <div class="form-group has-feedback <?php echo e($errors->has('username') ? ' has-error' : '', false); ?>">
                            <?php
                                $username = old('username');
                                $password = null;
                                if (config('app.env') == 'demo') {
                                    $username = 'admin';
                                    $password = '123456';
                                
                                    $demo_types = [
                                        'all_in_one' => 'admin',
                                        'super_market' => 'admin',
                                        'pharmacy' => 'admin-pharmacy',
                                        'electronics' => 'admin-electronics',
                                        'services' => 'admin-services',
                                        'restaurant' => 'admin-restaurant',
                                        'superadmin' => 'superadmin',
                                        'woocommerce' => 'woocommerce_user',
                                        'essentials' => 'admin-essentials',
                                        'manufacturing' => 'manufacturer-demo',
                                    ];
                                
                                    if (!empty($_GET['demo_type']) && array_key_exists($_GET['demo_type'], $demo_types)) {
                                        $username = $demo_types[$_GET['demo_type']];
                                    }
                                }
                            ?>
                            <input id="username" type="text" class="form-control" name="username"
                                value="" required autofocus placeholder="<?php echo app('translator')->get('lang_v1.username'); ?>">
                            <span class="fa fa-user form-control-feedback"></span>
                            <?php if($errors->has('username')): ?>
                                <span class="help-block">
                                    <strong><?php echo e($errors->first('username'), false); ?></strong>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group has-feedback <?php echo e($errors->has('password') ? ' has-error' : '', false); ?>">
                            <input id="password" type="password" class="form-control" name="password"
                                value="" required placeholder="<?php echo app('translator')->get('lang_v1.password'); ?>">
                            <span class="glyphicon glyphicon-lock form-control-feedback"></span>
                            <?php if($errors->has('password')): ?>
                                <span class="help-block">
                                    <strong><?php echo e($errors->first('password'), false); ?></strong>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <div class="checkbox icheck">
                                <label>
                                    <input type="checkbox" name="remember" <?php echo e(old('remember') ? 'checked' : '', false); ?>

                                        style="border-radius: 10px">
                                    <?php echo app('translator')->get('lang_v1.remember_me'); ?>
                                </label>
                            </div>
                        </div>
                        <br>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-block btn-login"><?php echo app('translator')->get('lang_v1.login'); ?></button>

                        </div>
                        <div class="from-group">  
                            <?php if(config('app.env') != 'demo'): ?>
                            <a href="<?php echo e(url('business/register'), false); ?>" class="pull-right">Don't have an account? Register</a>
                                
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>


            <div class="row" style="text-align: center">
                <br>
             
                    <p style="padding-left: 35px; color:black"> <i class="fas fa-globe"></i> Software Developed By <a target="_blank"
                            href="https://www.gloriousit.com/">www.gloriousit.com</a>&nbsp; <i class="fas fa-phone-alt"></i>
                        Hotline: +88017 2472 1000</p>
              
            </div>
        </div>



        <?php if(config('app.env') == 'demo'): ?>
            <div class="col-md-12 col-xs-12" style="padding-bottom: 30px;">
                <?php $__env->startComponent('components.widget', [
                    'class' => 'box-primary',
                    'header' =>
                        '<h4 class="text-center">Demo Shops <small><i> Demos are for example purpose only, this application <u>can be used in many other similar businesses.</u></i></small></h4>',
                ]); ?>
                    <a href="?demo_type=all_in_one" class="btn btn-app bg-olive demo-login" data-toggle="tooltip"
                        title="Showcases all feature available in the application."
                        data-admin="<?php echo e($demo_types['all_in_one'], false); ?>">
                        <i class="fas fa-star"></i> All In One</a>

                    <a href="?demo_type=pharmacy" class="btn bg-maroon btn-app demo-login" data-toggle="tooltip"
                        title="Shops with products having expiry dates." data-admin="<?php echo e($demo_types['pharmacy'], false); ?>"><i
                            class="fas fa-medkit"></i>Pharmacy</a>

                    <a href="?demo_type=services" class="btn bg-orange btn-app demo-login" data-toggle="tooltip"
                        title="For all service providers like Web Development, Restaurants, Repairing, Plumber, Salons, Beauty Parlors etc."
                        data-admin="<?php echo e($demo_types['services'], false); ?>"><i class="fas fa-wrench"></i>Multi-Service Center</a>

                    <a href="?demo_type=electronics" class="btn bg-purple btn-app demo-login" data-toggle="tooltip"
                        title="Products having IMEI or Serial number code." data-admin="<?php echo e($demo_types['electronics'], false); ?>"><i
                            class="fas fa-laptop"></i>Electronics & Mobile Shop</a>

                    <a href="?demo_type=super_market" class="btn bg-navy btn-app demo-login" data-toggle="tooltip"
                        title="Super market & Similar kind of shops." data-admin="<?php echo e($demo_types['super_market'], false); ?>"><i
                            class="fas fa-shopping-cart"></i> Super Market</a>

                    <a href="?demo_type=restaurant" class="btn bg-red btn-app demo-login" data-toggle="tooltip"
                        title="Restaurants, Salons and other similar kind of shops."
                        data-admin="<?php echo e($demo_types['restaurant'], false); ?>"><i class="fas fa-utensils"></i> Restaurant</a>
                    <hr>

                    <i class="icon fas fa-plug"></i> Premium optional modules:<br><br>

                    <a href="?demo_type=superadmin" class="btn bg-red-active btn-app demo-login" data-toggle="tooltip"
                        title="SaaS & Superadmin extension Demo" data-admin="<?php echo e($demo_types['superadmin'], false); ?>"><i
                            class="fas fa-university"></i> SaaS / Superadmin</a>

                    <a href="?demo_type=woocommerce" class="btn bg-woocommerce btn-app demo-login" data-toggle="tooltip"
                        title="WooCommerce demo user - Open web shop in minutes!!" style="color:white !important"
                        data-admin="<?php echo e($demo_types['woocommerce'], false); ?>"> <i class="fab fa-wordpress"></i> WooCommerce</a>

                    <a href="?demo_type=essentials" class="btn bg-navy btn-app demo-login" data-toggle="tooltip"
                        title="Essentials & HRM (human resource management) Module Demo" style="color:white !important"
                        data-admin="<?php echo e($demo_types['essentials'], false); ?>">
                        <i class="fas fa-check-circle"></i>
                        Essentials & HRM</a>

                    <a href="?demo_type=manufacturing" class="btn bg-orange btn-app demo-login" data-toggle="tooltip"
                        title="Manufacturing module demo" style="color:white !important"
                        data-admin="<?php echo e($demo_types['manufacturing'], false); ?>">
                        <i class="fas fa-industry"></i>
                        Manufacturing Module</a>

                    <a href="?demo_type=superadmin" class="btn bg-maroon btn-app demo-login" data-toggle="tooltip"
                        title="Project module demo" style="color:white !important"
                        data-admin="<?php echo e($demo_types['superadmin'], false); ?>">
                        <i class="fas fa-project-diagram"></i>
                        Project Module</a>

                    <a href="?demo_type=services" class="btn btn-app demo-login" data-toggle="tooltip"
                        title="Advance repair module demo" style="color:white !important; background-color: #bc8f8f"
                        data-admin="<?php echo e($demo_types['services'], false); ?>">
                        <i class="fas fa-wrench"></i>
                        Advance Repair Module</a>

                    <a href="<?php echo e(url('docs'), false); ?>" target="_blank" class="btn btn-app" data-toggle="tooltip"
                        title="Advance repair module demo" style="color:white !important; background-color: #2dce89">
                        <i class="fas fa-network-wired"></i>
                        Connector Module / API Documentation</a>
                <?php echo $__env->renderComponent(); ?>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('javascript'); ?>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#change_lang').change(function() {
                window.location = "<?php echo e(route('login'), false); ?>?lang=" + $(this).val();
            });

            $('a.demo-login').click(function(e) {
                e.preventDefault();
                $('#username').val($(this).data('admin'));
                $('#password').val("<?php echo e($password, false); ?>");
                $('form#login-form').submit();
            });
        })
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth_login', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/auth/login.blade.php ENDPATH**/ ?>