

    <h3 style="font-weight: bold; color: #000000; font-size: 30px">&#10065; Company Registrationss</h3>

<?php echo Form::hidden('language', request()->lang); ?>


<fieldset
    style="background:#fff; color: #000; padding: 30px 20px; border-radius: 10px; margin: 30px 0; box-shadow: 0 0 10px 5px #0000001f;">
    <div class="col-md-12">
        <div class="form-group">
            <?php echo Form::label('name', __('business.business_name') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-suitcase"></i>
                </span>
                <?php echo Form::text('name', null, [
                    'class' => 'form-control',
                    'placeholder' => 'Organization Name',
                    'required',
                ]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('first_name', __('business.first_name') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-info"></i>
                </span>
                <?php echo Form::text('first_name', null, [
                    'class' => 'form-control',
                    'placeholder' => __('business.first_name'),
                    'required',
                ]); ?>

            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('nid', __('business.nid') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-info"></i>
                </span>
                <?php echo Form::text('nid', null, [
                    'class' => 'form-control',
                    'placeholder' => __('business.nid'),
                    'required',
                ]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('mobile', __('lang_v1.business_telephone') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-phone"></i>
                </span>
                <?php echo Form::number('mobile', null, ['class' => 'form-control','placeholder' => __('lang_v1.business_telephone'), 'required']); ?> 
            </div>
            <div class="clearfix"></div>
                <?php if($errors->has('mobile')): ?>
                    <span class="form-text">
                        <strong
                            class="text-danger form-control-sm"><?php echo e($errors->first('mobile'), false); ?></strong>
                    </span>
                <?php endif; ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('alternate_number', __('business.alternate_number') . ''); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-phone"></i>
                </span>
                <?php echo Form::number('alternate_number', null, [
                    'class' => 'form-control',
                    'placeholder' => __('business.alternate_number'),
                ]); ?>

            </div>
            <div class="clearfix"></div>
                <?php if($errors->has('alternate_number')): ?>
                    <span class="form-text">
                        <strong
                            class="text-danger form-control-sm"><?php echo e($errors->first('alternate_number'), false); ?></strong>
                    </span>
                <?php endif; ?>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('address_line_1', __('business.address_line_1') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-info"></i>
                </span>
                <?php echo Form::text('address_line_1', null, [
                    'class' => 'form-control',
                    'placeholder' => 'House#2, Banani',
                    'required',
                ]); ?>

            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('address_line_2', __('business.address_line_2') . ''); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-info"></i>
                </span>
                <?php echo Form::text('address_line_2', null, [
                    'class' => 'form-control',
                    'placeholder' => 'Gulshan, Dhaka',
                ]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('start_date', __('business.start_date') . ''); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-calendar"></i>
                </span>
                <?php echo Form::text('start_date', null, [
                    'class' => 'form-control start-date-picker',
                    'placeholder' => __('business.start_date'),
                    'readonly',
                ]); ?>

            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('website', __('lang_v1.website') . ''); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-globe"></i>
                </span>
                <?php echo Form::text('website', null, ['class' => 'form-control', 'placeholder' => __('lang_v1.website')]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('business_logo', __('business.upload_logo') . ''); ?>

            <?php echo Form::file('business_logo', ['accept' => 'image/*']); ?>

        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('business_license', 'Upload Business Certificate/Trade license/National ID Card' . '*'); ?>

            <?php echo Form::file('business_license', ['accept' => 'image/*']); ?>

        </div>
    </div>
</fieldset>

<h3 style="font-weight: bold; color: #000000; font-size: 20px">&#10065; Software Login Information</h3>
<fieldset
    style="background: #ffffff; color: rgb(0, 0, 0); padding: 30px 20px; border-radius: 10px; margin-top: 20px; box-shadow: 0 0 10px 5px #0000001f;">
    <div class="clearfix"></div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('username', __('business.username') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-user"></i>
                </span>
                <?php echo Form::text('username', null, [
                    'class' => 'form-control',
                    'placeholder' => __('business.username'),
                    'required',
                ]); ?>

            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('email', __('business.email') . ''); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-envelope"></i>
                </span>
                <?php echo Form::text('email', null, ['class' => 'form-control', 'placeholder' => __('business.email')]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('password', __('business.password') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-lock"></i>
                </span>
                <?php echo Form::password('password', [
                    'class' => 'form-control',
                    'placeholder' => __('business.password'),
                    'required',
                ]); ?>

            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <?php echo Form::label('confirm_password', __('business.confirm_password') . '*'); ?>

            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-lock"></i>
                </span>
                <?php echo Form::password('confirm_password', [
                    'class' => 'form-control',
                    'placeholder' => __('business.confirm_password'),
                    'required',
                ]); ?>

            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-md-6">
        <?php if(!empty($system_settings['superadmin_enable_register_tc'])): ?>
            <div class="form-group">
                <label>
                    <?php echo Form::checkbox('accept_tc', 0, false, ['required', 'class' => 'input-icheck']); ?>

                    <u><a class="terms_condition cursor-pointer" data-toggle="modal" data-target="#tc_modal">
                            <?php echo app('translator')->get('lang_v1.accept_terms_and_conditions'); ?> <i></i>
                        </a></u>
                </label>
            </div>
            <?php echo $__env->make('business.partials.terms_conditions', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endif; ?>
    </div>
</fieldset>

<div class="clearfix text-center">
    <button type="submit" class="btn btn-info" style="padding: 12px 25px; margin-top: 40px; font-weight: bold"> REGISTER </button>
</div>


    
    
    
 
    

<!-- tax details -->


<!-- Owner Information -->



    

    
<?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/business/partials/register_form.blade.php ENDPATH**/ ?>