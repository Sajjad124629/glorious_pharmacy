<?php $request = app('Illuminate\Http\Request'); ?>
<!-- Main Header -->
<header class="main-header no-print">
    <a href="<?php echo e(route('home'), false); ?>" class="logo">
        <span class="logo-lg"><?php echo e(Session::get('business.name'), false); ?> <i class="fa fa-circle text-success"
                id="online_indicator"></i></span>
    </a>

    <!-- Header Navbar -->
    <nav class="navbar navbar-static-top" role="navigation">
        <!-- Sidebar toggle button-->
        <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            &#9776;
            <span class="sr-only">Toggle navigation</span>
        </a>

        <?php if(Module::has('Superadmin')): ?>
            <?php if ($__env->exists('superadmin::layouts.partials.active_subscription')) echo $__env->make('superadmin::layouts.partials.active_subscription', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endif; ?>


        <!-- Navbar Right Menu -->
        <div class="navbar-custom-menu">

            <?php if(Module::has('Essentials')): ?>
                <?php if ($__env->exists('essentials::layouts.partials.header_part')) echo $__env->make('essentials::layouts.partials.header_part', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php endif; ?>

            <div class="btn-group">
                
                <ul class="dropdown-menu">
                    <?php if(config('app.env') != 'demo'): ?>
                        <li><a href="<?php echo e(route('calendar'), false); ?>">
                                <i class="fas fa-calendar-alt" aria-hidden="true"></i> <?php echo app('translator')->get('lang_v1.calendar'); ?>
                            </a></li>
                    <?php endif; ?>
                    <?php if(Module::has('Essentials')): ?>
                        <li><a href="#" class="btn-modal"
                                data-href="<?php echo e(action('\Modules\Essentials\Http\Controllers\ToDoController@create'), false); ?>"
                                data-container="#task_modal">
                                <i class="fas fa-clipboard-check" aria-hidden="true"></i> <?php echo app('translator')->get('essentials::lang.add_to_do'); ?>
                            </a></li>
                    <?php endif; ?>
                    <!-- Help Button -->
                    <?php if(auth()->user()->hasRole('Admin#' . auth()->user()->business_id)): ?>
                        <li><a id="start_tour" href="#">
                                <i class="fas fa-question-circle" aria-hidden="true"></i> <?php echo app('translator')->get('lang_v1.application_tour'); ?>
                            </a></li>
                    <?php endif; ?>
                </ul>
            </div>
            

            <?php if($request->segment(1) == 'pos'): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_cash_register')): ?>
                    <button type="button" id="register_details" title="<?php echo e(__('cash_register.register_details'), false); ?>"
                        data-toggle="tooltip" data-placement="bottom"
                        class="btn btn-success   pull-left m-8 btn-sm mt-10 btn-modal"
                        data-container=".register_details_modal"
                        data-href="<?php echo e(action([\App\Http\Controllers\CashRegisterController::class, 'getRegisterDetails']), false); ?>">
                        <strong><i class="fa fa-briefcase fa-lg" aria-hidden="true"></i></strong>
                    </button>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('close_cash_register')): ?>
                    <button type="button" id="close_register" title="<?php echo e(__('cash_register.close_register'), false); ?>"
                        data-toggle="tooltip" data-placement="bottom"
                        class="btn btn-danger   pull-left m-8 btn-sm mt-10 btn-modal" data-container=".close_register_modal"
                        data-href="<?php echo e(action([\App\Http\Controllers\CashRegisterController::class, 'getCloseRegister']), false); ?>">
                        <strong><i class="fa fa-window-close fa-lg"></i></strong>
                    </button>
                <?php endif; ?>
            <?php endif; ?>

            <?php
                $package_id = 0;
                $active_subscription = \Modules\Superadmin\Entities\Subscription::subscription_wise_active_subscription_(
                    auth()->user()->business_id,
                );
                // dd(auth()->user()->business_id);
                if (!empty($active_subscription)) {
                    $package_id = $active_subscription->package_id;
                }

            ?>
            <?php if($package_id != 0): ?>
                <a style="font-size: 16px; background-color: #e2136e; border:1px solid #fff; margin-right: 5px;"
                    href="<?php echo e(action('\Modules\Superadmin\Http\Controllers\SubscriptionController@pay', [$package_id]), false); ?>"
                    title="Pay Bill" data-toggle="tooltip" data-placement="bottom"
                    class="btn pull-left btn-sm mt-18 btn-success">
                    <strong><i class="ion ion-cash"></i>&nbsp; Pay Bill </strong>
                </a>
            <?php endif; ?>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('purchase.create')): ?>
                <a style="font-size: 16px; background-color: #8BC34A; margin-right: 5px;"
                    href="<?php echo e(action([\App\Http\Controllers\PurchaseController::class, 'create']), false); ?>" title="<?php echo app('translator')->get('purchase.add_purchase'); ?>" data-toggle="tooltip"
                    data-placement="bottom" class="btn pull-left btn-sm mt-18 btn-success">
                    <strong><i class="fa fa-shopping-bag"></i> &nbsp; PURCHASE</strong>
                </a>
            <?php endif; ?>

            <?php if(in_array('pos_sale', $enabled_modules)): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('sell.create')): ?>
                    <a style="font-size: 16px;
    background-color: #FF9800;
    margin-right: 5px;"
                        href="<?php echo e(action([\App\Http\Controllers\SellPosController::class, 'create']), false); ?>"
                        title="<?php echo app('translator')->get('sale.pos_sale'); ?>" data-toggle="tooltip" data-placement="bottom"
                        class="btn pull-left btn-sm mt-18 btn-success">
                        <strong><i class="fa fa-shopping-cart"></i> &nbsp; SALE</strong>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if(Module::has('Repair')): ?>
                <?php if ($__env->exists('repair::layouts.partials.header')) echo $__env->make('repair::layouts.partials.header', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php endif; ?>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('profit_loss_report.view')): ?>
                <button type="button" id="view_todays_profit" title="<?php echo e(__('home.todays_profit'), false); ?>" data-toggle="tooltip"
                    data-placement="bottom" class="btn pull-left btn-sm mt-18 btn-success">
                    <strong><i class="fas fa-dollar-sign fa-lg"></i> &nbsp; PROFIT</strong>
                </button>
            <?php endif; ?>

            <a href="#!" title="<?php echo e(__('Birth day list'), false); ?>" data-toggle="tooltip" data-placement="bottom"
                class="btn pull-left btn-sm mt-18 btn-success">
                <strong><i class="fa fa-gift"></i> &nbsp; <?php echo e(__('Birth Day'), false); ?>

                    0</strong>
            </a>

            <?php

                $config_languages = config('constants.langs');
                $languages = [];
                foreach ($config_languages as $key => $value) {
                    $languages[$key] = $value['full_name'];
                }
            ?>

            <?php echo Form::open([
                'url' => action([\App\Http\Controllers\UserController::class, 'updateLanguage']),
                'method' => 'post',
                'id' => 'update_lang_form',
            ]); ?>


            <?php echo Form::select('lang_select', $languages, request()->session()->get('user.language'), [
                'id' => 'lang_select',
                'style' => 'border: none; padding:5px 7px; border-radius:3px; margin-left:4px; background:#8BC34A; color:white;',
            ]); ?>


            <?php echo Form::close(); ?>


            

            <ul class="nav navbar-nav">
                <?php echo $__env->make('layouts.partials.header-notifications', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <!-- Offline Sync Cloud Status -->
                <li>
                    <a href="#" class="offline-cloud-indicator is-online" data-toggle="tooltip" data-placement="bottom" title="Online • All sales synced">
                        <i class="fas fa-cloud cloud-status-icon"></i>
                        <span class="offline-pending-badge hide">0</span>
                    </a>
                </li>
                <!-- User Account Menu -->
                <li class="dropdown user user-menu">
                    <!-- Menu Toggle Button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <!-- The user image in the navbar-->
                        <?php
                            $profile_photo = auth()->user()->media;
                        ?>
                        <?php if(!empty($profile_photo)): ?>
                            <img src="<?php echo e($profile_photo->display_url, false); ?>" class="user-image" alt="User Image">
                        <?php else: ?>
                            <img src="<?php echo e(asset('uploads/business_logos/' . Session::get('business.logo')), false); ?>"
                                class="user-image" alt="Logo">
                        <?php endif; ?>
                        <!-- hidden-xs hides the username on small devices so only the image appears. -->
                        
                    </a>
                    <ul class="dropdown-menu navbar-logout-menu">
                        <li class="treeview"><a
                                href="<?php echo e(action([\App\Http\Controllers\UserController::class, 'getProfile']), false); ?>"
                                class="dropdown-item has-icon">
                                <i class="fas fa-user"></i> <?php echo app('translator')->get('lang_v1.profile'); ?>
                            </a>
                        </li>
                        <li class="treeview"><a
                                href="<?php echo e(action([\App\Http\Controllers\Auth\LoginController::class, 'logout']), false); ?>"
                                class="dropdown-item has-icon">
                                <i class="fas fa-sign-out-alt"></i> <?php echo app('translator')->get('lang_v1.sign_out'); ?>
                            </a>
                        </li>
                    </ul>
                </li>
                <!-- Control Sidebar Toggle Button -->
            </ul>
        </div>
    </nav>
</header>
<?php /**PATH /mnt/codeMaterial/gloriousIt/project/pharmacy/resources/views/layouts/partials/header.blade.php ENDPATH**/ ?>