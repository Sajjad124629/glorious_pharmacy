

<?php $__env->startSection('title', 'Edit Template'); ?>

<?php $__env->startSection('content'); ?>
    <section class="content-header">
        <h1>Edit Template</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="card-box">
                    <form action="<?php echo e(route('templates.update', $template->id), false); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>

                        <div class="form-group">
                            <label for="title_template">Title:</label>
                            <input type="text" id="title_template" name="title_template" class="form-control" value="<?php echo e($template->title_template, false); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="template_message">Message:</label>
                            <textarea id="template_message" name="template_message" class="form-control" rows="5" required><?php echo e($template->template_message, false); ?></textarea>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Update Template</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/message/templateEdit.blade.php ENDPATH**/ ?>