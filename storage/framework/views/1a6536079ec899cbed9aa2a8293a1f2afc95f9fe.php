
<?php $__env->startSection('title', 'notifications'); ?>
<?php $__env->startSection('content'); ?>
    <style>
        textarea {
            resize: none;
        }

        textarea.ta10em {
            height: 10em;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sms-count {
            /* font-size: 16px; */
            color: #007bff;
            text-align: right;
        }
    </style>
    <section class="content-header">
        <div class="header-container">
            <h1><?php echo e(__('Send SMS'), false); ?></h1>
            <span class="sms-count">Available SMS: <?php echo e($sms_amount ?? 0, false); ?></span>
        </div>
        <?php if(session('success')): ?>
            <div id="success-alert" class="alert alert-success">
                <?php echo e(session('success'), false); ?>

            </div>
        <?php endif; ?>

        <?php if(session('fail')): ?>
            <div id="fail-alert" class="alert alert-danger">
                <?php echo e(session('fail'), false); ?>

            </div>
        <?php endif; ?>


    </section>
    <section class="content">

        <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>

            <div class="row">
                <div class="col-md-6">
                    <h4>Message Send</h4>

                    <form action="<?php echo e(route('sms.singleSMSSend'), false); ?>" method="post">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label>Mobile <span class="text-danger" id="spanhide"> *</span></label>
                            <select class="form-control user_type select2" multiple name="mobile_number[]" id="user_type"
                                required>
                                
                                <?php $__currentLoopData = $contacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contactInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($contactInfo->mobile, false); ?>">
                                        <?php echo e($contactInfo->name, false); ?>-<?php echo e($contactInfo->mobile, false); ?> (<?php echo e($contactInfo->type, false); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php $__errorArgs = ['mobile_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger"><?php echo e($message, false); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="form-group">
                            <label>Select form Template message (optional)</label>
                            <select class="form-control temp_message_id" name="temp_message_id" id="temp_message_id">
                                <option value=""><?php echo e(__('Select message'), false); ?></option>
                                <?php $__currentLoopData = $template; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $templateInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($templateInfo->id, false); ?>"><?php echo e($templateInfo->title_template, false); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Message <span class="text-danger">*</span></label><br>
                            <textarea rows="5" name="message" id="message" class="form-control templatesms" required
                                placeholder="Write message" autofocus></textarea>
                            <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger"><?php echo e($message, false); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="form-group">
                            <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>
                                <div class="row">
                                    <div class="col-md-12" style="min-height: 90px;">
                                        <div id="the-count" style="margin-top: 15px;">
                                            <span id="current" style="color: green;font-weight: bolder;">Character count :
                                                0</span><br>
                                            <span id="messages" style="color: red;font-weight: bolder;">SMS count : 0</span><br>
                                            <span id="remaining" style="color: green;font-weight: bolder;">Characters remaining :
                                                160</span>
                                        </div>
                                    </div>
                                </div>
                            <?php echo $__env->renderComponent(); ?>
                        </div>
                        <div class="form-group text-right">
                            <button type="submit" class="btn btn-primary">Send</button>
                        </div>
                    </form>
                </div>
                <div class="col-md-6">
                    <h4>Group Message Send</h4>
                    <form action="<?php echo e(route('sms.groupSMSSend'), false); ?>" method="post">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label>Select User Type<span class="text-danger" id="spanhide"> *</span></label>
                            <select class="form-control user_type" name="group_user_type" id="group_user_type" required>
                                <option value=""><?php echo e(__('Select'), false); ?></option>
                                <option value="all_customer"><?php echo e(__('all customer'), false); ?></option>
                                <option value="all_supplier"><?php echo e(__('all supplier'), false); ?></option>
                                <option value="due_customer"><?php echo e(__('Due customer'), false); ?></option>
                                
                                <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupsInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($groupsInfo->id, false); ?>"><?php echo e($groupsInfo->group_name, false); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <?php $__errorArgs = ['group_user_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger"><?php echo e($message, false); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="form-group">
                            <label>Select form Template message (optional)</label>
                            <select class="form-control temp_message_id_ggroup" name="temp_message_id_ggroup"
                                id="temp_message_id_ggroup">
                                <option value=""><?php echo e(__('Select message'), false); ?></option>
                                <?php $__currentLoopData = $template; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $templateInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($templateInfo->id, false); ?>"><?php echo e($templateInfo->title_template, false); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Message <span class="text-danger">* </span><span id="due_customer_tags"></span></label><br>
                            <textarea rows="5" name="groupmessage" id="groupmessage" class="form-control templategroupsms" required
                                placeholder="Write message" autofocus></textarea>

                            <?php $__errorArgs = ['groupmessage'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger"><?php echo e($message, false); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="form-group">
                            <?php $__env->startComponent('components.widget', ['class' => 'box-primary']); ?>
                                <div class="row">
                                    <div class="col-md-12" style="min-height: 90px;">
                                        <div id="group-the-count" style="margin-top: 15px;">
                                            <span id="groupcurrent" style="color: green;font-weight: bolder;">Character count :
                                                0</span><br>
                                            <span id="groupmessages" style="color: red;font-weight: bolder;">SMS count :
                                                0</span><br>
                                            <span id="groupremaining" style="color: green;font-weight: bolder;">Characters remaining
                                                :
                                                160</span>
                                        </div>
                                    </div>
                                </div>
                            <?php echo $__env->renderComponent(); ?>
                        </div>
                        <div class="form-group text-right">
                            <button type="submit" class="btn btn-primary">Send</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php echo $__env->renderComponent(); ?>
    </section>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('js'); ?>
    <?php $asset_v = env('APP_VERSION'); ?>
    <script src="<?php echo e(asset('js/phq_main.js?v=' . $asset_v), false); ?>"></script>
    <script>
        $(document).ready(function() {
            // $('textarea').on('keyup click', function() {
            //     var characterCount = $(this).val().length;
            //     $('#current').text('Character count : ' + characterCount);
            // });

            // $('.templategroupsms').on('keyup click', function() {
            //     var groupcharacterCount = $(this).val().length;
            //     $('#groupcurrent').text('Character count : ' + groupcharacterCount);
            // });

            $('#message').on('keyup click', function() {
                var props = $(this).val();
                calculatePartOfSMS(props);
            });

            $('#groupmessage').on('keyup click', function() {
                var props = $(this).val();
                calculatePartOfSMS(props, 'group');
            });

            $('#temp_message_id').on('change', function() {
                var tid = $(this).val();
                $.ajax({
                    type: "GET",
                    url: "<?php echo e(url('message/get-message-details'), false); ?>/" + tid,
                    data: {
                        'tid': tid
                    },
                    success: function(data) {
                        $('.templatesms').val(data.template_message);
                    }
                });
            });

            $('#temp_message_id_ggroup').on('change', function() {
                var tid = $(this).val();
                $.ajax({
                    type: "GET",
                    url: "<?php echo e(url('message/get-message-details'), false); ?>/" + tid,
                    data: {
                        'tid': tid
                    },
                    success: function(data) {
                        $('.templategroupsms').val(data.template_message);
                    }
                });
            });

            $('#send_sms_now').on('click', function() {
                $('#user_type').attr('required', 'required');
                $('#spanhide').show();
            });

            $('#save_draft').on('click', function() {
                $('#user_type').removeAttr('required', 'required');
                $('#spanhide').hide();
            });

            $('#group_user_type').change(function(e) {
                e.preventDefault();
                let groupType = $(this).val();

                if (groupType == 'due_customer') {
                    $('#due_customer_tags').empty();
                    $('#due_customer_tags').append(
                        `usable tags: [name], [due]`
                    );
                } else {
                    $('#due_customer_tags').empty();
                }
            });
        });

        function closeAlerts() {
            // Close success alert after 5 seconds
            setTimeout(function() {
                $('#success-alert').fadeOut('slow', function() {
                    $(this).remove();
                });
            }, 3000);

            // Close error alert after 5 seconds
            setTimeout(function() {
                $('#fail-alert').fadeOut('slow', function() {
                    $(this).remove();
                });
            }, 3000);
        }

        // Call the closeAlerts function when the page loads
        $(document).ready(function() {
            closeAlerts();
        });
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/message/sendSms.blade.php ENDPATH**/ ?>