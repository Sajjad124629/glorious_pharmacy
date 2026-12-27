
<?php $__env->startSection('title', config('app.name', 'gloriousPOS')); ?>

<?php $__env->startSection('content'); ?>


    <style>
        .hero_text h1 {
            color: #394b59;
            font-weight: 600
        }

        .hero_text p {
            color: #7a7a7a;
            font-weight: 400
        }

        .achivements_wrapper {

            background-color: #fdfdfd;
            padding: 8px 12px;
            border-radius: 8px;
            box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
            -webkit-box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
            -moz-box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
            transition: 300ms;
        }

        .achivements_wrapper:hover {
            transform: scale(1.03);
            -webkit-transform: scale(1.03);
            -moz-transform: scale(1.03);
            -ms-transform: scale(1.03);
            -o-transform: scale(1.03);
        }

        .achivement_image {
            display: flex;
            justify-content: center;
            margin-top: 15px;
        }

        .achivement_image img {
            width: 30%
        }

        .achivement_text {
            text-align: center
        }

        .achivement_text h1 {
            font-size: 15px;
            font-weight: 700
        }

        .achivement_text p {
            font-size: 12px;
            font-weight: 500;
            color: #a8a8a8
        }

        .slider_img img {
            width: 85% !important;
            padding-top: 30px;
        }

        .feature_wrapper {
            margin-bottom: 100px;
        }

        .showcase-text h2 {
            font-size: 28px;
            color: #394b59;
            font-weight: 600
        }

        .showcase-text p {
            font-size: 18px;
            color: #484848;
            font-weight: 400
        }


        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap');

        .pricing_box {
            background: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 5rem;
            height: 100%;
            margin-bottom: 2rem;
            font-family: 'Poppins', sans-serif;
            transition: .3s;
            box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
            -webkit-box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
            -moz-box-shadow: 2px 10px 18px 7px rgba(25, 25, 25, 0.12);
        }

        .pricing_box:hover {
            transform: scale(1.03);
            -webkit-transform: scale(1.03);
            -moz-transform: scale(1.03);
            -ms-transform: scale(1.03);
            -o-transform: scale(1.03);
            background: #baf3ff
        }

        .pricing_box_header h2 {
            text-align: center;
            font-weight: 700;
            color: #fff;
            background-color: #3D2BFB;
            padding: 20px 0px;
            margin: 0;
        }

        .pricing_box_header h4 {
            background-color: #00ef31;
            color: black;
            padding: 10px 0px;
        }



        .feature_list {
            display: flex;
            flex-direction: column;
            row-gap: 1.5rem;


        }

        .feature_list .list_item {
            list-style: none;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 500;

        }

        .pricing_box_price {
            color: #fdfdfd;
            text-align: center;
            font-size: 2.5rem;
            margin: 0 auto;
            font-family: 'Poppins', sans-serif;
            width: 140px;
            height: 140px;
            background-color: #ff6633;
            padding: 0px 10px;
            padding-top: 50px;
            border-radius: 50%;
        }

        .pricing_box_price span {
            font-weight: 700;
            color: #fff
        }

        .pricing_box_price small {

            color: #fff
        }

        .pricing_box_footer {
            text-align: center;
            padding: 4rem;
        }

        .pricing_btn {
            background: #22a383;
            color: #fff;
            transition: .3s;
            padding: 1.4rem 3rem;
            border-radius: 3rem;
        }

        .pricing_btn:hover {
            background: #156853;
            color: #fff;
        }
    </style>

    <section id="hero_section" style="margin:100px 0px">
        <div class="row">
            <div class="col-md-12">
                <div class="owl-carousel owl-theme">
                  
                    <div class="item">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="hero_text" style="padding-top:100px ">
                                    <h2>আপনি কি ফার্মেসির হিসাব ও বিক্রি নিয়ে চিন্তিত ?</h2>
                                    <p>আপনার ফার্মেসীর হাজার রকম মেডিসিনের স্টক অথবা হিসাব সহজ, স্বচ্ছ ও ঝামেলা বিহীন রাখতে ব্যবহার করুন আমাদের Pharmacy Software.</p>
                                    <a style="width: 200px;height: 46px;font-size: 24px;text-align: center;"
                                        href="<?php echo e(route('business.getRegister'), false); ?>" class="btn btn-primary">ফ্রি ট্রায়াল
                                        নিন</a>
                                </div>

                            </div>
                            <div class="col-md-6 slider_img" style="display: flex; justify-content:end">
                                <img src="<?php echo e(asset('images/landing_page/banner_3.jpg'), false); ?>" alt="">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section style="margin:50px 0px" id="achivement">
        <div class="row">
            <div class="col-md-3">
                <div class="achivements_wrapper">
                    <div class="achivement_image">
                        <img src="<?php echo e(asset('images/landing_page/rating_1.png'), false); ?>">
                    </div>
                    <div class="achivement_text">
                        <h1>অনলাইন এবং অফলাইন</h1>
                        <p>যেকোন ভাবে ব্যবহার করতে পারবেন</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="achivements_wrapper">
                    <div class="achivement_image">
                        <img src="<?php echo e(asset('images/landing_page/rating_3.png'), false); ?>">
                    </div>
                    <div class="achivement_text">
                        <h1>বাংলা ও ইংরেজি ভাষা</h1>
                        <p>উভয় ভাষায় ব্যবহার করা যায়</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="achivements_wrapper">
                    <div class="achivement_image">
                        <img src="<?php echo e(asset('images/landing_page/rating_2.png'), false); ?>">
                    </div>
                    <div class="achivement_text">
                        <h1>ই-কমার্স ও অনলাইন অর্ডার</h1>
                        <p>ওয়েবসাইট থেকে অর্ডার করা যাবে </p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="achivements_wrapper">
                    <div class="achivement_image">
                        <img src="<?php echo e(asset('images/landing_page/rating_4.png'), false); ?>">
                    </div>
                    <div class="achivement_text">
                        <h1>মোবাইল এবং ওয়েব এপ্লিকেশন</h1>
                        <p>রিমোটলি ব্যবহার করা যায়</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <section class="pricing_section" style="margin:100px 0px;" id="pricing">
        <div class="row">
            <div class="col-md-12 section_header text-center">
                <h1>প্যাকেজ সমূহ ও নির্ধারিত মূল্য</h1>
                <h4>আপনার ব্যবসার জন্য উপযুক্ত প্যাকেজ টি সাবস্ক্রাইব করে গ্লোরিয়াস আইটি এর সাথে থাকুন</h4>
            </div>
        </div>

        <div class="row">
            <?php
                $delay = 0;
            ?>

            <?php $__currentLoopData = $packages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $package): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(
                    $package->is_private == 1 &&
                        !auth()->user()->can('superadmin')): ?>
                    <?php
                        continue;
                        
                    ?>
                <?php endif; ?>

                <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?php echo e($delay += 200, false); ?>">
                    <div class="pricing_box">
                        <div class="pricing_box_body">
                            <div class="feature_list">

                                <?php if($package->id == 1): ?>
                                    <div class="pricing_box_header">
                                        <h2>ফ্রি ১৪ দিন ট্রায়াল</h2>
                                    </div>
                                <?php endif; ?>

                                <?php if($package->id == 2): ?>
                                    <div class="pricing_box_header">
                                        <h2>স্টার্টআপ</h2>
                                        <h4 class="text-center">সেটআপ ফী ৳ ৪৯৯০</h4>
                                    </div>
                                <?php endif; ?>

                                <?php if($package->id == 3): ?>
                                    <div class="pricing_box_header">
                                        <h2>বিজনেস</h2>
                                        <h4 class="text-center">সেটআপ ফী ৳ ৪৯৯৯</h4>
                                    </div>
                                <?php endif; ?>

                                <?php if($package->id == 4): ?>
                                    <div class="pricing_box_header">
                                        <h2>কর্পোরেট</h2>
                                        <h4 class="text-center">সেটআপ ফী ৳ ৪৯৯৯</h4>
                                    </div>
                                <?php endif; ?>

                                <?php if($package->id == 5): ?>
                                    <div class="pricing_box_header">
                                        <h2>স্ট্যান্ডার্ড</h2>
                                        <h4 class="text-center">সেটআপ ফী ৳ ১৪৯৯০</h4>
                                    </div>
                                <?php endif; ?>

                                <?php if($package->id == 6): ?>
                                    <div class="pricing_box_header">
                                        <h2 style="font-size: 25px">কাস্টমাইজড সফটওয়্যার</h2>
                                        <h4 class="text-center">আলোচনা সাপেক্ষে </h4>
                                    </div>
                                <?php endif; ?>

                                <h1 class="pricing_box_price">
                                    <?php
                                        $interval_type = !empty($intervals[$package->interval]) ? $intervals[$package->interval] : __('lang_v1.' . $package->interval);
                                    ?>
                                    <?php if($package->price != 0): ?>
                                        <?php if($package->id == 6): ?>
                                            <span style="font-size: 20px">আলোচনা সাপেক্ষে </span>
                                        <?php else: ?>
                                            <span>
                                                ৳<?php echo e((int) $package->price, false); ?>

                                            </span>

                                            <small>
                                                / Monthly
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php echo app('translator')->get('superadmin::lang.free_for_duration', ['duration' => $package->interval_count . ' ' . $interval_type]); ?>
                                    <?php endif; ?>
                                </h1>

                                <!-- For 1 id code start -->
                                <?php if($package->id == 1): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কোম্পানি -১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            প্রোডাক্ট এন্ট্রি -৫০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ইনভয়েস ৫০০ (মাসিক)
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টাফ / ইউজার - ১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার - ১০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            সাপ্লাইয়ার - ১০০
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস ৬০+
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fas fa-times cross text-danger"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item" style="margin-bottom: 57px">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- For 2 id code start -->
                                <?php if($package->id == 2): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কোম্পানি -১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            প্রোডাক্ট এন্ট্রি -৫০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ইনভয়েস ৫০০ (মাসিক)
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টাফ / ইউজার - ১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার - ১০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            সাপ্লাইয়ার - ১০০
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস ৬০+
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- For 3 id code start -->
                                <?php if($package->id == 3): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কোম্পানি -১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            প্রোডাক্ট এন্ট্রি -১০০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ইনভয়েস ১০০০ (মাসিক)
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টাফ / ইউজার - ১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার - ৫০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            সাপ্লাইয়ার - ৫০০
                                        </span>
                                    </div>



                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস ৬০+
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- For 4 id code start -->
                                <?php if($package->id == 4): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কোম্পানি -১
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            প্রোডাক্ট এন্ট্রি -২০০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ইনভয়েস ২০০০ (মাসিক)
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টাফ / ইউজার - ২
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার - ১০০০
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            সাপ্লাইয়ার - ১০০
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস ৬০+
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item" style="margin-bottom: 173px">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- For 5 id code start -->
                                <?php if($package->id == 5): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কোম্পানি -২
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড প্রোডাক্ট এন্ট্রি
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড ইনভয়েস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টাফ / ইউজার - ৩
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড কাস্টমার
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড সাপ্লাইয়ার
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ওয়ারেন্টি/ গ্যারেন্টি সিস্টেম
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস ৬০+
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item" style="margin-bottom: 138px">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- For 6 id code start -->
                                <?php if($package->id == 6): ?>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড কোম্পানি
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড প্রোডাক্ট এন্ট্রি
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড ইনভয়েস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড স্টাফ / ইউজার
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড কাস্টমার
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            আনলিমিটেড সাপ্লাইয়ার
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টম ডোমেইন
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ই-কমার্স ওয়েবসাইট
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            মোবাইল অ্যাপ
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন অর্ডার
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ওয়ারেন্টি / গ্যারেন্টি সিস্টেম
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            রিপোর্টস
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অ্যাকাউন্টস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ক্রয় বিক্রয় হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            স্টক ম্যানেজমেন্ট
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            খরচ হিসাব
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            এসএমএস
                                        </span>
                                    </div>

                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            ডাটাবেস ব্যাকআপ
                                        </span>
                                    </div>


                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            অনলাইন ট্রেনিং
                                        </span>
                                    </div>
                                    <div class="list_item">
                                        <i class="fa fa-check text-success"></i>
                                        <span>
                                            কাস্টমার সাপোর্ট ২৪/৭
                                        </span>
                                    </div>
                                <?php endif; ?>

                            </div>




                        </div>

                        <div class="pricing_box_footer">

                            <?php if($package->enable_custom_link == 1): ?>
                                <a href="<?php echo e($package->custom_link, false); ?>" class="pricing_btn">
                                    <?php echo e($package->custom_link_text, false); ?></a>
                            <?php else: ?>
                                <?php if(isset($action_type) && $action_type == 'register'): ?>
                                    <a href="<?php echo e(route('business.getRegister'), false); ?>?package=<?php echo e($package->id, false); ?>"
                                        class="pricing_btn">
                                        <?php if($package->price != 0): ?>
                                            <?php echo app('translator')->get('superadmin::lang.register_subscribe'); ?>
                                        <?php else: ?>
                                            <?php echo app('translator')->get('superadmin::lang.register_free'); ?>
                                        <?php endif; ?>

                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo e(action('\Modules\Superadmin\Http\Controllers\SubscriptionController@pay', [$package->id]), false); ?>"
                                        class="pricing_btn">

                                        Order Now
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>


                        </div>

                    </div>
                    <!-- /.box -->
                </div>
                <?php if($loop->iteration % 3 == 0): ?>
                    <div class="clearfix"></div>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        </div>

    </section>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('javascript'); ?>

<link rel="stylesheet" href="<?php echo e(asset('css/aos.css'), false); ?>">
    <script>
        $(document).ready(function() {
            var owl = $('.owl-carousel');
            owl.owlCarousel({
                margin: 10,
                loop: true,
                autoplay: true,
                autoplayTimeout: 5000,
                autoplayHoverPause: true,
                responsive: {
                    0: {
                        items: 1
                    },
                    600: {
                        items: 1
                    },
                    1000: {
                        items: 1
                    }
                }
            })

            AOS.init({
                easing: 'ease-in-out-sine',
                once: true,
                duration: 700,
                offset: 200,
                delay: 0
            });
        })
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.home', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/welcome.blade.php ENDPATH**/ ?>