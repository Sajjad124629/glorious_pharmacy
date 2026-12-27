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
                <img src="{{ asset('images/landing_page/whatsapp.png') }}" alt="" width="25"> <img
                    src="{{ asset('images/landing_page/imo.png') }}" alt="" width="25"> 01759568080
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
            <a class="navbar-brand" href="/"><img src="{{ asset('uploads/logo.png') }}" alt=""
                    height="100"></a>
        </div>
        <div id="navbar" class="navbar-collapse collapse">
            <ul class="nav navbar-nav">
                {{-- @if (Auth::check())
                    <li><a
                            href="{{ action([\App\Http\Controllers\HomeController::class, 'index']) }}">@lang('home.home')</a>
                    </li>
                @endif
                @if (Route::has('frontend-pages') && config('app.env') != 'demo' && !empty($frontend_pages))
                    @foreach ($frontend_pages as $page)
                        <li><a
                                href="{{ action([\Modules\Superadmin\Http\Controllers\PageController::class, 'showPage'], $page->slug) }}">{{ $page->title }}</a>
                        </li>
                    @endforeach
                @endif --}}

                <li><a href="#" style="color: #05794e">হোম</a></li>
                <li><a href="#pricing">প্যাকেজ সমূহ</a></li>
                <li><a href="https://www.gloriousit.com/order">সফটওয়্যার অর্ডার</a></li>
                <li><a href="https://www.gloriousit.com/software-list/">রেডি সফটওয়্যার</a></li>
                <li><a href="https://www.gloriousit.com/contact-us/">যোগাযোগ</a></li>
                <li><a href="https://www.gloriousit.com/faq/">জিজ্ঞাসা</a></li>

            </ul>
            {{-- <ul class="nav navbar-nav navbar-right">
                @if (Route::has('login'))
                    @if (!Auth::check())
                        <li><a href="{{ route('login') }}">@lang('lang_v1.login')</a></li>
                        @if (config('constants.allow_registration'))
                            <li><a href="{{ route('business.getRegister') }}">@lang('lang_v1.register')</a></li>
                        @endif
                    @endif
                @endif
            </ul> --}}
            <ul class="nav navbar-nav navbar-right">
                @if (Route::has('login'))
                    @if (Auth::check())
                        <li><a style="color:    color: #fff !important;
                                    background-color: #00aeef;"
                                href="{{ action([\App\Http\Controllers\HomeController::class, 'index']) }}">সফটওয়্যার ড্যাশবোর্ড</a></li>
                    @endif
                    @if (!Auth::check())
                        <li><a href="{{ route('login') }}" class="btn login-bg"
                                style="background-color:#007bc8; padding:8px; color:#ffff; ">লগইন</a></li>
                        @if (config('constants.allow_registration'))
                            <li><a href="{{ route('business.getRegister') }}" class="btn register"
                                    style="background-color:#007bc8; padding:8px;">রেজিস্টেশন</a></li>
                        @endif
                    @endif
                @endif
            </ul>
        </div><!-- nav-collapse -->
    </div>
</nav>
