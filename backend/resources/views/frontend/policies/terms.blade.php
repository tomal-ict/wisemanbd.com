@extends('frontend.layouts.app')

@php
    $terms = \App\Models\Page::where('type', 'terms_conditions_page')->first();
    $rawTitle = trim((string) optional($terms)->getTranslation('title'));
    $pageTitle = ($rawTitle === '' || strcasecmp($rawTitle, 'Term Conditions Page') === 0)
        ? translate('Terms & Conditions')
        : $rawTitle;
    if (strcasecmp($pageTitle, 'Terms & conditions') === 0) {
        $pageTitle = 'Terms & Conditions';
    }
    $breadcrumbTitle = translate('Terms & Conditions');
    if (strcasecmp($breadcrumbTitle, 'Terms & conditions') === 0) {
        $breadcrumbTitle = 'Terms & Conditions';
    }
    $pageContent = normalize_policy_html(optional($terms)->getTranslation('content'));
@endphp

@section('meta_title'){{ !empty(optional($terms)->meta_title) ? $terms->meta_title : $pageTitle . ' | ' . get_setting('website_name', 'WISEMAN') }}@endsection

@if(!empty(optional($terms)->meta_description))
@section('meta_description'){{ $terms->meta_description }}@endsection
@endif

@if(!empty(optional($terms)->keywords))
@section('meta_keywords'){{ $terms->keywords }}@endsection
@endif

@section('content')
<div class="wiseman-policy-page">
    <div class="container">
        <div class="wiseman-policy-shell">
            <header class="wiseman-policy-header">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb wiseman-policy-breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('home') }}">{{ translate('Home') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            {{ $breadcrumbTitle }}
                        </li>
                    </ol>
                </nav>
                <h1 class="wiseman-policy-title">{{ $pageTitle }}</h1>
            </header>

            <article class="wiseman-policy-card">
                <div class="wiseman-policy-content">
                    {!! $pageContent !!}
                </div>
            </article>
        </div>
    </div>
</div>
@endsection
