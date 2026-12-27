
<?php $__env->startSection('title', 'SMS Group List'); ?>
<?php $__env->startSection('content'); ?>
    <section class="content-header">
        <h1><?php echo e(__('SMS Group List'), false); ?> </h1>
    </section>
    <section class="content">
        <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>
            <div class="row">
                <div class="col-md-12">
                    <div class="card-box mt-4">
                        <div class="d-flex justify-content-between mb-4">
                            <h4 class="">SMS Group List</h4>
                            <button onclick="window.location.href='<?php echo e(route('groups.listing'), false); ?>'" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus"></i> Create New Group
                            </button>
                        </div>
                        <table class="table table-bordered table-responsive mt-4" id="data-table">
                            <thead class="theme-primary text-white">
                                <tr>
                                    <th style="width: 5%">Sl</th>
                                    <th style="width: 20%">Group Name</th>
                                    <th style="width: 45%">Contact Number</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $groupListings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($loop->iteration, false); ?></td>
                                        <td><?php echo e($groupInfo->group_name, false); ?></td>
                                        <td>
                                            <?php $__currentLoopData = $groupInfo->GroupContact; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contact): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <div class="contact-item">
                                                    <span class="contact-number"><?php echo e($contact->mobile_number, false); ?></span>
                                                </div>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </td>

                                        <td>
                                            <div class="btn-group">
                                                <button type="button"
                                                    onclick="window.location.href='<?php echo e(route('groups.edit', $groupInfo->id), false); ?>'"
                                                    class="btn btn-success btn-sm">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <a href="#" class="btn btn-danger btn-sm"
                                                    onclick="event.preventDefault(); document.getElementById('delete-<?php echo e($groupInfo->id, false); ?>').submit();">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                                <form id="delete-<?php echo e($groupInfo->id, false); ?>"
                                                    action="<?php echo e(route('groups.destroy', $groupInfo->id), false); ?>" method="POST"
                                                    class="d-none">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php echo $__env->renderComponent(); ?>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/message/groupSms.blade.php ENDPATH**/ ?>