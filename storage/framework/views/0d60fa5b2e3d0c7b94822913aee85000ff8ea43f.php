
<?php
    $heading = !empty($module_category_data['heading']) ? $module_category_data['heading'] : __('category.categories');
    $navbar = !empty($module_category_data['navbar']) ? $module_category_data['navbar'] : null;
?>
<?php $__env->startSection('title', $heading); ?>

<?php $__env->startSection('content'); ?>
    <?php if(!empty($navbar)): ?>
        <?php echo $__env->make($navbar, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>


    <style>
        .cat_tree,
        .cat_tree ul {
            margin: 0;
            padding: 0;
            list-style: none
        }

        .cat_tree ul {
            margin-left: 1em;
            position: relative
        }

        .cat_tree ul ul {
            margin-left: .5em
        }

        .cat_tree ul:before {
            content: "";
            display: block;
            width: 0;
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            border-left: 1px solid
        }

        .cat_tree li {
            margin: 0;
            padding: 0 1em;
            line-height: 2em;
            position: relative
        }

        .cat_tree ul li:before {
            content: "";
            display: block;
            width: 10px;
            height: 0;
            border-top: 1px solid;
            margin-top: -1px;
            position: absolute;
            top: 1em;
            left: 0
        }

        .cat_tree ul li:last-child:before {
            background: #fff;
            height: auto;
            top: 1em;
            bottom: 0
        }

        .indicator {
            margin-right: 5px;
        }

        .cat_tree li a {
            text-decoration: none;
            color: #369;
        }

        /* .cat_tree li button,
                                    .cat_tree li button:active,
                                    .cat_tree li button:focus {
                                        text-decoration: none;
                                        color: #369;
                                        border: none;
                                        background: transparent;
                                        margin: 0px 0px 0px 0px;
                                        padding: 0px 0px 0px 0px;
                                        outline: 0;
                                    } */
    </style>



    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1><?php echo e($heading, false); ?>

            <small>
                <?php echo e($module_category_data['sub_heading'] ?? __('category.manage_your_categories'), false); ?>

            </small>
            <?php if(isset($module_category_data['heading_tooltip'])): ?>
                <?php
                if(session('business.enable_tooltip')){
                    echo '<i class="fa fa-info-circle text-info hover-q no-print " aria-hidden="true" 
                    data-container="body" data-toggle="popover" data-placement="auto bottom" 
                    data-content="' . $module_category_data['heading_tooltip'] . '" data-html="true" data-trigger="hover"></i>';
                }
                ?>
            <?php endif; ?>
        </h1>
        <!-- <ol class="breadcrumb">
                                                    <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
                                                    <li class="active">Here</li>
                                                </ol> -->
    </section>

    <!-- Main content -->
    <section class="content">
        <?php
            $cat_code_enabled = isset($module_category_data['enable_taxonomy_code']) && !$module_category_data['enable_taxonomy_code'] ? false : true;
        ?>
        <input type="hidden" id="category_type" value="<?php echo e(request()->get('type'), false); ?>">
        <?php $__env->startComponent('components.widget', ['class' => 'box-solid']); ?>
            <?php $__env->slot('tool'); ?>
                <div class="box-tools">
                    <button type="button" class="btn btn-block btn-primary btn-modal"
                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'create']), false); ?>?type=<?php echo e(request()->get('type'), false); ?>"
                        data-container=".category_modal">
                        <i class="fa fa-plus"></i> <?php echo app('translator')->get('messages.add'); ?></button>
                </div>
            <?php $__env->endSlot(); ?>

            <div class="row category_section">
                <div class="col-md-6">
                    <h3>Category List</h3>
                    <ul id="cat_list">
                        <?php $__currentLoopData = $all_categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>

                                <img src="<?php echo e(asset('images/f.png'), false); ?>" alt="" width="18" height="18">

                                <?php echo e($category->name, false); ?> (<?php echo e($category->sub_categories->count(), false); ?>)

                                <span>
                                    <button
                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'edit'], [$category->id]), false); ?>?type=<?php echo e($category->category_type, false); ?>"
                                        class="btn btn-xs edit_category_button">
                                        <i class="glyphicon glyphicon-edit"></i>
                                    </button>

                                    <button
                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'destroy'], [$category->id]), false); ?>"
                                        class="btn btn-xs delete_category_button"><i
                                            class="glyphicon glyphicon-trash"></i></button>
                                </span>

                                <?php if(count($category->sub_categories)): ?>
                                    <ul>
                                        <?php $__currentLoopData = $category->sub_categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <li>

                                                <img src="<?php echo e(asset('images/f.png'), false); ?>" alt="" width="18"
                                                    height="18">

                                                <?php echo e($sub->name, false); ?> (<?php echo e($sub->sub_categories->count(), false); ?>)

                                                <span>
                                                    <button
                                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'edit'], [$sub->id]), false); ?>?type=<?php echo e($sub->category_type, false); ?>"
                                                        class="btn btn-xs edit_category_button">
                                                        <i class="glyphicon glyphicon-edit"></i>
                                                    </button>

                                                    <button
                                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'destroy'], [$sub->id]), false); ?>"
                                                        class="btn btn-xs delete_category_button"><i
                                                            class="glyphicon glyphicon-trash"></i></button>
                                                </span>

                                                <?php if(count($sub->sub_categories)): ?>
                                                    <ul>
                                                        <?php $__currentLoopData = $sub->sub_categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                            <li>

                                                                <?php echo e($child->name, false); ?>

                                                                <span>
                                                                    <button
                                                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'edit'], [$child->id]), false); ?>?type=<?php echo e($child->category_type, false); ?>"
                                                                        class="btn btn-xs edit_category_button">
                                                                        <i class="glyphicon glyphicon-edit"></i>
                                                                    </button>
                                                                    <button
                                                                        data-href="<?php echo e(action([\App\Http\Controllers\TaxonomyController::class, 'destroy'], [$child->id]), false); ?>"
                                                                        class="btn btn-xs delete_category_button"><i
                                                                            class="glyphicon glyphicon-trash"></i></button>
                                                                </span>

                                                            </li>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>

            </div>
        <?php echo $__env->renderComponent(); ?>
        <div class="modal fade category_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>
    </section>
    <!-- /.content -->
