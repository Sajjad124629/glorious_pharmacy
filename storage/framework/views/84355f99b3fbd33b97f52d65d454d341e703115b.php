

<?php $__env->startSection('title', 'Create New Group'); ?>

<?php $__env->startSection('content'); ?>
    <section class="content-header">
        <h1>Create New Group</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="card-box">
                    <form action="<?php echo e(route('groups.groupCreate'), false); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label for="group_name">Group Name:</label>
                            <input type="text" id="group_name" name="group_name" class="form-control" required>
                        </div>

                        <div id="contact_fields">
                            <div class="form-group contact-field">
                                <label for="group_contacts">Group Contact:</label>

                                <select name="group_contacts[]" class="form-control select2" multiple aria-placeholder="Select Contact">
                                    <?php $__currentLoopData = $contacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contact): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($contact->mobile, false); ?>"><?php echo e($contact->name, false); ?> -
                                            <?php echo e($contact->mobile, false); ?> [<?php echo e($contact->type, false); ?>]</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                </select>

                                
                            </div>
                        </div>

                        

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listener to the "Add Contact" button
            var addContactButton = document.getElementById('add_contact');
            addContactButton.addEventListener('click', addContactField);

            // Function to add a new contact input field
            function addContactField() {
                var contactFieldsContainer = document.getElementById('contact_fields');

                var contactField = document.createElement('div');
                contactField.classList.add('form-group', 'contact-field');

                var label = document.createElement('label');
                label.textContent = 'Group Contact:';
                contactField.appendChild(label);

                var input = document.createElement('input');
                input.type = 'text';
                input.name = 'group_contacts[]';
                input.classList.add('form-control');
                input.required = true;
                contactField.appendChild(input);

                contactFieldsContainer.appendChild(contactField);
            }
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/message/groupCreate.blade.php ENDPATH**/ ?>