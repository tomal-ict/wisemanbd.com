@php
    $selectedTemplate = old('template', isset($landing_page) ? ($landing_page->template ?: 'classic') : 'classic');
@endphp

<div class="form-group row">
    <label class="col-sm-3 control-label">{{ translate('Landing Page Design') }} <span class="text-danger fs-12">*</span></label>
    <div class="col-sm-9">
        <div class="lp-tpl-grid">
            <label class="lp-tpl-card @if($selectedTemplate === 'classic') is-selected @endif">
                <input type="radio" name="template" value="classic" @if($selectedTemplate === 'classic') checked @endif>
                <div class="lp-tpl-thumb">
                    <span style="height:8px;background:#08ab10;"></span>
                    <span style="height:22px;background:#e6f6e7;border:1px solid #08ab10;"></span>
                    <span style="height:7px;background:#f31313;width:65%;margin-left:auto;margin-right:auto;"></span>
                    <span style="height:10px;background:#e2e8f0;"></span>
                </div>
                <div>
                    <div class="fw-700 fs-14 text-dark">{{ translate('Design 1: Classic Offer') }}</div>
                    <div class="fs-12 text-muted mt-1">{{ translate('বর্তমান সবুজ ও লাল অফার ল্যান্ডিং পেজ (কাউন্টডাউনসহ)।') }}</div>
                </div>
                <span class="lp-tpl-check"><i class="las la-check"></i></span>
            </label>

            <label class="lp-tpl-card @if($selectedTemplate === 'editorial') is-selected @endif">
                <input type="radio" name="template" value="editorial" @if($selectedTemplate === 'editorial') checked @endif>
                <div class="lp-tpl-thumb" style="background:#efece5;">
                    <span style="height:6px;background:#5b2d90;width:55%;"></span>
                    <span style="height:22px;background:#d5d0c5;"></span>
                    <span style="height:7px;background:#c4430b;"></span>
                    <span style="height:10px;background:#141518;"></span>
                </div>
                <div>
                    <div class="fw-700 fs-14 text-dark">{{ translate('Design 2: WISEMAN Editorial (PDF)') }}</div>
                    <div class="fs-12 text-muted mt-1">{{ translate('নতুন প্রিমিয়াম ডিজাইন: ফিচার, ফ্যাব্রিক, তুলনা, সাইজ চার্ট ও অর্ডার ফর্ম।') }}</div>
                </div>
                <span class="lp-tpl-check"><i class="las la-check"></i></span>
            </label>
        </div>
    </div>
</div>
