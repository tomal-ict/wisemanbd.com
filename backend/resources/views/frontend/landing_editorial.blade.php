@php
    $defaults = \App\Models\LandingPage::defaultEditorialData($product);
    $savedTpl = is_array($landing_page->template_data) ? $landing_page->template_data : [];
    $tpl = array_replace_recursive($defaults, $savedTpl);

    foreach (['free_delivery', 'show_fabric', 'show_media', 'show_comparison', 'show_reviews', 'show_size_chart', 'show_policy'] as $bKey) {
        if (array_key_exists($bKey, $savedTpl)) {
            $tpl[$bKey] = !empty($savedTpl[$bKey]) ? 1 : 0;
        }
    }
    foreach (['features', 'fabric_specs', 'comparison_rows', 'review_items', 'size_chart_rows', 'policy_rows', 'trust_badges'] as $arrKey) {
        if (isset($savedTpl[$arrKey]) && is_array($savedTpl[$arrKey]) && count($savedTpl[$arrKey]) > 0) {
            $tpl[$arrKey] = array_values($savedTpl[$arrKey]);
        }
    }

    $bnDigits = function ($val) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        return str_replace($en, $bn, (string) $val);
    };

    $formatBnPrice = function ($amount) use ($bnDigits) {
        $num = (float) $amount;
        $formatted = fmod($num, 1) == 0.0
            ? number_format($num, 0, '.', ',')
            : number_format($num, 2, '.', ',');
        return '৳' . $bnDigits($formatted);
    };

    $parseUploadIds = function ($raw) {
        if (empty($raw)) {
            return [];
        }
        if (is_array($raw)) {
            $list = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $list = is_array($decoded) ? $decoded : explode(',', (string) $raw);
        }
        $urls = [];
        foreach ($list as $id) {
            $id = trim((string) $id);
            if ($id === '') {
                continue;
            }
            $u = \App\Models\Upload::find($id);
            if ($u && !empty($u->file_name) && file_exists(public_path($u->file_name))) {
                $url = uploaded_asset($id);
                if (!empty($url)) {
                    $urls[] = $url;
                }
            }
        }
        return array_values(array_unique($urls));
    };

    $campaignTitle = trim($landing_page->title ?: $product->getTranslation('name'));
    $unitLabel = trim((string) ($tpl['unit_label'] ?? 'বক্স')) ?: 'বক্স';
    $isFreeDelivery = !empty($tpl['free_delivery']);

    // Hero images: custom hero_images -> product photos -> product thumbnail
    $heroImages = $parseUploadIds($tpl['hero_images'] ?? '');
    if (empty($heroImages)) {
        $heroImages = $parseUploadIds($product->photos);
    }
    if (empty($heroImages) && $product->thumbnail_img) {
        $heroImages = $parseUploadIds($product->thumbnail_img);
    }
    if (empty($heroImages)) {
        $heroImages = [static_asset('assets/img/placeholder.jpg')];
    }

    // Fabric image: custom fabric_image -> 2nd hero image -> 1st hero image
    $fabricImages = $parseUploadIds($tpl['fabric_image'] ?? '');
    $fabricImageUrl = !empty($fabricImages) ? $fabricImages[0] : ($heroImages[1] ?? $heroImages[0] ?? null);

    // Media gallery thumbnails (4 slots)
    $galleryImages = $parseUploadIds($tpl['gallery_images'] ?? '');
    if (empty($galleryImages)) {
        $galleryImages = $heroImages;
    }
    $galleryLabelsRaw = array_values(array_filter(array_map('trim', explode(',', (string) ($tpl['gallery_labels'] ?? 'সামনে, পেছনে, ওয়েস্টব্যান্ড, মডেল')))));
    $mediaThumbs = [];
    $slotCount = max(4, count($galleryImages));
    $slotCount = min(4, $slotCount);
    for ($i = 0; $i < $slotCount; $i++) {
        $mediaThumbs[] = [
            'img' => $galleryImages[$i % count($galleryImages)] ?? null,
            'label' => $galleryLabelsRaw[$i] ?? ('ছবি ' . $bnDigits($i + 1)),
        ];
    }

    // Video handling (YouTube embed or direct mp4)
    $rawVideoUrl = trim((string) ($tpl['video_url'] ?? ''));
    $youtubeEmbedUrl = null;
    $isMp4Video = false;
    if ($rawVideoUrl !== '') {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $rawVideoUrl, $ym)) {
            $youtubeEmbedUrl = 'https://www.youtube.com/embed/' . $ym[1] . '?autoplay=1&rel=0';
        } elseif (preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $rawVideoUrl)) {
            $isMp4Video = true;
        }
    }

    // Review screenshot images
    $reviewScreenshots = $parseUploadIds($tpl['review_images'] ?? '');

    // Product colors & sizes
    $landingColors = json_decode((string) $product->colors);
    if (!is_array($landingColors)) {
        $landingColors = [];
    }
    $landingSizes = ($product->sizes != null && is_array(json_decode($product->sizes, true))) ? json_decode($product->sizes, true) : [];
    if (count($landingSizes) === 0 && !empty($tpl['custom_sizes'])) {
        $landingSizes = array_values(array_filter(array_map('trim', explode(',', (string) $tpl['custom_sizes']))));
    }
    $defaultSelectedSize = old('size');
    if (!$defaultSelectedSize && count($landingSizes) > 0) {
        $defaultSelectedSize = in_array('L', $landingSizes, true) ? 'L' : $landingSizes[0];
    }

    // Header logo
    $headerLogoId = get_setting('header_logo');
    $headerLogoUrl = $headerLogoId ? uploaded_asset($headerLogoId) : static_asset('assets/img/wiseman/logo.png');

    $deliveryChargeInside = $isFreeDelivery ? 0 : 60;
    $deliveryChargeOutside = $isFreeDelivery ? 0 : 120;
    $defaultDeliveryArea = old('delivery_area', 'In Dhaka City');
    if (!in_array($defaultDeliveryArea, ['In Dhaka City', 'Out Of Dhaka City'], true)) {
        $defaultDeliveryArea = 'In Dhaka City';
    }
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $campaignTitle }}</title>
    <link rel="icon" type="image/png" href="{{ get_favicon_url() }}">
    <link rel="shortcut icon" type="image/png" href="{{ get_favicon_url() }}">
    <link rel="apple-touch-icon" href="{{ static_asset('assets/img/wiseman/apple-touch-icon.png') }}?v=20261209">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @font-face {
            font-family: 'Hind Siliguri';
            src: url('{{ static_asset('assets/fonts/HindSiliguri-Regular.ttf') }}') format('truetype');
            font-display: swap;
        }

        :root {
            --ed-bg-outer: #E2DFD7;
            --ed-sand: #EFECE5;
            --ed-white: #FFFFFF;
            --ed-tint: #F6F4EE;
            --ed-ink: #18181B;
            --ed-muted: #5F5C55;
            --ed-subtle: #78746C;
            --ed-line: #E5E1D8;
            --ed-cta: #C4430B;
            --ed-cta-hover: #A93808;
            --ed-green: #0E624D;
            --ed-dark: #141518;
            --ed-footer: #101114;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: var(--ed-bg-outer);
            color: var(--ed-ink);
            font-family: 'Noto Sans Bengali', 'Hind Siliguri', 'Inter', system-ui, -apple-system, sans-serif;
            font-size: 14px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        img {
            max-width: 100%;
            display: block;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        .ed-shell {
            width: 100%;
            max-width: 520px;
            min-height: 100vh;
            margin: 0 auto;
            background: var(--ed-sand);
            box-shadow: 0 12px 44px rgba(20, 20, 20, 0.10);
            overflow-x: hidden;
        }

        /* Header */
        .ed-header {
            background: var(--ed-white);
            padding: 15px 22px;
            border-bottom: 1px solid #EBE7DF;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .ed-header a {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        .ed-header img {
            height: 30px;
            width: auto;
            object-fit: contain;
        }

        /* Alerts */
        .ed-alert {
            margin: 14px 20px 0;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: center;
        }

        .ed-alert ul {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .ed-alert.success {
            background: #E4F5EC;
            color: #0E624D;
            border: 1px solid #B7E2CE;
        }

        .ed-alert.error {
            background: #FEECEC;
            color: #9E1C1C;
            border: 1px solid #F7C2C2;
        }

        .ed-alert.notice {
            background: #FFF6DC;
            color: #7D5800;
            border: 1px solid #F2DF9F;
        }

        /* Section Containers */
        .ed-sec-sand {
            background: var(--ed-sand);
            padding: 26px 20px 28px;
        }

        .ed-sec-white {
            background: var(--ed-white);
            padding: 26px 20px 28px;
        }

        .ed-h2 {
            margin: 0 0 16px;
            font-size: 20px;
            font-weight: 800;
            line-height: 1.3;
            color: var(--ed-ink);
            letter-spacing: -0.01em;
        }

        /* 1. Hero Section */
        .ed-hero {
            padding: 18px 20px 26px;
            background: var(--ed-sand);
        }

        .ed-slider-box {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 0.96;
            border-radius: 14px;
            background: #D3CEC3;
            overflow: hidden;
            touch-action: pan-y;
        }

        .ed-slider-track {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 0.32s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .ed-slide {
            flex: 0 0 100%;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #D3CEC3;
        }

        .ed-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .ed-dots {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin: 12px 0 16px;
        }

        .ed-dot {
            width: 5px;
            height: 5px;
            padding: 0;
            border: 0;
            border-radius: 999px;
            background: #BEB9AE;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .ed-dot.active {
            width: 18px;
            background: var(--ed-ink);
        }

        .ed-hero-title {
            margin: 0 0 10px;
            font-size: 26px;
            font-weight: 800;
            line-height: 1.25;
            color: var(--ed-ink);
            letter-spacing: -0.015em;
        }

        .ed-hero-sub {
            margin: 0 0 16px;
            font-size: 14px;
            color: var(--ed-muted);
            line-height: 1.6;
        }

        .ed-price-row {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 16px;
        }

        .ed-price-main {
            font-size: 31px;
            font-weight: 800;
            line-height: 1;
            color: var(--ed-ink);
        }

        .ed-price-old {
            font-size: 16px;
            font-weight: 600;
            color: #8E8A81;
            text-decoration: line-through;
        }

        .ed-delivery-badge {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ed-cta);
        }

        .ed-cta-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 50px;
            padding: 13px 20px;
            border: 0;
            border-radius: 10px;
            background: var(--ed-cta);
            color: #FFFFFF;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.18s ease, transform 0.12s ease;
        }

        .ed-cta-btn:hover {
            background: var(--ed-cta-hover);
            color: #FFFFFF;
        }

        .ed-cta-btn:active {
            transform: scale(0.99);
        }

        .ed-cta-btn:disabled {
            background: #9B9890;
            cursor: not-allowed;
        }

        .ed-cta-subtext {
            margin: 10px 0 0;
            font-size: 12px;
            color: var(--ed-subtle);
            text-align: center;
        }

        /* 2. Trust Strip */
        .ed-trust-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 14px;
        }

        .ed-trust-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ed-ink);
            line-height: 1.35;
        }

        .ed-trust-icon {
            width: 22px;
            height: 22px;
            flex: 0 0 22px;
            color: var(--ed-green);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* 3. Feature Cards */
        .ed-feature-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .ed-feature-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 15px;
            border-radius: 10px;
            background: var(--ed-white);
        }

        .ed-check-icon {
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            margin-top: 2px;
            color: var(--ed-green);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .ed-feature-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ed-ink);
            line-height: 1.35;
        }

        .ed-feature-sub {
            margin-top: 2px;
            font-size: 12.5px;
            color: var(--ed-muted);
            line-height: 1.45;
        }

        /* 4. Fabric & Quality */
        .ed-fabric-img-wrap {
            width: 100%;
            aspect-ratio: 16 / 10;
            border-radius: 12px;
            overflow: hidden;
            background: repeating-linear-gradient(
                -45deg,
                #DFDBD1,
                #DFDBD1 8px,
                #D5D0C5 8px,
                #D5D0C5 16px
            );
            margin-bottom: 14px;
        }

        .ed-fabric-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .ed-spec-list {
            border-top: 1px solid #ECEAE3;
        }

        .ed-spec-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #ECEAE3;
            font-size: 13.5px;
        }

        .ed-spec-label {
            font-weight: 700;
            color: var(--ed-ink);
            flex: 0 0 auto;
        }

        .ed-spec-value {
            color: var(--ed-muted);
            text-align: right;
        }

        /* 5. Photos & Video */
        .ed-media-stage {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 12px;
            overflow: hidden;
            background: #D3CEC3;
            margin-bottom: 10px;
        }

        .ed-media-stage img,
        .ed-media-stage iframe,
        .ed-media-stage video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border: 0;
        }

        .ed-play-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            background: rgba(20, 20, 20, 0.14);
            border: 0;
            width: 100%;
            cursor: pointer;
            padding: 16px;
            color: var(--ed-ink);
        }

        .ed-play-circle {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: #141414;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
            transition: transform 0.16s ease;
        }

        .ed-play-overlay:hover .ed-play-circle {
            transform: scale(1.06);
        }

        .ed-play-caption {
            font-size: 12px;
            font-weight: 600;
            color: #2A2925;
            background: rgba(255, 255, 255, 0.86);
            padding: 4px 10px;
            border-radius: 999px;
            text-align: center;
        }

        .ed-thumb-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }

        .ed-thumb-btn {
            position: relative;
            aspect-ratio: 1 / 1.05;
            padding: 0;
            border: 2px solid transparent;
            border-radius: 8px;
            overflow: hidden;
            background: #D3CEC3;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }

        .ed-thumb-btn.active {
            border-color: var(--ed-ink);
        }

        .ed-thumb-btn img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .ed-thumb-label {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 14px 4px 5px;
            background: linear-gradient(transparent, rgba(16, 16, 18, 0.72));
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            line-height: 1.2;
        }

        .ed-media-note {
            margin: 10px 0 0;
            font-size: 12px;
            color: var(--ed-subtle);
            text-align: center;
        }

        /* 6. Comparison Table */
        .ed-comp-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
        }

        .ed-comp-table th {
            padding: 11px 12px;
            text-align: left;
            font-weight: 700;
            font-size: 13px;
        }

        .ed-comp-table th.col-brand {
            background: var(--ed-ink);
            color: #FFFFFF;
            border-radius: 8px 8px 0 0;
            width: 36%;
        }

        .ed-comp-table th.col-other {
            background: #E7E3DA;
            color: var(--ed-ink);
            border-radius: 8px 8px 0 0;
            width: 38%;
        }

        .ed-comp-table td {
            padding: 12px 12px;
            border-bottom: 1px solid #ECEAE3;
            vertical-align: top;
            line-height: 1.45;
        }

        .ed-comp-table td.col-feat {
            font-weight: 700;
            color: var(--ed-ink);
            padding-left: 0;
            width: 26%;
        }

        .ed-comp-table td.col-brand {
            background: var(--ed-tint);
            color: var(--ed-ink);
            font-weight: 500;
        }

        .ed-comp-table td.col-other {
            color: var(--ed-muted);
        }

        .ed-comp-table tr:last-child td {
            border-bottom: 0;
        }

        /* 7. Customer Reviews */
        .ed-reviews-stack {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .ed-review-card {
            background: var(--ed-white);
            border-radius: 12px;
            padding: 14px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        }

        .ed-review-card img {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }

        .ed-review-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .ed-review-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #E2DDD3;
            color: var(--ed-ink);
            font-weight: 700;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .ed-review-name {
            font-weight: 700;
            font-size: 13.5px;
            color: var(--ed-ink);
        }

        .ed-review-stars {
            font-size: 12px;
            color: #D97706;
            line-height: 1;
        }

        .ed-review-text {
            margin: 0;
            font-size: 13px;
            color: var(--ed-muted);
            line-height: 1.55;
        }

        /* 8. Size Chart */
        .ed-size-table-wrap {
            border: 1px solid #E8E4DC;
            border-radius: 10px;
            overflow: hidden;
        }

        .ed-size-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .ed-size-table thead th {
            background: var(--ed-ink);
            color: #FFFFFF;
            padding: 11px 10px;
            text-align: center;
            font-weight: 700;
        }

        .ed-size-table tbody tr:nth-child(odd) {
            background: var(--ed-white);
        }

        .ed-size-table tbody tr:nth-child(even) {
            background: var(--ed-tint);
        }

        .ed-size-table tbody td {
            padding: 11px 10px;
            text-align: center;
            border-top: 1px solid #ECEAE3;
            color: var(--ed-ink);
        }

        .ed-size-table tbody td:first-child {
            font-weight: 800;
        }

        .ed-size-tip {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 8px;
            background: #F4F1EA;
            font-size: 12.5px;
            color: #46443F;
        }

        .ed-size-note {
            margin: 12px 0 0;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ed-ink);
        }

        /* 9. Order Form */
        .ed-order-price-card {
            background: var(--ed-white);
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 18px;
        }

        .ed-order-price-top {
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        .ed-order-price-top strong {
            font-size: 28px;
            font-weight: 800;
            line-height: 1;
            color: var(--ed-ink);
        }

        .ed-order-price-top span {
            font-size: 13px;
            color: var(--ed-muted);
        }

        .ed-order-ship-note {
            margin-top: 6px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ed-cta);
        }

        .ed-field-block {
            margin-bottom: 15px;
        }

        .ed-field-label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 700;
            color: var(--ed-ink);
        }

        .ed-size-pills {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(56px, 1fr));
            gap: 8px;
        }

        .ed-size-pill {
            position: relative;
            margin: 0;
        }

        .ed-size-pill input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .ed-size-pill span {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 42px;
            border-radius: 8px;
            border: 1.5px solid #DFDCD4;
            background: var(--ed-white);
            color: var(--ed-ink);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .ed-size-pill input:checked + span {
            background: var(--ed-ink);
            border-color: var(--ed-ink);
            color: #FFFFFF;
        }

        .ed-color-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .ed-color-pill {
            position: relative;
            margin: 0;
        }

        .ed-color-pill input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .ed-color-swatch {
            display: inline-block;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 2px solid #D5D0C5;
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }

        .ed-color-pill input:checked + .ed-color-swatch {
            border-color: var(--ed-ink);
            transform: scale(1.1);
            box-shadow: 0 0 0 2px #FFFFFF, 0 0 0 4px var(--ed-ink);
        }

        .ed-input,
        .ed-select,
        .ed-textarea {
            display: block;
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #DDD9CF;
            border-radius: 8px;
            background: var(--ed-white);
            color: var(--ed-ink);
            font-size: 14px;
            outline: 0;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .ed-input,
        .ed-select {
            height: 46px;
        }

        .ed-textarea {
            min-height: 74px;
            resize: vertical;
        }

        .ed-input::placeholder,
        .ed-textarea::placeholder {
            color: #9C988F;
        }

        .ed-input:focus,
        .ed-select:focus,
        .ed-textarea:focus {
            border-color: var(--ed-ink);
            box-shadow: 0 0 0 2px rgba(24, 24, 27, 0.08);
        }

        .ed-area-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .ed-area-btn {
            height: 44px;
            border-radius: 8px;
            border: 1.5px solid #DFDCD4;
            background: var(--ed-white);
            color: var(--ed-ink);
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .ed-area-btn.active {
            background: var(--ed-ink);
            border-color: var(--ed-ink);
            color: #FFFFFF;
        }

        .ed-cod-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 8px;
            background: var(--ed-white);
            border: 1px solid #EAE6DC;
            font-size: 13px;
            font-weight: 600;
            color: var(--ed-ink);
            margin-bottom: 14px;
        }

        .ed-summary-box {
            background: var(--ed-white);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }

        .ed-summary-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13.5px;
            color: var(--ed-muted);
            padding: 4px 0;
        }

        .ed-summary-line .is-free {
            color: var(--ed-green);
            font-weight: 700;
        }

        .ed-summary-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 8px;
            padding-top: 10px;
            border-top: 1px solid #ECEAE3;
            font-size: 16px;
            font-weight: 800;
            color: var(--ed-ink);
        }

        .ed-variant-error {
            margin: 0 0 12px;
            padding: 9px 12px;
            border-radius: 8px;
            background: #FEECEC;
            color: #9E1C1C;
            font-size: 13px;
            font-weight: 600;
            display: none;
        }

        /* 10. Delivery & Exchange Policy */
        .ed-policy-row {
            display: grid;
            grid-template-columns: 110px minmax(0, 1fr);
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #ECEAE3;
            font-size: 13px;
            line-height: 1.5;
        }

        .ed-policy-row:last-child {
            border-bottom: 0;
        }

        .ed-policy-label {
            font-weight: 700;
            color: var(--ed-ink);
        }

        .ed-policy-value {
            color: var(--ed-muted);
        }

        /* 11. Dark Bottom CTA */
        .ed-dark-cta {
            background: var(--ed-dark);
            color: #FFFFFF;
            padding: 36px 20px 32px;
            text-align: center;
        }

        .ed-dark-cta h2 {
            margin: 0 0 14px;
            font-size: 25px;
            font-weight: 800;
            line-height: 1.25;
            color: #FFFFFF;
        }

        .ed-dark-price {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: center;
            gap: 8px;
            margin-bottom: 18px;
        }

        .ed-dark-price strong {
            font-size: 30px;
            font-weight: 800;
            line-height: 1;
            color: #FFFFFF;
        }

        .ed-dark-price span {
            font-size: 13px;
            font-weight: 600;
            color: #E08750;
        }

        .ed-dark-cta .ed-cta-subtext {
            color: #A1A1AA;
        }

        /* 12. Dark Footer */
        .ed-footer {
            background: var(--ed-footer);
            color: #D4D4D8;
            padding: 26px 20px 30px;
            border-top: 1px solid #24252B;
            font-size: 12.5px;
            line-height: 1.65;
        }

        .ed-footer-brand {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 14px;
        }

        .ed-footer-brand strong {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 3px;
            color: #FFFFFF;
        }

        .ed-footer-brand span {
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            color: #A1A1AA;
        }

        .ed-footer-info p {
            margin: 0 0 4px;
        }

        .ed-footer-info a {
            color: #E4E4E7;
            text-decoration: none;
        }

        .ed-footer-links {
            margin: 14px 0 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .ed-footer-links a {
            color: #E4E4E7;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .ed-footer-copy {
            padding-top: 14px;
            border-top: 1px solid #222329;
            color: #A1A1AA;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <main class="ed-shell">
        {{-- Top Logo Header --}}
        <header class="ed-header">
            <a href="{{ route('home') }}">
                <img src="{{ $headerLogoUrl }}" alt="{{ get_setting('website_name', 'WISEMAN') }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/wiseman/logo.png') }}';">
            </a>
        </header>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="ed-alert success" id="ed-status-alert">{{ session('success') }}</div>
        @endif

        @if(session('error') || (isset($errors) && $errors->any()))
            <div class="ed-alert error" id="ed-status-alert">
                @if(session('error'))
                    {{ session('error') }}
                @elseif(isset($errors) && $errors->any())
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if(!$campaign_open)
            <div class="ed-alert notice">এই অফারটি বর্তমানে সক্রিয় নেই।</div>
        @endif

        {{-- 1. Hero Section --}}
        <section class="ed-hero">
            <div class="ed-slider-box" id="edHeroSlider">
                <div class="ed-slider-track" id="edHeroTrack">
                    @foreach($heroImages as $hImg)
                        <div class="ed-slide">
                            <img src="{{ $hImg }}" alt="{{ $campaignTitle }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="ed-dots" id="edHeroDots" aria-label="Slider indicators">
                @foreach($heroImages as $dIdx => $hImg)
                    <button type="button" class="ed-dot @if($dIdx === 0) active @endif" data-slide-to="{{ $dIdx }}" aria-label="Slide {{ $dIdx + 1 }}"></button>
                @endforeach
            </div>

            <h1 class="ed-hero-title">{{ $campaignTitle }}</h1>
            @if(!empty($tpl['subtitle']))
                <p class="ed-hero-sub">{{ $tpl['subtitle'] }}</p>
            @endif

            <div class="ed-price-row">
                <strong class="ed-price-main">{{ $formatBnPrice($discounted_price) }}</strong>
                @if($landing_page->discount > 0 && $base_price > $discounted_price)
                    <del class="ed-price-old">{{ $formatBnPrice($base_price) }}</del>
                @endif
                @if(!empty($tpl['delivery_badge']))
                    <span class="ed-delivery-badge">{{ $tpl['delivery_badge'] }}</span>
                @endif
            </div>

            <a href="#landing-order" class="ed-cta-btn" data-scroll-order>{{ $tpl['cta_text'] ?: 'এখনই অর্ডার করুন' }}</a>
            @if(!empty($tpl['cta_subtext']))
                <p class="ed-cta-subtext">{{ $tpl['cta_subtext'] }}</p>
            @endif
        </section>

        {{-- 2. Trust Badges --}}
        @php
            $trustBadges = array_values($tpl['trust_badges'] ?? []);
            $trustIcons = [
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>',
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="5" width="14" height="11" rx="1.5"/><path d="M15 9h4l4 4v3h-8z"/><circle cx="5.5" cy="18" r="2"/><circle cx="18.5" cy="18" r="2"/></svg>',
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7.5" cy="7.5" r="1.3" fill="currentColor" stroke="none"/></svg>',
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/></svg>',
            ];
        @endphp
        @if(count($trustBadges) > 0)
            <section class="ed-sec-white">
                <div class="ed-trust-grid">
                    @foreach($trustBadges as $tbIdx => $tbText)
                        <div class="ed-trust-item">
                            <span class="ed-trust-icon">{!! $trustIcons[$tbIdx % 4] !!}</span>
                            <span>{{ $tbText }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. Feature Cards (কেন WISEMAN বক্সার?) --}}
        @if(!empty($tpl['features']) && is_array($tpl['features']))
            <section class="ed-sec-sand">
                <h2 class="ed-h2">{{ $tpl['features_heading'] ?: 'কেন WISEMAN বক্সার?' }}</h2>
                <div class="ed-feature-stack">
                    @foreach($tpl['features'] as $feat)
                        <div class="ed-feature-card">
                            <span class="ed-check-icon">
                                <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M8.5 12.5l2.3 2.3 4.8-4.8"/>
                                </svg>
                            </span>
                            <div>
                                <div class="ed-feature-title">{{ $feat['title'] ?? '' }}</div>
                                @if(!empty($feat['subtitle']))
                                    <div class="ed-feature-sub">{{ $feat['subtitle'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4. Fabric & Quality --}}
        @if(!empty($tpl['show_fabric']))
            <section class="ed-sec-white">
                <h2 class="ed-h2">{{ $tpl['fabric_heading'] ?: 'ফ্যাব্রিক ও কোয়ালিটি' }}</h2>
                <div class="ed-fabric-img-wrap">
                    @if($fabricImageUrl)
                        <img src="{{ $fabricImageUrl }}" alt="{{ $tpl['fabric_heading'] ?: 'ফ্যাব্রিক ও কোয়ালিটি' }}" onerror="this.style.display='none'">
                    @endif
                </div>
                @if(!empty($tpl['fabric_specs']) && is_array($tpl['fabric_specs']))
                    <div class="ed-spec-list">
                        @foreach($tpl['fabric_specs'] as $spec)
                            <div class="ed-spec-row">
                                <span class="ed-spec-label">{{ $spec['label'] ?? '' }}</span>
                                <span class="ed-spec-value">{{ $spec['value'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- 5. Photos & Video --}}
        @if(!empty($tpl['show_media']))
            <section class="ed-sec-sand">
                <h2 class="ed-h2">{{ $tpl['media_heading'] ?: 'ছবি ও ভিডিও' }}</h2>
                <div class="ed-media-stage" id="edMediaStage"
                    data-video-type="{{ $youtubeEmbedUrl ? 'youtube' : ($isMp4Video ? 'mp4' : 'none') }}"
                    data-video-src="{{ $youtubeEmbedUrl ?: ($isMp4Video ? $rawVideoUrl : '') }}"
                    data-poster="{{ $mediaThumbs[0]['img'] ?? $heroImages[0] }}">
                    <img id="edMediaMainImg" src="{{ $mediaThumbs[0]['img'] ?? $heroImages[0] }}" alt="{{ $campaignTitle }}">
                    @if($youtubeEmbedUrl || $isMp4Video)
                        <button type="button" class="ed-play-overlay" id="edPlayBtn" aria-label="Play video">
                            <span class="ed-play-circle">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                            @if(!empty($tpl['video_caption']))
                                <span class="ed-play-caption">{{ $tpl['video_caption'] }}</span>
                            @endif
                        </button>
                    @endif
                </div>

                @if(count($mediaThumbs) > 0)
                    <div class="ed-thumb-grid">
                        @foreach($mediaThumbs as $mIdx => $thumb)
                            <button type="button" class="ed-thumb-btn @if($mIdx === 0) active @endif" data-media-src="{{ $thumb['img'] }}" data-media-index="{{ $mIdx }}">
                                @if(!empty($thumb['img']))
                                    <img src="{{ $thumb['img'] }}" alt="{{ $thumb['label'] }}">
                                @endif
                                <span class="ed-thumb-label">{{ $thumb['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @if(!empty($tpl['media_swipe_note']))
                    <p class="ed-media-note">{{ $tpl['media_swipe_note'] }}</p>
                @endif
            </section>
        @endif

        {{-- 6. Comparison Table --}}
        @if(!empty($tpl['show_comparison']) && !empty($tpl['comparison_rows']))
            <section class="ed-sec-white">
                <h2 class="ed-h2">{{ $tpl['comparison_heading'] ?: 'WISEMAN বনাম সাধারণ বক্সার' }}</h2>
                <table class="ed-comp-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th class="col-brand">{{ $tpl['comparison_col1'] ?: 'WISEMAN' }}</th>
                            <th class="col-other">{{ $tpl['comparison_col2'] ?: 'সাধারণ বক্সার' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tpl['comparison_rows'] as $crow)
                            <tr>
                                <td class="col-feat">{{ $crow['feature'] ?? '' }}</td>
                                <td class="col-brand">{{ $crow['wiseman'] ?? '' }}</td>
                                <td class="col-other">{{ $crow['other'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        {{-- 7. Customer Reviews --}}
        @if(!empty($tpl['show_reviews']) && (count($reviewScreenshots) > 0 || !empty($tpl['review_items'])))
            <section class="ed-sec-sand">
                <h2 class="ed-h2">{{ $tpl['reviews_heading'] ?: 'আমাদের ক্রেতারা কী বলছেন' }}</h2>
                <div class="ed-reviews-stack">
                    @if(count($reviewScreenshots) > 0)
                        @foreach($reviewScreenshots as $rImg)
                            <div class="ed-review-card">
                                <img src="{{ $rImg }}" alt="ক্রেতার মতামত">
                            </div>
                        @endforeach
                    @else
                        @foreach(($tpl['review_items'] ?? []) as $rev)
                            <div class="ed-review-card">
                                <div class="ed-review-head">
                                    <span class="ed-review-avatar">{{ mb_substr(trim((string) ($rev['name'] ?? 'ক')), 0, 1) }}</span>
                                    <div>
                                        <div class="ed-review-name">{{ $rev['name'] ?? '' }}</div>
                                        <div class="ed-review-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                                    </div>
                                </div>
                                <p class="ed-review-text">{{ $rev['comment'] ?? '' }}</p>
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>
        @endif

        {{-- 8. Size Chart --}}
        @if(!empty($tpl['show_size_chart']) && !empty($tpl['size_chart_rows']))
            <section class="ed-sec-white">
                <h2 class="ed-h2">{{ $tpl['size_chart_heading'] ?: 'সাইজ চার্ট' }}</h2>
                <div class="ed-size-table-wrap">
                    <table class="ed-size-table">
                        <thead>
                            <tr>
                                <th>{{ $tpl['size_col1_heading'] ?: 'সাইজ' }}</th>
                                <th>{{ $tpl['size_col2_heading'] ?: 'কোমর (ইঞ্চি)' }}</th>
                                <th>{{ $tpl['size_col3_heading'] ?: 'লম্বা (ইঞ্চি)' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tpl['size_chart_rows'] as $srow)
                                <tr>
                                    <td>{{ $srow['size'] ?? '' }}</td>
                                    <td>{{ $srow['col1'] ?? '' }}</td>
                                    <td>{{ $srow['col2'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if(!empty($tpl['size_tip']))
                    <div class="ed-size-tip">
                        <span style="color:var(--ed-green);display:inline-flex;flex-shrink:0;">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="10" rx="1.5"/><path d="M6 7v4M10 7v3M14 7v4M18 7v3"/></svg>
                        </span>
                        <span>{{ $tpl['size_tip'] }}</span>
                    </div>
                @endif

                @if(!empty($tpl['size_note']))
                    <p class="ed-size-note">{{ $tpl['size_note'] }}</p>
                @endif
            </section>
        @endif

        {{-- 9. Order Form --}}
        <section id="landing-order" class="ed-sec-sand">
            <h2 class="ed-h2">{{ $tpl['order_heading'] ?: 'অর্ডার করতে ফর্মটি পূরণ করুন' }}</h2>

            <div class="ed-order-price-card">
                <div class="ed-order-price-top">
                    <strong>{{ $formatBnPrice($discounted_price) }}</strong>
                    <span>প্রতি {{ $unitLabel }}</span>
                </div>
                @if(!empty($tpl['order_shipping_note']))
                    <div class="ed-order-ship-note">{{ $tpl['order_shipping_note'] }}</div>
                @endif
            </div>

            <form action="{{ route('landing_page.order', $landing_page->id) }}"
                  method="POST"
                  id="edOrderForm"
                  data-unit-price="{{ (float) $discounted_price }}"
                  data-unit-label="{{ $unitLabel }}"
                  data-free-delivery="{{ $isFreeDelivery ? '1' : '0' }}"
                  data-landing-id="{{ $landing_page->id }}"
                  data-partial-url="{{ route('landing_page.partial_order', $landing_page->id) }}">
                @csrf
                <input type="hidden" name="partial_id" id="ed-partial-id">
                <input type="hidden" name="delivery_area" id="ed-delivery-area" value="{{ $defaultDeliveryArea }}">

                @if(count($landingColors) > 0)
                    <div class="ed-field-block">
                        <span class="ed-field-label">কালার বেছে নিন</span>
                        <div class="ed-color-pills">
                            @foreach($landingColors as $cIdx => $cCode)
                                @php
                                    $cModel = \App\Models\Color::where('code', $cCode)->first();
                                    $cName = $cModel ? $cModel->name : $cCode;
                                    $cChecked = old('color') ? (old('color') == $cName) : ($cIdx === 0);
                                @endphp
                                <label class="ed-color-pill" title="{{ $cName }}">
                                    <input type="radio" name="color" value="{{ $cName }}" @if($cChecked) checked @endif>
                                    <span class="ed-color-swatch" style="background: {{ $cCode }};"></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(count($landingSizes) > 0)
                    <div class="ed-field-block">
                        <span class="ed-field-label">সাইজ বেছে নিন</span>
                        <div class="ed-size-pills">
                            @foreach($landingSizes as $lSize)
                                <label class="ed-size-pill">
                                    <input type="radio" name="size" value="{{ $lSize }}" @if($defaultSelectedSize == $lSize) checked @endif>
                                    <span>{{ $lSize }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="ed-field-block">
                    <label class="ed-field-label" for="ed-quantity">পরিমাণ ({{ $unitLabel }})</label>
                    <select id="ed-quantity" name="quantity" class="ed-select">
                        @for($q = 1; $q <= 10; $q++)
                            <option value="{{ $q }}" @if((int) old('quantity', 1) === $q) selected @endif>{{ $bnDigits($q) }} {{ $unitLabel }}</option>
                        @endfor
                    </select>
                </div>

                <div class="ed-field-block">
                    <label class="ed-field-label" for="ed-name">আপনার নাম</label>
                    <input id="ed-name" type="text" name="name" class="ed-input" value="{{ old('name') }}" placeholder="নাম লিখুন" required>
                </div>

                <div class="ed-field-block">
                    <label class="ed-field-label" for="ed-phone">মোবাইল নম্বর</label>
                    <input id="ed-phone" type="tel" name="phone" class="ed-input" value="{{ old('phone') }}" placeholder="০১XXXXXXXXX" required>
                </div>

                <div class="ed-field-block">
                    <label class="ed-field-label" for="ed-address">পূর্ণ ঠিকানা</label>
                    <textarea id="ed-address" name="address" class="ed-textarea" placeholder="এলাকা, থানা, জেলা" required>{{ old('address') }}</textarea>
                </div>

                <div class="ed-field-block">
                    <span class="ed-field-label">ডেলিভারি এলাকা</span>
                    <div class="ed-area-grid">
                        <button type="button" class="ed-area-btn @if($defaultDeliveryArea === 'In Dhaka City') active @endif" data-area="In Dhaka City" data-charge="{{ $deliveryChargeInside }}">ঢাকার ভেতরে</button>
                        <button type="button" class="ed-area-btn @if($defaultDeliveryArea === 'Out Of Dhaka City') active @endif" data-area="Out Of Dhaka City" data-charge="{{ $deliveryChargeOutside }}">ঢাকার বাইরে</button>
                    </div>
                </div>

                <div class="ed-cod-box">
                    <span class="ed-check-icon" style="margin-top:0;">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M8.5 12.5l2.3 2.3 4.8-4.8"/>
                        </svg>
                    </span>
                    <span>ক্যাশ অন ডেলিভারি (পণ্য হাতে পেয়ে টাকা দিন)</span>
                </div>

                <div class="ed-summary-box">
                    <div class="ed-summary-line">
                        <span id="ed-summary-qty-label">প্রডাক্ট মূল্য (১ {{ $unitLabel }})</span>
                        <span id="ed-summary-subtotal">{{ $formatBnPrice($discounted_price) }}</span>
                    </div>
                    <div class="ed-summary-line">
                        <span>ডেলিভারি চার্জ</span>
                        <span id="ed-summary-charge" class="@if($isFreeDelivery) is-free @endif">{{ $isFreeDelivery ? 'ফ্রি' : $formatBnPrice($defaultDeliveryArea === 'In Dhaka City' ? $deliveryChargeInside : $deliveryChargeOutside) }}</span>
                    </div>
                    <div class="ed-summary-total">
                        <span>মোট</span>
                        <span id="ed-summary-total">{{ $formatBnPrice($discounted_price + ($isFreeDelivery ? 0 : ($defaultDeliveryArea === 'In Dhaka City' ? $deliveryChargeInside : $deliveryChargeOutside))) }}</span>
                    </div>
                </div>

                <div class="ed-variant-error" id="ed-variant-error"></div>

                <button type="submit" class="ed-cta-btn" @if(!$campaign_open) disabled @endif>অর্ডার কনফার্ম করুন</button>
                <p class="ed-cta-subtext">অর্ডারের পর আমাদের টিম ফোন করে কনফার্ম করবে। আপনার তথ্য শুধু ডেলিভারির কাজেই ব্যবহার হবে।</p>
            </form>
        </section>

        {{-- 10. Delivery & Exchange Policy --}}
        @if(!empty($tpl['show_policy']) && !empty($tpl['policy_rows']))
            <section class="ed-sec-white">
                <h2 class="ed-h2">{{ $tpl['policy_heading'] ?: 'ডেলিভারি ও এক্সচেঞ্জ' }}</h2>
                <div>
                    @foreach($tpl['policy_rows'] as $prow)
                        <div class="ed-policy-row">
                            <span class="ed-policy-label">{{ $prow['label'] ?? '' }}</span>
                            <span class="ed-policy-value">{{ $prow['value'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 11. Dark Bottom CTA --}}
        <section class="ed-dark-cta">
            <h2>{{ $tpl['bottom_cta_heading'] ?: 'আজই আরামটা বদলে ফেলুন' }}</h2>
            <div class="ed-dark-price">
                <strong>{{ $formatBnPrice($discounted_price) }}</strong>
                @if(!empty($tpl['bottom_cta_badge']))
                    <span>{{ $tpl['bottom_cta_badge'] }}</span>
                @endif
            </div>
            <a href="#landing-order" class="ed-cta-btn" data-scroll-order>{{ $tpl['cta_text'] ?: 'এখনই অর্ডার করুন' }}</a>
            @if(!empty($tpl['cta_subtext']))
                <p class="ed-cta-subtext">{{ $tpl['cta_subtext'] }}</p>
            @endif
        </section>

        {{-- 12. Dark Footer --}}
        <footer class="ed-footer">
            <div class="ed-footer-brand">
                <strong>WISEMAN</strong>
                @if(!empty($tpl['footer_company']))
                    <span>{{ $tpl['footer_company'] }}</span>
                @endif
            </div>
            <div class="ed-footer-info">
                @if(!empty($tpl['footer_phone']))
                    <p>ফোন / হোয়াটসঅ্যাপ: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $tpl['footer_phone']) }}">{{ $tpl['footer_phone'] }}</a></p>
                @endif
                @if(!empty($tpl['footer_address']))
                    <p>শোরুম: {{ $tpl['footer_address'] }}</p>
                @endif
            </div>
            <div class="ed-footer-links">
                <a href="{{ route('returnpolicy') }}">এক্সচেঞ্জ পলিসি</a>
                <span>&middot;</span>
                <a href="{{ route('privacypolicy') }}">প্রাইভেসি পলিসি</a>
            </div>
            <div class="ed-footer-copy">
                {{ $tpl['footer_copyright'] ?: ('© ' . $bnDigits(date('Y')) . ' WISEMAN Innovations Ltd.') }}
            </div>
        </footer>
    </main>

    <script>
        (function () {
            function toEnDigits(str) {
                var bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
                return String(str || '').replace(/[০-৯]/g, function (d) {
                    return String(bn.indexOf(d));
                });
            }

            function toBnDigits(str) {
                var bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
                return String(str || '').replace(/[0-9]/g, function (d) {
                    return bn[Number(d)];
                });
            }

            function formatBnPrice(amount) {
                var num = Number(amount) || 0;
                var fixed = (num % 1 === 0)
                    ? num.toLocaleString('en-US', { maximumFractionDigits: 0 })
                    : num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                return '৳' + toBnDigits(fixed);
            }

            // Scroll to alert on reload if any
            var statusAlert = document.getElementById('ed-status-alert');
            if (statusAlert) {
                statusAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            // Smooth scroll CTAs
            document.querySelectorAll('[data-scroll-order]').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    var target = document.getElementById('landing-order');
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            // Hero Slider with dots & touch swipe
            var slider = document.getElementById('edHeroSlider');
            var track = document.getElementById('edHeroTrack');
            var dots = Array.prototype.slice.call(document.querySelectorAll('#edHeroDots .ed-dot'));
            if (slider && track && dots.length > 1) {
                var currentSlide = 0;
                var totalSlides = dots.length;

                function goToSlide(idx) {
                    currentSlide = (idx + totalSlides) % totalSlides;
                    track.style.transform = 'translateX(-' + (currentSlide * 100) + '%)';
                    dots.forEach(function (dot, i) {
                        dot.classList.toggle('active', i === currentSlide);
                    });
                }

                dots.forEach(function (dot) {
                    dot.addEventListener('click', function () {
                        goToSlide(Number(dot.getAttribute('data-slide-to')) || 0);
                    });
                });

                var touchStartX = 0;
                slider.addEventListener('touchstart', function (e) {
                    touchStartX = e.touches[0].clientX;
                }, { passive: true });

                slider.addEventListener('touchend', function (e) {
                    var dx = e.changedTouches[0].clientX - touchStartX;
                    if (Math.abs(dx) > 36) {
                        goToSlide(dx < 0 ? currentSlide + 1 : currentSlide - 1);
                    }
                }, { passive: true });
            }

            // Photos & Video Interactive Stage
            var mediaStage = document.getElementById('edMediaStage');
            var thumbBtns = Array.prototype.slice.call(document.querySelectorAll('.ed-thumb-btn'));
            if (mediaStage) {
                var videoType = mediaStage.getAttribute('data-video-type');
                var videoSrc = mediaStage.getAttribute('data-video-src');
                var playBtn = document.getElementById('edPlayBtn');

                function bindPlayButton() {
                    var btn = document.getElementById('edPlayBtn');
                    if (!btn) return;
                    btn.addEventListener('click', function () {
                        if (videoType === 'youtube' && videoSrc) {
                            mediaStage.innerHTML = '<iframe src="' + videoSrc + '" allow="autoplay; encrypted-media" allowfullscreen></iframe>';
                        } else if (videoType === 'mp4' && videoSrc) {
                            mediaStage.innerHTML = '<video src="' + videoSrc + '" controls autoplay playsinline></video>';
                        }
                    });
                }
                bindPlayButton();

                thumbBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        thumbBtns.forEach(function (b) { b.classList.remove('active'); });
                        btn.classList.add('active');
                        var imgSrc = btn.getAttribute('data-media-src');
                        if (imgSrc) {
                            mediaStage.innerHTML = '<img src="' + imgSrc + '" alt="">';
                        }
                    });
                });
            }

            // Order Form Live Totals & Delivery Area Toggle
            var form = document.getElementById('edOrderForm');
            if (!form) return;

            var unitPrice = Number(form.getAttribute('data-unit-price')) || 0;
            var unitLabel = form.getAttribute('data-unit-label') || 'বক্স';
            var isFreeDelivery = form.getAttribute('data-free-delivery') === '1';
            var qtySelect = document.getElementById('ed-quantity');
            var areaInput = document.getElementById('ed-delivery-area');
            var areaBtns = Array.prototype.slice.call(form.querySelectorAll('.ed-area-btn'));
            var qtyLabelEl = document.getElementById('ed-summary-qty-label');
            var subtotalEl = document.getElementById('ed-summary-subtotal');
            var chargeEl = document.getElementById('ed-summary-charge');
            var totalEl = document.getElementById('ed-summary-total');

            function currentCharge() {
                if (isFreeDelivery) return 0;
                var activeBtn = form.querySelector('.ed-area-btn.active');
                return activeBtn ? (Number(activeBtn.getAttribute('data-charge')) || 0) : 0;
            }

            function refreshOrderTotals() {
                var qty = Math.max(1, parseInt(qtySelect ? qtySelect.value : '1', 10) || 1);
                var sub = unitPrice * qty;
                var charge = currentCharge();
                var total = sub + charge;

                if (qtyLabelEl) {
                    qtyLabelEl.textContent = 'প্রডাক্ট মূল্য (' + toBnDigits(qty) + ' ' + unitLabel + ')';
                }
                if (subtotalEl) {
                    subtotalEl.textContent = formatBnPrice(sub);
                }
                if (chargeEl) {
                    chargeEl.textContent = charge === 0 ? 'ফ্রি' : formatBnPrice(charge);
                    chargeEl.classList.toggle('is-free', charge === 0);
                }
                if (totalEl) {
                    totalEl.textContent = formatBnPrice(total);
                }
            }

            areaBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    areaBtns.forEach(function (b) { b.classList.remove('active'); });
                    btn.classList.add('active');
                    if (areaInput) {
                        areaInput.value = btn.getAttribute('data-area') || 'In Dhaka City';
                    }
                    refreshOrderTotals();
                    stash(readValues());
                    scheduleSave();
                });
            });

            if (qtySelect) {
                qtySelect.addEventListener('change', function () {
                    refreshOrderTotals();
                    stash(readValues());
                    scheduleSave();
                });
            }

            refreshOrderTotals();

            // Partial Order Persistence (matches LandingPageController::save_partial_order)
            var storageKey = 'landing_partial_' + form.getAttribute('data-landing-id');
            var partialUrl = form.getAttribute('data-partial-url');
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
            var partialIdInput = document.getElementById('ed-partial-id');
            var nameInput = document.getElementById('ed-name');
            var phoneInput = document.getElementById('ed-phone');
            var addressInput = document.getElementById('ed-address');
            var successShown = !!document.querySelector('.ed-alert.success');

            function readStored() {
                try {
                    return JSON.parse(localStorage.getItem(storageKey)) || null;
                } catch (e) {
                    return null;
                }
            }

            function stash(values) {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(values));
                } catch (e) {}
            }

            function readValues() {
                var colorChecked = form.querySelector('input[name="color"]:checked');
                var sizeChecked = form.querySelector('input[name="size"]:checked');
                var values = {
                    name: nameInput ? nameInput.value : '',
                    phone: phoneInput ? toEnDigits(phoneInput.value) : '',
                    address: addressInput ? addressInput.value : '',
                    delivery_area: areaInput ? areaInput.value : 'In Dhaka City',
                    quantity: qtySelect ? qtySelect.value : '1',
                    color: colorChecked ? colorChecked.value : '',
                    size: sizeChecked ? sizeChecked.value : ''
                };
                var stored = readStored();
                if (stored && stored.partial_id) {
                    values.partial_id = stored.partial_id;
                }
                return values;
            }

            function hasValidPhone() {
                var phone = phoneInput ? toEnDigits(phoneInput.value) : '';
                return phone.replace(/[^0-9]/g, '').length >= 11;
            }

            function buildBody(values) {
                var body = new FormData();
                body.append('name', values.name);
                body.append('phone', values.phone);
                body.append('address', values.address);
                body.append('delivery_area', values.delivery_area);
                body.append('quantity', values.quantity);
                if (values.color) body.append('color', values.color);
                if (values.size) body.append('size', values.size);
                if (values.partial_id) body.append('partial_id', values.partial_id);
                return body;
            }

            function persistPartial(keepalive) {
                if (!hasValidPhone()) return;
                var values = readValues();
                fetch(partialUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: !!keepalive,
                    body: buildBody(values),
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                }).then(function (r) {
                    return r.json();
                }).then(function (data) {
                    if (data && data.ok && data.id) {
                        values.partial_id = String(data.id);
                        if (partialIdInput) {
                            partialIdInput.value = values.partial_id;
                        }
                        stash(values);
                    }
                }).catch(function () {});
            }

            var saveTimer = null;
            function scheduleSave() {
                if (saveTimer) window.clearTimeout(saveTimer);
                saveTimer = window.setTimeout(function () {
                    persistPartial(false);
                }, 1500);
            }

            if (successShown) {
                try { localStorage.removeItem(storageKey); } catch (e) {}
                if (partialIdInput) partialIdInput.value = '';
            }

            var stored = readStored();
            if (stored && !successShown) {
                if (nameInput && !nameInput.value && stored.name) nameInput.value = stored.name;
                if (phoneInput && !phoneInput.value && stored.phone) phoneInput.value = stored.phone;
                if (addressInput && !addressInput.value && stored.address) addressInput.value = stored.address;
                if (qtySelect && stored.quantity) {
                    qtySelect.value = stored.quantity;
                    refreshOrderTotals();
                }
                if (stored.partial_id && partialIdInput) partialIdInput.value = stored.partial_id;
            }

            [nameInput, phoneInput, addressInput].forEach(function (field) {
                if (!field) return;
                field.addEventListener('input', function () {
                    stash(readValues());
                    scheduleSave();
                });
                field.addEventListener('change', function () {
                    stash(readValues());
                    scheduleSave();
                });
            });

            window.addEventListener('pagehide', function () {
                if (hasValidPhone()) persistPartial(true);
            });

            form.addEventListener('submit', function (event) {
                var errorBox = document.getElementById('ed-variant-error');
                if (errorBox) errorBox.style.display = 'none';

                if (phoneInput) {
                    var normalizedPhone = toEnDigits(phoneInput.value).replace(/[^0-9+]/g, '');
                    if (normalizedPhone.replace(/[^0-9]/g, '').length < 10) {
                        event.preventDefault();
                        if (errorBox) {
                            errorBox.textContent = 'সঠিক মোবাইল নম্বর দিন (কমপক্ষে ১১ ডিজিট)।';
                            errorBox.style.display = 'block';
                        }
                        phoneInput.focus();
                        return;
                    }
                    phoneInput.value = normalizedPhone;
                }

                var colorInputs = form.querySelectorAll('input[name="color"]');
                var sizeInputs = form.querySelectorAll('input[name="size"]');
                var missing = [];
                if (colorInputs.length && !form.querySelector('input[name="color"]:checked')) {
                    missing.push('কালার');
                }
                if (sizeInputs.length && !form.querySelector('input[name="size"]:checked')) {
                    missing.push('সাইজ');
                }
                if (missing.length) {
                    event.preventDefault();
                    if (errorBox) {
                        errorBox.textContent = 'আপনাকে ' + missing.join(' ও ') + ' সিলেক্ট করতে হবে।';
                        errorBox.style.display = 'block';
                    }
                }
            });
        })();
    </script>
</body>
</html>
