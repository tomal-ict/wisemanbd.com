@php
    $selectedTemplate = old('template', isset($landing_page) ? ($landing_page->template ?: 'classic') : 'classic');
    $defaults = \App\Models\LandingPage::defaultEditorialData();
    $savedTpl = isset($landing_page) && is_array($landing_page->template_data) ? $landing_page->template_data : [];
    $oldTpl = old('tpl');
    $tpl = is_array($oldTpl) ? array_replace_recursive($defaults, $oldTpl) : array_replace_recursive($defaults, $savedTpl);
    // Preserve explicitly emptied repeaters or toggles from saved/old input
    foreach (['free_delivery', 'show_fabric', 'show_media', 'show_comparison', 'show_reviews', 'show_size_chart', 'show_policy'] as $bKey) {
        if (is_array($oldTpl)) {
            $tpl[$bKey] = !empty($oldTpl[$bKey]) ? 1 : 0;
        } elseif (array_key_exists($bKey, $savedTpl)) {
            $tpl[$bKey] = !empty($savedTpl[$bKey]) ? 1 : 0;
        }
    }
    foreach (['features', 'fabric_specs', 'comparison_rows', 'review_items', 'size_chart_rows', 'policy_rows', 'trust_badges'] as $arrKey) {
        if (is_array($oldTpl) && isset($oldTpl[$arrKey]) && is_array($oldTpl[$arrKey])) {
            $tpl[$arrKey] = array_values($oldTpl[$arrKey]);
        } elseif (!is_array($oldTpl) && isset($savedTpl[$arrKey]) && is_array($savedTpl[$arrKey]) && count($savedTpl[$arrKey]) > 0) {
            $tpl[$arrKey] = array_values($savedTpl[$arrKey]);
        }
    }
    $trustBadges = array_values($tpl['trust_badges'] ?? []);
    while (count($trustBadges) < 4) {
        $trustBadges[] = '';
    }
@endphp

<style>
    .lp-tpl-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 767.98px) {
        .lp-tpl-grid {
            grid-template-columns: 1fr;
        }
    }
    .lp-tpl-card {
        position: relative;
        display: flex;
        gap: 14px;
        align-items: flex-start;
        padding: 14px 16px;
        border: 2px solid #e2e5ec;
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
        transition: all .18s ease;
        margin-bottom: 0;
    }
    .lp-tpl-card:hover {
        border-color: #9f87c4;
    }
    .lp-tpl-card input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .lp-tpl-card.is-selected {
        border-color: #5b2d90;
        background: #faf7fe;
        box-shadow: 0 4px 14px rgba(91, 45, 144, .12);
    }
    .lp-tpl-thumb {
        width: 58px;
        flex: 0 0 58px;
        border-radius: 6px;
        padding: 6px;
        border: 1px solid #dfe3eb;
        background: #f8f9fb;
    }
    .lp-tpl-thumb span {
        display: block;
        border-radius: 2px;
        margin-bottom: 4px;
    }
    .lp-tpl-thumb span:last-child {
        margin-bottom: 0;
    }
    .lp-tpl-check {
        margin-left: auto;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 12px;
        flex-shrink: 0;
    }
    .lp-tpl-card.is-selected .lp-tpl-check {
        border-color: #5b2d90;
        background: #5b2d90;
    }
    .lp-ed-card {
        border: 1px solid #e7e9f0;
        border-radius: 8px;
        margin-bottom: 14px;
        overflow: hidden;
    }
    .lp-ed-card-head {
        background: #f8f9fc;
        padding: 10px 15px;
        border-bottom: 1px solid #e7e9f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .lp-ed-card-head h6 {
        margin: 0;
        font-weight: 700;
        font-size: 14px;
        color: #2a2f3a;
    }
    .lp-ed-card-body {
        padding: 15px;
        background: #fff;
    }
    .lp-rep-row {
        background: #fafafa;
        border: 1px solid #eceef4;
        border-radius: 6px;
        padding: 10px;
        margin-bottom: 8px;
    }
</style>