<?php $__env->stopSection(); ?>
<?php $__env->startSection('javascript'); ?>
    <?php if ($__env->exists('taxonomy.taxonomies_js')) echo $__env->make('taxonomy.taxonomies_js', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <script>
        $.fn.extend({
            cat_treed: function(o) {

                var openedClass = '';
                var closedClass = '';

                if (typeof o != 'undefined') {
                    if (typeof o.openedClass != 'undefined') {
                        openedClass = o.openedClass;
                    }
                    if (typeof o.closedClass != 'undefined') {
                        closedClass = o.closedClass;
                    }
                };

                /* initialize each of the top levels */
                var cat_tree = $(this);
                cat_tree.addClass("cat_tree");
                cat_tree.find('li').has("ul").each(function() {
                    var branch = $(this);
                    branch.prepend("");
                    branch.addClass('branch');
                    branch.on('click', function(e) {
                        if (this == e.target) {
                            var icon = $(this).children('i:first');
                            icon.toggleClass(openedClass);
                            $(this).children().children().toggle();
                        }
                    })
                    branch.children().children().toggle();
                });
                /* fire event from the dynamically added icon */
                cat_tree.find('.branch .indicator').each(function() {
                    $(this).on('click', function() {
                        $(this).closest('li').click();
                    });
                });
                /* fire event to open branch if the li contains an anchor instead of text */
                cat_tree.find('.branch>a').each(function() {
                    $(this).on('click', function(e) {
                        $(this).closest('li').click();
                        e.preventDefault();
                    });
                });
                /* fire event to open branch if the li contains a button instead of text */
                cat_tree.find('.branch>button').each(function() {
                    $(this).on('click', function(e) {
                        $(this).closest('li').click();
                        e.preventDefault();
                    });
                });
            }
        });
        /* Initialization of cat_treeviews */
        $('#cat_list').cat_treed();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/taxonomy/index.blade.php ENDPATH**/ ?>