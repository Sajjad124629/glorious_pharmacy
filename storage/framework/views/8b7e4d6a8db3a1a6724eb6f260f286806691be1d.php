<!-- Static navbar -->

<style>
    .navbar-brand {
        float: left;
        height: 54px;
        padding: 0px 0px;
        font-size: 18px;
        margin-top: -40px;
    }
</style>
<nav class="navbar navbar-default navbar-fixed-top"
    style="background: #fff; box-shadow: 1px 2px 70px 1px rgba(25, 25, 25, 0.10);">
    <div class="container">

        <div class="container text-right pt-2 header_number_padding" style="padding-top: 10px">
            <a style="font-size: 16px; color:#17a2b8; margin-top:5px;" class="theme-color font-header"
                href="tel: +88017 5956 8080">
                <img src="<?php echo e(asset('images/landing_page/whatsapp.png'), false); ?>" alt="" width="25"> <img
                    src="<?php echo e(asset('images/landing_page/imo.png'), false); ?>" alt="" width="25"> 01759568080
            </a>
            &nbsp;&nbsp;
            <a style="font-size: 16px; color:#17a2b8; margin-top:5px;" class="theme-color font-header hidden-mobile"
                href="tel: +88017 2472 1000">01724721000</a>
            &nbsp;&nbsp;

        </div>
        <div class="navbar-header">
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar"
                aria-expanded="false" aria-controls="navbar">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="/"><img src="<?php echo e(asset('uploads/logo.png'), false); ?>" alt=""
                    height="100"></a>
        </div>
        <div id="navbar" class="navbar-collapse collapse">
            <ul class="nav navbar-nav">
                

                <li><a href="#" style="color: #05794e">হোম</a></li>
                <li><a href="#pricing">প্যাকেজ সমূহ</a></li>
                <li><a href="https://www.gloriousit.com/order">সফটওয়্যার অর্ডার</a></li>
                <li><a href="https://www.gloriousit.com/software-list/">রেডি সফটওয়্যার</a></li>
                <li><a href="https://www.gloriousit.com/contact-us/">যোগাযোগ</a></li>
                <li><a href="https://www.gloriousit.com/faq/">জিজ্ঞাসা</a></li>

            </ul>
            
            <ul class="nav navbar-nav navbar-right">
                <?php if(Route::has('login')): ?>
                    <?php if(Auth::check()): ?>
                        <li><a style="color:    color: #fff !important;
                                    background-color: #00aeef;"
                                href="<?php echo e(action([\App\Http\Controllers\HomeController::class, 'index']), false); ?>">সফটওয়্যার ড্যাশবোর্ড</a></li>
                    <?php endif; ?>
                    <?php if(!Auth::check()): ?>
                        <li><a href="<?php echo e(route('login'), false); ?>" class="btn login-bg"
                                style="background-color:#007bc8; padding:8px; color:#ffff; ">লগইন</a></li>
                        <?php if(config('constants.allow_registration')): ?>
                            <li><a href="<?php echo e(route('business.getRegister'), false); ?>" class="btn register"
                                    style="background-color:#007bc8; padding:8px;">রেজিস্টেশন</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
        </div><!-- nav-collapse -->
    </div>
</nav>
<?php /**PATH /home/u597517137/domains/gloriousit.xyz/public_html/pharmacy/resources/views/layouts/partials/home_header.blade.php ENDPATH**/ ?>