<div id="editorial-fields-wrap" class="@if($selectedTemplate !== 'editorial') d-none @endif mt-3">
    <div class="alert alert-soft-primary mb-3 fs-13">
        <strong>{{ translate('Design 2 (WISEMAN Premium Editorial)') }}:</strong>
        {{ translate('All sections below are pre-filled with the exact layout & Bengali copy from your PDF. You can customize any text, images, video, specs, comparison rows, size chart, or toggle sections on/off.') }}
    </div>

    {{-- 1. Hero & Offer Settings --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>1. {{ translate('Hero, Price Badge & CTA') }}</h6>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Hero Subtitle') }}</label>
                <div class="col-sm-9">
                    <textarea name="tpl[subtitle]" rows="2" class="form-control">{{ $tpl['subtitle'] ?? '' }}</textarea>
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Hero Slider Images') }}</label>
                <div class="col-sm-9">
                    <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="true">
                        <div class="input-group-prepend">
                            <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                        </div>
                        <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                        <input type="hidden" name="tpl[hero_images]" class="selected-files" value="{{ $tpl['hero_images'] ?? '' }}">
                    </div>
                    <div class="file-preview box sm"></div>
                    <small class="form-text text-muted">{{ translate('Optional. If empty, the selected product\'s gallery photos will be used automatically.') }}</small>
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Unit Label (e.g. বক্স / পিস)') }}</label>
                <div class="col-sm-3">
                    <input type="text" name="tpl[unit_label]" class="form-control" value="{{ $tpl['unit_label'] ?? 'বক্স' }}">
                </div>
                <label class="col-sm-3 col-form-label">{{ translate('Free Delivery?') }}</label>
                <div class="col-sm-3 d-flex align-items-center">
                    <label class="aiz-switch aiz-switch-success mb-0">
                        <input type="checkbox" name="tpl[free_delivery]" value="1" @if(!empty($tpl['free_delivery'])) checked @endif>
                        <span></span>
                    </label>
                    <small class="ml-2 text-muted">{{ translate('৳0 Delivery Charge') }}</small>
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Price Delivery Badge') }}</label>
                <div class="col-sm-4">
                    <input type="text" name="tpl[delivery_badge]" class="form-control" value="{{ $tpl['delivery_badge'] ?? '' }}">
                </div>
                <label class="col-sm-2 col-form-label">{{ translate('CTA Button') }}</label>
                <div class="col-sm-3">
                    <input type="text" name="tpl[cta_text]" class="form-control" value="{{ $tpl['cta_text'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row mb-0">
                <label class="col-sm-3 col-form-label">{{ translate('CTA Subtext') }}</label>
                <div class="col-sm-5">
                    <input type="text" name="tpl[cta_subtext]" class="form-control" value="{{ $tpl['cta_subtext'] ?? '' }}">
                </div>
                <label class="col-sm-1 col-form-label">{{ translate('Sizes') }}</label>
                <div class="col-sm-3">
                    <input type="text" name="tpl[custom_sizes]" class="form-control" value="{{ $tpl['custom_sizes'] ?? 'S, M, L, XL, XXL' }}" placeholder="S, M, L, XL, XXL">
                    <small class="text-muted">{{ translate('Fallback if product has no sizes') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Trust Badges --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>2. {{ translate('Trust Badges (4 Grid Items)') }}</h6>
        </div>
        <div class="lp-ed-card-body">
            <div class="row gutters-10">
                @for($tb = 0; $tb < 4; $tb++)
                    <div class="col-md-6 mb-2">
                        <input type="text" name="tpl[trust_badges][]" class="form-control" value="{{ $trustBadges[$tb] ?? '' }}" placeholder="{{ translate('Trust badge') }} {{ $tb + 1 }}">
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 3. Why WISEMAN Features --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>3. {{ translate('Feature Cards (কেন WISEMAN?)') }}</h6>
            <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-features-list" data-template="tpl-feature-row">+ {{ translate('Add Item') }}</button>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group">
                <label>{{ translate('Section Heading') }}</label>
                <input type="text" name="tpl[features_heading]" class="form-control" value="{{ $tpl['features_heading'] ?? '' }}">
            </div>
            <div id="lp-features-list">
                @foreach(($tpl['features'] ?? []) as $idx => $feat)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-5 mb-1 mb-md-0">
                            <input type="text" name="tpl[features][{{ $idx }}][title]" class="form-control form-control-sm" value="{{ $feat['title'] ?? '' }}" placeholder="{{ translate('Title') }}">
                        </div>
                        <div class="col-md-6 mb-1 mb-md-0">
                            <input type="text" name="tpl[features][{{ $idx }}][subtitle]" class="form-control form-control-sm" value="{{ $feat['subtitle'] ?? '' }}" placeholder="{{ translate('Subtitle') }}">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 4. Fabric & Quality --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>4. {{ translate('Fabric & Quality (ফ্যাব্রিক ও কোয়ালিটি)') }}</h6>
            <div class="d-flex align-items-center">
                <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                    <input type="checkbox" name="tpl[show_fabric]" value="1" @if(!empty($tpl['show_fabric'])) checked @endif>
                    <span></span>
                </label>
                <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-fabric-list" data-template="tpl-fabric-row">+ {{ translate('Add Spec') }}</button>
            </div>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Section Heading') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="tpl[fabric_heading]" class="form-control" value="{{ $tpl['fabric_heading'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Fabric Closeup Image') }}</label>
                <div class="col-sm-9">
                    <div class="input-group" data-toggle="aizuploader" data-type="image">
                        <div class="input-group-prepend">
                            <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                        </div>
                        <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                        <input type="hidden" name="tpl[fabric_image]" class="selected-files" value="{{ $tpl['fabric_image'] ?? '' }}">
                    </div>
                    <div class="file-preview box sm"></div>
                </div>
            </div>
            <div id="lp-fabric-list">
                @foreach(($tpl['fabric_specs'] ?? []) as $idx => $spec)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-5 mb-1 mb-md-0">
                            <input type="text" name="tpl[fabric_specs][{{ $idx }}][label]" class="form-control form-control-sm" value="{{ $spec['label'] ?? '' }}" placeholder="{{ translate('Label') }}">
                        </div>
                        <div class="col-md-6 mb-1 mb-md-0">
                            <input type="text" name="tpl[fabric_specs][{{ $idx }}][value]" class="form-control form-control-sm" value="{{ $spec['value'] ?? '' }}" placeholder="{{ translate('Value') }}">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 5. Photos & Video --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>5. {{ translate('Photos & Video (ছবি ও ভিডিও)') }}</h6>
            <label class="aiz-switch aiz-switch-success mb-0">
                <input type="checkbox" name="tpl[show_media]" value="1" @if(!empty($tpl['show_media'])) checked @endif>
                <span></span>
            </label>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Section Heading') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="tpl[media_heading]" class="form-control" value="{{ $tpl['media_heading'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Video URL (YouTube / MP4)') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="tpl[video_url]" class="form-control" value="{{ $tpl['video_url'] ?? '' }}" placeholder="https://www.youtube.com/watch?v=... or .mp4 URL">
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Video Caption') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="tpl[video_caption]" class="form-control" value="{{ $tpl['video_caption'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('4 Thumbnail Images') }}</label>
                <div class="col-sm-9">
                    <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="true">
                        <div class="input-group-prepend">
                            <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                        </div>
                        <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                        <input type="hidden" name="tpl[gallery_images]" class="selected-files" value="{{ $tpl['gallery_images'] ?? '' }}">
                    </div>
                    <div class="file-preview box sm"></div>
                    <small class="form-text text-muted">{{ translate('Optional. Falls back to product photos if left empty.') }}</small>
                </div>
            </div>
            <div class="form-group row mb-0">
                <label class="col-sm-3 col-form-label">{{ translate('Thumbnail Labels') }}</label>
                <div class="col-sm-5">
                    <input type="text" name="tpl[gallery_labels]" class="form-control" value="{{ $tpl['gallery_labels'] ?? '' }}" placeholder="সামনে, পেছনে, ওয়েস্টব্যান্ড, মডেল">
                </div>
                <div class="col-sm-4">
                    <input type="text" name="tpl[media_swipe_note]" class="form-control" value="{{ $tpl['media_swipe_note'] ?? '' }}" placeholder="{{ translate('Swipe note') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Comparison Table --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>6. {{ translate('Comparison Table (WISEMAN বনাম সাধারণ)') }}</h6>
            <div class="d-flex align-items-center">
                <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                    <input type="checkbox" name="tpl[show_comparison]" value="1" @if(!empty($tpl['show_comparison'])) checked @endif>
                    <span></span>
                </label>
                <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-comp-list" data-template="tpl-comp-row">+ {{ translate('Add Row') }}</button>
            </div>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <div class="col-md-6 mb-2 mb-md-0">
                    <input type="text" name="tpl[comparison_heading]" class="form-control" value="{{ $tpl['comparison_heading'] ?? '' }}" placeholder="{{ translate('Heading') }}">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <input type="text" name="tpl[comparison_col1]" class="form-control" value="{{ $tpl['comparison_col1'] ?? 'WISEMAN' }}" placeholder="{{ translate('Our Brand') }}">
                </div>
                <div class="col-md-3">
                    <input type="text" name="tpl[comparison_col2]" class="form-control" value="{{ $tpl['comparison_col2'] ?? '' }}" placeholder="{{ translate('Others') }}">
                </div>
            </div>
            <div id="lp-comp-list">
                @foreach(($tpl['comparison_rows'] ?? []) as $idx => $crow)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-3 mb-1 mb-md-0">
                            <input type="text" name="tpl[comparison_rows][{{ $idx }}][feature]" class="form-control form-control-sm" value="{{ $crow['feature'] ?? '' }}" placeholder="{{ translate('Feature') }}">
                        </div>
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[comparison_rows][{{ $idx }}][wiseman]" class="form-control form-control-sm" value="{{ $crow['wiseman'] ?? '' }}" placeholder="{{ translate('Our Value') }}">
                        </div>
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[comparison_rows][{{ $idx }}][other]" class="form-control form-control-sm" value="{{ $crow['other'] ?? '' }}" placeholder="{{ translate('Other Value') }}">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 7. Customer Reviews --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>7. {{ translate('Customer Reviews / Screenshots (আমাদের ক্রেতারা কী বলছেন)') }}</h6>
            <div class="d-flex align-items-center">
                <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                    <input type="checkbox" name="tpl[show_reviews]" value="1" @if(!empty($tpl['show_reviews'])) checked @endif>
                    <span></span>
                </label>
                <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-reviews-list" data-template="tpl-review-row">+ {{ translate('Add Review') }}</button>
            </div>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Section Heading') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="tpl[reviews_heading]" class="form-control" value="{{ $tpl['reviews_heading'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row">
                <label class="col-sm-3 col-form-label">{{ translate('Review Screenshots') }}</label>
                <div class="col-sm-9">
                    <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="true">
                        <div class="input-group-prepend">
                            <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                        </div>
                        <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                        <input type="hidden" name="tpl[review_images]" class="selected-files" value="{{ $tpl['review_images'] ?? '' }}">
                    </div>
                    <div class="file-preview box sm"></div>
                    <small class="form-text text-muted">{{ translate('Upload customer message/comment/photo screenshots. If none uploaded, the text reviews below will display.') }}</small>
                </div>
            </div>
            <div id="lp-reviews-list">
                @foreach(($tpl['review_items'] ?? []) as $idx => $rev)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[review_items][{{ $idx }}][name]" class="form-control form-control-sm" value="{{ $rev['name'] ?? '' }}" placeholder="{{ translate('Customer Name') }}">
                        </div>
                        <div class="col-md-7 mb-1 mb-md-0">
                            <input type="text" name="tpl[review_items][{{ $idx }}][comment]" class="form-control form-control-sm" value="{{ $rev['comment'] ?? '' }}" placeholder="{{ translate('Review Text') }}">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 8. Size Chart --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>8. {{ translate('Size Chart (সাইজ চার্ট)') }}</h6>
            <div class="d-flex align-items-center">
                <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                    <input type="checkbox" name="tpl[show_size_chart]" value="1" @if(!empty($tpl['show_size_chart'])) checked @endif>
                    <span></span>
                </label>
                <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-size-list" data-template="tpl-size-row">+ {{ translate('Add Size Row') }}</button>
            </div>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <div class="col-md-3 mb-2 mb-md-0">
                    <input type="text" name="tpl[size_chart_heading]" class="form-control form-control-sm" value="{{ $tpl['size_chart_heading'] ?? '' }}" placeholder="{{ translate('Heading') }}">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <input type="text" name="tpl[size_col1_heading]" class="form-control form-control-sm" value="{{ $tpl['size_col1_heading'] ?? 'সাইজ' }}" placeholder="সাইজ">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <input type="text" name="tpl[size_col2_heading]" class="form-control form-control-sm" value="{{ $tpl['size_col2_heading'] ?? 'কোমর (ইঞ্চি)' }}" placeholder="কোমর">
                </div>
                <div class="col-md-3">
                    <input type="text" name="tpl[size_col3_heading]" class="form-control form-control-sm" value="{{ $tpl['size_col3_heading'] ?? 'লম্বা (ইঞ্চি)' }}" placeholder="লম্বা">
                </div>
            </div>
            <div id="lp-size-list">
                @foreach(($tpl['size_chart_rows'] ?? []) as $idx => $srow)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-3 mb-1 mb-md-0">
                            <input type="text" name="tpl[size_chart_rows][{{ $idx }}][size]" class="form-control form-control-sm" value="{{ $srow['size'] ?? '' }}" placeholder="S / M / L">
                        </div>
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[size_chart_rows][{{ $idx }}][col1]" class="form-control form-control-sm" value="{{ $srow['col1'] ?? '' }}" placeholder="২৮-৩০">
                        </div>
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[size_chart_rows][{{ $idx }}][col2]" class="form-control form-control-sm" value="{{ $srow['col2'] ?? '' }}" placeholder="১৪.৫">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-group row mt-2 mb-0">
                <div class="col-md-6 mb-2 mb-md-0">
                    <input type="text" name="tpl[size_tip]" class="form-control form-control-sm" value="{{ $tpl['size_tip'] ?? '' }}" placeholder="{{ translate('Measurement tip') }}">
                </div>
                <div class="col-md-6">
                    <input type="text" name="tpl[size_note]" class="form-control form-control-sm" value="{{ $tpl['size_note'] ?? '' }}" placeholder="{{ translate('Bottom advice note') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- 9. Order Form, Policy & Footer --}}
    <div class="lp-ed-card">
        <div class="lp-ed-card-head">
            <h6>9. {{ translate('Order Section, Delivery Policy & Footer') }}</h6>
            <div class="d-flex align-items-center">
                <span class="fs-12 text-muted mr-2">{{ translate('Show Policy') }}</span>
                <label class="aiz-switch aiz-switch-success mb-0 mr-2">
                    <input type="checkbox" name="tpl[show_policy]" value="1" @if(!empty($tpl['show_policy'])) checked @endif>
                    <span></span>
                </label>
                <button type="button" class="btn btn-xs btn-soft-primary lp-add-row" data-target="#lp-policy-list" data-template="tpl-policy-row">+ {{ translate('Add Policy') }}</button>
            </div>
        </div>
        <div class="lp-ed-card-body">
            <div class="form-group row">
                <div class="col-md-6 mb-2 mb-md-0">
                    <label class="fs-12">{{ translate('Order Form Heading') }}</label>
                    <input type="text" name="tpl[order_heading]" class="form-control form-control-sm" value="{{ $tpl['order_heading'] ?? '' }}">
                </div>
                <div class="col-md-6">
                    <label class="fs-12">{{ translate('Order Shipping Note') }}</label>
                    <input type="text" name="tpl[order_shipping_note]" class="form-control form-control-sm" value="{{ $tpl['order_shipping_note'] ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="fs-12">{{ translate('Policy Heading') }}</label>
                <input type="text" name="tpl[policy_heading]" class="form-control form-control-sm" value="{{ $tpl['policy_heading'] ?? '' }}">
            </div>
            <div id="lp-policy-list">
                @foreach(($tpl['policy_rows'] ?? []) as $idx => $prow)
                    <div class="lp-rep-row row gutters-5 align-items-center">
                        <div class="col-md-4 mb-1 mb-md-0">
                            <input type="text" name="tpl[policy_rows][{{ $idx }}][label]" class="form-control form-control-sm" value="{{ $prow['label'] ?? '' }}" placeholder="{{ translate('Label') }}">
                        </div>
                        <div class="col-md-7 mb-1 mb-md-0">
                            <input type="text" name="tpl[policy_rows][{{ $idx }}][value]" class="form-control form-control-sm" value="{{ $prow['value'] ?? '' }}" placeholder="{{ translate('Details') }}">
                        </div>
                        <div class="col-md-1 text-right">
                            <button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <hr class="my-3">
            <div class="form-group row">
                <div class="col-md-6 mb-2 mb-md-0">
                    <label class="fs-12">{{ translate('Bottom Dark CTA Heading') }}</label>
                    <input type="text" name="tpl[bottom_cta_heading]" class="form-control form-control-sm" value="{{ $tpl['bottom_cta_heading'] ?? '' }}">
                </div>
                <div class="col-md-6">
                    <label class="fs-12">{{ translate('Bottom CTA Delivery Badge') }}</label>
                    <input type="text" name="tpl[bottom_cta_badge]" class="form-control form-control-sm" value="{{ $tpl['bottom_cta_badge'] ?? '' }}">
                </div>
            </div>
            <div class="form-group row mb-0">
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="fs-12">{{ translate('Company Suffix') }}</label>
                    <input type="text" name="tpl[footer_company]" class="form-control form-control-sm" value="{{ $tpl['footer_company'] ?? '' }}">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="fs-12">{{ translate('Phone / WhatsApp') }}</label>
                    <input type="text" name="tpl[footer_phone]" class="form-control form-control-sm" value="{{ $tpl['footer_phone'] ?? '' }}">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="fs-12">{{ translate('Showroom Address') }}</label>
                    <input type="text" name="tpl[footer_address]" class="form-control form-control-sm" value="{{ $tpl['footer_address'] ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="fs-12">{{ translate('Copyright') }}</label>
                    <input type="text" name="tpl[footer_copyright]" class="form-control form-control-sm" value="{{ $tpl['footer_copyright'] ?? '' }}">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Repeater templates --}}
