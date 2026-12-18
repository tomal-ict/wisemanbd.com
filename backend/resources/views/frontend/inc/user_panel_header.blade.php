<header class="bg-white border-bottom shadow-xs sticky-top z-1020" style="min-height: 62px;">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between py-2">
            <div class="d-flex align-items-center">
                <button type="button"
                    class="btn btn-icon btn-sm btn-soft-secondary mr-2 d-xl-none mobile-side-nav-thumb"
                    data-toggle="class-toggle"
                    data-target=".aiz-mobile-side-nav"
                    data-same=".mobile-side-nav-thumb"
                    aria-label="{{ translate('Menu') }}">
                    <i class="las la-bars fs-20"></i>
                </button>
                <a href="{{ route('home') }}" class="d-inline-flex align-items-center text-reset text-decoration-none mr-3">
                    @php $header_logo = get_setting('header_logo'); @endphp
                    @if($header_logo != null)
                        <img src="{{ uploaded_asset($header_logo) }}" alt="{{ env('APP_NAME') }}" class="mw-100 h-30px h-md-35px" height="35">
                    @else
                        <img src="{{ static_asset('assets/img/logo.png') }}" alt="{{ env('APP_NAME') }}" class="mw-100 h-30px h-md-35px" height="35">
                    @endif
                </a>
                <a href="{{ route('home') }}" class="btn btn-sm btn-soft-primary d-none d-sm-inline-flex align-items-center">
                    <i class="las la-store mr-1 fs-16"></i>
                    <span>{{ translate('Visit Store') }}</span>
                </a>
            </div>

            @auth
            <div class="d-flex align-items-center">
                <a href="{{ route('profile') }}" class="d-inline-flex align-items-center text-reset text-decoration-none mr-3" title="{{ translate('Manage Profile') }}">
                    <span class="avatar avatar-sm mr-2 border">
                        @if (Auth::user()->avatar_original != null)
                            <img src="{{ uploaded_asset(Auth::user()->avatar_original) }}" alt="{{ Auth::user()->name }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">
                        @else
                            <img src="{{ static_asset('assets/img/avatar-place.png') }}" alt="{{ Auth::user()->name }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">
                        @endif
                    </span>
                    <span class="d-none d-md-inline-block text-left">
                        <span class="d-block fs-13 fw-600 text-dark lh-1-2">{{ Auth::user()->name }}</span>
                        <small class="d-block fs-11 text-muted">{{ translate('My Account') }}</small>
                    </span>
                </a>

                <a href="{{ route('logout') }}" class="btn btn-sm btn-soft-danger d-inline-flex align-items-center fw-600">
                    <i class="las la-sign-out-alt mr-1 fs-16"></i>
                    <span>{{ translate('Logout') }}</span>
                </a>
            </div>
            @endauth
        </div>
    </div>
</header>
