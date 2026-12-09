@extends('backend.layouts.app')

@section('content')

<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="h3 mb-1">{{ translate('SEO, Google Search Console & Sitemap Automation') }}</h1>
            <p class="text-muted mb-0 fs-13">{{ translate('Connect Google Search Console, Analytics, Auto-Generate Page/Product Meta Tags, and keep robots.txt & sitemap.xml 100% automatic.') }}</p>
        </div>
        <div class="col-md-4 text-md-right mt-2 mt-md-0">
            <a href="{{ $sitemapUrl }}" target="_blank" class="btn btn-sm btn-soft-primary mr-1">
                <i class="las la-sitemap"></i> {{ translate('View sitemap.xml') }}
            </a>
            <a href="{{ $robotsUrl }}" target="_blank" class="btn btn-sm btn-soft-info">
                <i class="las la-robot"></i> {{ translate('View robots.txt') }}
            </a>
        </div>
    </div>
</div>

<!-- Live Index Coverage & Auto-SEO Trigger Card -->
<div class="row gutters-10 mb-3">
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted fs-12">{{ translate('Published Products') }}</div>
                <div class="h4 mb-0 fw-700 text-primary">{{ $stats['products_total'] }}</div>
                <small class="{{ $stats['products_missing_seo'] > 0 ? 'text-danger' : 'text-success' }}">
                    {{ $stats['products_missing_seo'] }} {{ translate('missing SEO tags') }}
                </small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted fs-12">{{ translate('Categories & Brands') }}</div>
                <div class="h4 mb-0 fw-700 text-info">{{ $stats['categories_total'] }} / {{ $stats['brands_total'] }}</div>
                <small class="text-muted">{{ translate('Auto-indexed in sitemap.xml') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted fs-12">{{ translate('Pages, Blogs & Landing') }}</div>
                <div class="h4 mb-0 fw-700 text-success">{{ $stats['pages_total'] + $stats['blogs_total'] + $stats['landing_pages_total'] }}</div>
                <small class="text-muted">{{ $stats['landing_pages_total'] }} {{ translate('active landing pages') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted fs-12">{{ translate('Last Auto-SEO Sync') }}</div>
                <div class="fs-14 fw-700 text-dark mt-1">{{ $stats['last_generated_at'] ?: translate('Auto-Synced Live') }}</div>
                <small class="text-success">{{ translate('Auto-updates on every new item') }}</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left Column: Google Search Console, Analytics & Default Meta -->
    <div class="col-lg-8">
        <form action="{{ route('admin.seo.update') }}" method="POST">
            @csrf

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 h6"><i class="lab la-google mr-1 text-primary"></i> {{ translate('Google Search Console & Analytics Tools') }}</h5>
                </div>
                <div class="card-body">
                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Google Search Console Verification') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="google_site_verification" value="{{ get_setting('google_site_verification') }}" placeholder="{{ translate('Paste verification code or full <meta name=\"google-site-verification\" ...> tag') }}">
                            <small class="text-muted">{{ translate('Paste either the content code or full meta tag from Google Search Console. It is automatically added to every storefront & landing page.') }}</small>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Bing Webmaster Verification') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="bing_site_verification" value="{{ get_setting('bing_site_verification') }}" placeholder="{{ translate('Optional msvalidate.01 content code') }}">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Enable Google Analytics') }}</label>
                        <div class="col-md-8 d-flex align-items-center">
                            <label class="aiz-switch aiz-switch-success mb-0">
                                <input type="checkbox" name="google_analytics" value="1" @if(get_setting('google_analytics') == 1) checked @endif>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Google Analytics 4 (GA4) ID') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="seo_ga4_id" value="{{ get_setting('seo_ga4_id') ?: env('TRACKING_ID') }}" placeholder="G-XXXXXXXXXX">
                            <small class="text-muted">{{ translate('Measurement ID from Google Analytics 4.') }}</small>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Google Tag Manager (GTM) ID') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="seo_gtm_id" value="{{ get_setting('seo_gtm_id') }}" placeholder="GTM-XXXXXXX">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Structured Data (JSON-LD Schema)') }}</label>
                        <div class="col-md-8 d-flex align-items-center">
                            <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                                <input type="checkbox" name="seo_schema_enabled" value="1" @if(get_setting('seo_schema_enabled', 1) == 1) checked @endif>
                                <span></span>
                            </label>
                            <small class="text-muted">{{ translate('Outputs Organization, WebSite & Rich Product JSON-LD for Google Rich Results') }}</small>
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <label class="col-md-4 col-from-label">{{ translate('Auto-SEO on New Products / Pages') }}</label>
                        <div class="col-md-8 d-flex align-items-center">
                            <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                                <input type="checkbox" name="seo_auto_on_save" value="1" @if(get_setting('seo_auto_on_save', 1) == 1) checked @endif>
                                <span></span>
                            </label>
                            <small class="text-muted">{{ translate('Automatically fills missing Meta Title/Description and refreshes sitemap.xml & robots.txt whenever a product, category, blog, or page is saved.') }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 h6"><i class="las la-globe mr-1 text-primary"></i> {{ translate('Storefront Global Meta & robots.txt Rules') }}</h5>
                </div>
                <div class="card-body">
                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Default Meta Title') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="meta_title" value="{{ get_setting('meta_title') }}" placeholder="WISEMAN | Crafted for the Wise">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Default Meta Description') }}</label>
                        <div class="col-md-8">
                            <textarea class="form-control" name="meta_description" rows="3" placeholder="{{ translate('High-end menswear & fashion store in Bangladesh...') }}">{{ get_setting('meta_description') }}</textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Default Meta Keywords') }}</label>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="meta_keywords" value="{{ get_setting('meta_keywords') }}" placeholder="menswear, panjabi, shirt, wiseman, bangladesh">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('Default Social Share Image') }}</label>
                        <div class="col-md-8">
                            <div class="input-group" data-toggle="aizuploader" data-type="image">
                                <div class="input-group-prepend">
                                    <div class="input-group-text bg-soft-secondary">{{ translate('Browse') }}</div>
                                </div>
                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                                <input type="hidden" name="meta_image" class="selected-files" value="{{ get_setting('meta_image') }}">
                            </div>
                            <div class="file-preview box sm"></div>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{ translate('robots.txt Rules') }}</label>
                        <div class="col-md-8">
                            <textarea class="form-control font-monospace fs-12" name="seo_robots_txt" rows="7">{{ trim((string) get_setting('seo_robots_txt')) ?: trim($robotsPreview) }}</textarea>
                            <small class="text-muted">{{ translate('Sitemap URL is always appended automatically at the bottom.') }}</small>
                        </div>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="btn btn-primary">{{ translate('Save SEO Settings') }}</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Right Column: One-Click Auto-SEO Trigger & Sitemap Quick Connect -->
    <div class="col-lg-4">
        <div class="card border-primary">
            <div class="card-header bg-soft-primary">
                <h5 class="mb-0 h6 text-primary"><i class="las la-magic mr-1"></i> {{ translate('One-Click Auto-SEO Generator') }}</h5>
            </div>
            <div class="card-body">
                <p class="fs-13 text-muted">
                    {{ translate('Automatically generate SEO Meta Titles, Meta Descriptions, Meta Images & Sitemap entries for all Products, Categories, Brands, Blogs, and Pages.') }}
                </p>

                <form action="{{ route('admin.seo.generate') }}" method="POST" class="mb-3">
                    @csrf
                    <div class="form-group">
                        <label class="aiz-checkbox">
                            <input type="checkbox" name="overwrite" value="1">
                            <span class="fs-13">{{ translate('Regenerate & overwrite existing meta tags too') }}</span>
                            <span class="aiz-square-check"></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="las la-bolt mr-1"></i> {{ translate('Generate Auto-SEO Now') }}
                    </button>
                </form>

                <form action="{{ route('admin.seo.refresh_sitemap') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-soft-success btn-block">
                        <i class="las la-sync mr-1"></i> {{ translate('Refresh Dynamic Sitemap & Robots') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6"><i class="las la-link mr-1"></i> {{ translate('Google Search Console URLs') }}</h5>
            </div>
            <div class="card-body fs-13">
                <div class="mb-3">
                    <label class="fw-600 mb-1 d-block">{{ translate('Dynamic Sitemap URL (Submit in GSC)') }}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="gscSitemapInput" value="{{ $sitemapUrl }}" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-dark" onclick="copySeoField('gscSitemapInput')">{{ translate('Copy') }}</button>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="fw-600 mb-1 d-block">{{ translate('Dynamic robots.txt URL') }}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="gscRobotsInput" value="{{ $robotsUrl }}" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-dark" onclick="copySeoField('gscRobotsInput')">{{ translate('Copy') }}</button>
                        </div>
                    </div>
                </div>
                <div class="alert alert-soft-info mb-0 fs-12">
                    <strong>{{ translate('How to connect Google Search Console:') }}</strong>
                    <ol class="pl-3 mb-0 mt-1">
                        <li>{{ translate('Choose "HTML tag" in Google Search Console and paste the code above.') }}</li>
                        <li>{{ translate('Click Save SEO Settings.') }}</li>
                        <li>{{ translate('Click Verify in Google Search Console and submit sitemap.xml.') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
function copySeoField(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.select();
    el.setSelectionRange(0, 99999);
    if (navigator.clipboard) {
        navigator.clipboard.writeText(el.value);
    } else {
        document.execCommand('copy');
    }
    AIZ.plugins.notify('success', '{{ translate("Copied to clipboard") }}');
}
</script>
@endsection