<script type="text/template" id="tpl-feature-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-5 mb-1 mb-md-0"><input type="text" name="tpl[features][__IDX__][title]" class="form-control form-control-sm" placeholder="{{ translate('Title') }}"></div>
        <div class="col-md-6 mb-1 mb-md-0"><input type="text" name="tpl[features][__IDX__][subtitle]" class="form-control form-control-sm" placeholder="{{ translate('Subtitle') }}"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
<script type="text/template" id="tpl-fabric-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-5 mb-1 mb-md-0"><input type="text" name="tpl[fabric_specs][__IDX__][label]" class="form-control form-control-sm" placeholder="{{ translate('Label') }}"></div>
        <div class="col-md-6 mb-1 mb-md-0"><input type="text" name="tpl[fabric_specs][__IDX__][value]" class="form-control form-control-sm" placeholder="{{ translate('Value') }}"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
<script type="text/template" id="tpl-comp-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-3 mb-1 mb-md-0"><input type="text" name="tpl[comparison_rows][__IDX__][feature]" class="form-control form-control-sm" placeholder="{{ translate('Feature') }}"></div>
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[comparison_rows][__IDX__][wiseman]" class="form-control form-control-sm" placeholder="{{ translate('Our Value') }}"></div>
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[comparison_rows][__IDX__][other]" class="form-control form-control-sm" placeholder="{{ translate('Other Value') }}"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
<script type="text/template" id="tpl-review-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[review_items][__IDX__][name]" class="form-control form-control-sm" placeholder="{{ translate('Customer Name') }}"></div>
        <div class="col-md-7 mb-1 mb-md-0"><input type="text" name="tpl[review_items][__IDX__][comment]" class="form-control form-control-sm" placeholder="{{ translate('Review Text') }}"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
<script type="text/template" id="tpl-size-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-3 mb-1 mb-md-0"><input type="text" name="tpl[size_chart_rows][__IDX__][size]" class="form-control form-control-sm" placeholder="S / M / L"></div>
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[size_chart_rows][__IDX__][col1]" class="form-control form-control-sm" placeholder="২৮-৩০"></div>
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[size_chart_rows][__IDX__][col2]" class="form-control form-control-sm" placeholder="১৪.৫"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
<script type="text/template" id="tpl-policy-row">
    <div class="lp-rep-row row gutters-5 align-items-center">
        <div class="col-md-4 mb-1 mb-md-0"><input type="text" name="tpl[policy_rows][__IDX__][label]" class="form-control form-control-sm" placeholder="{{ translate('Label') }}"></div>
        <div class="col-md-7 mb-1 mb-md-0"><input type="text" name="tpl[policy_rows][__IDX__][value]" class="form-control form-control-sm" placeholder="{{ translate('Details') }}"></div>
        <div class="col-md-1 text-right"><button type="button" class="btn btn-xs btn-soft-danger lp-remove-row">&times;</button></div>
    </div>
</script>
