@extends('backend.layouts.app')

@section('content')

<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="h3 mb-1">{{ translate('Homepage Customer Reviews') }}</h1>
            <p class="text-muted mb-0 fs-13">{{ translate('Turn the homepage Reviews section ON/OFF anytime and manually add, edit, or remove customer reviews.') }}</p>
        </div>
        <div class="col-md-4 text-md-right mt-2 mt-md-0">
            <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-soft-primary">
                <i class="las la-external-link-alt"></i> {{ translate('Preview Storefront') }}
            </a>
        </div>
    </div>
</div>

<form action="{{ route('admin.home_reviews.update') }}" method="POST" id="homeReviewsForm">
    @csrf

    <!-- ON / OFF Master Switch & Section Heading -->
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0 h6">{{ translate('Reviews Section Visibility & Heading') }}</h5>
            <div class="d-flex align-items-center">
                <span class="mr-2 fw-600 fs-13 {{ $enabled ? 'text-success' : 'text-muted' }}" id="reviewsStatusText">
                    {{ $enabled ? translate('Reviews ON') : translate('Reviews OFF') }}
                </span>
                <label class="aiz-switch aiz-switch-success mb-0">
                    <input type="checkbox" name="home_reviews_enabled" id="homeReviewsToggle" value="1" @if($enabled) checked @endif onchange="toggleHomeReviewsMaster(this)">
                    <span></span>
                </label>
            </div>
        </div>
        <div class="card-body">
            <div class="row gutters-10">
                <div class="col-md-6">
                    <div class="form-group mb-md-0">
                        <label class="col-from-label fw-600">{{ translate('Section Title') }}</label>
                        <input type="text" class="form-control" name="home_reviews_title" value="{{ $title }}" placeholder="Reviews">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label class="col-from-label fw-600">{{ translate('Section Subtitle') }}</label>
                        <input type="text" class="form-control" name="home_reviews_subtitle" value="{{ $subtitle }}" placeholder="What our customers say">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Manual Review Cards List -->
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0 h6">{{ translate('Customer Reviews List') }}</h5>
            <button type="button" class="btn btn-sm btn-primary" onclick="addReviewRow()">
                <i class="las la-plus"></i> {{ translate('Add New Review') }}
            </button>
        </div>
        <div class="card-body">
            <div id="reviewsContainer" class="row gutters-10">
                @foreach($reviews as $idx => $rev)
                    <div class="col-md-6 mb-3 review-item-card">
                        <div class="border rounded p-3 h-100 bg-light position-relative">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge badge-inline badge-soft-primary fw-700">{{ translate('Review') }} #<span class="rev-num">{{ $idx + 1 }}</span></span>
                                <div class="d-flex align-items-center">
                                    <label class="aiz-switch aiz-switch-success aiz-switch-sm mb-0 mr-2" title="{{ translate('Show/Hide this review') }}">
                                        <input type="hidden" name="review_status[{{ $idx }}]" value="{{ !empty($rev['status']) ? '1' : '0' }}" class="rev-status-hidden">
                                        <input type="checkbox" @if(!empty($rev['status'])) checked @endif onchange="$(this).siblings('.rev-status-hidden').val(this.checked ? '1' : '0')">
                                        <span></span>
                                    </label>
                                    <button type="button" class="btn btn-xs btn-icon btn-soft-danger" onclick="removeReviewRow(this)" title="{{ translate('Remove') }}">
                                        <i class="las la-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group mb-2">
                                <label class="fs-12 fw-600 mb-1">{{ translate('Customer Name') }}</label>
                                <input type="text" class="form-control form-control-sm" name="review_name[{{ $idx }}]" value="{{ $rev['name'] ?? '' }}" placeholder="Rafiq Ahmed" required>
                            </div>

                            <div class="row gutters-5 mb-2">
                                <div class="col-7">
                                    <label class="fs-12 fw-600 mb-1">{{ translate('Buyer Info / Location') }}</label>
                                    <input type="text" class="form-control form-control-sm" name="review_subtitle[{{ $idx }}]" value="{{ $rev['subtitle'] ?? 'Verified buyer · Dhaka' }}" placeholder="Verified buyer · Dhaka">
                                </div>
                                <div class="col-5">
                                    <label class="fs-12 fw-600 mb-1">{{ translate('Rating (Stars)') }}</label>
                                    <select class="form-control form-control-sm" name="review_rating[{{ $idx }}]">
                                        @for($s = 5; $s >= 1; $s--)
                                            <option value="{{ $s }}" @if((int)($rev['rating'] ?? 5) === $s) selected @endif>{{ $s }} ★</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <label class="fs-12 fw-600 mb-1">{{ translate('Review Text') }}</label>
                                <textarea class="form-control form-control-sm" name="review_comment[{{ $idx }}]" rows="3" placeholder="{{ translate('Write customer review...') }}" required>{{ $rev['comment'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-right mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="las la-save mr-1"></i> {{ translate('Save All Reviews') }}
                </button>
            </div>
        </div>
    </div>
</form>

@endsection

@section('script')
<script>
function toggleHomeReviewsMaster(el) {
    var isOn = el.checked ? 1 : 0;
    $('#reviewsStatusText')
        .text(isOn ? '{{ translate("Reviews ON") }}' : '{{ translate("Reviews OFF") }}')
        .toggleClass('text-success', !!isOn)
        .toggleClass('text-muted', !isOn);

    $.post('{{ route("admin.home_reviews.toggle") }}', {
        _token: '{{ csrf_token() }}',
        status: isOn
    }, function(res) {
        if (res && res.ok) {
            AIZ.plugins.notify('success', isOn ? '{{ translate("Homepage reviews enabled") }}' : '{{ translate("Homepage reviews hidden") }}');
        }
    });
}

function reindexReviewRows() {
    $('#reviewsContainer .review-item-card').each(function(i) {
        $(this).find('.rev-num').text(i + 1);
        $(this).find('.rev-status-hidden').attr('name', 'review_status[' + i + ']');
        $(this).find('input[name^="review_name"]').attr('name', 'review_name[' + i + ']');
        $(this).find('input[name^="review_subtitle"]').attr('name', 'review_subtitle[' + i + ']');
        $(this).find('select[name^="review_rating"]').attr('name', 'review_rating[' + i + ']');
        $(this).find('textarea[name^="review_comment"]').attr('name', 'review_comment[' + i + ']');
    });
}

function removeReviewRow(btn) {
    $(btn).closest('.review-item-card').remove();
    reindexReviewRows();
}

function addReviewRow() {
    var idx = $('#reviewsContainer .review-item-card').length;
    var html = `
    <div class="col-md-6 mb-3 review-item-card">
        <div class="border rounded p-3 h-100 bg-light position-relative">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-inline badge-soft-primary fw-700">{{ translate('Review') }} #<span class="rev-num">${idx + 1}</span></span>
                <div class="d-flex align-items-center">
                    <label class="aiz-switch aiz-switch-success aiz-switch-sm mb-0 mr-2">
                        <input type="hidden" name="review_status[${idx}]" value="1" class="rev-status-hidden">
                        <input type="checkbox" checked onchange="$(this).siblings('.rev-status-hidden').val(this.checked ? '1' : '0')">
                        <span></span>
                    </label>
                    <button type="button" class="btn btn-xs btn-icon btn-soft-danger" onclick="removeReviewRow(this)">
                        <i class="las la-trash"></i>
                    </button>
                </div>
            </div>
            <div class="form-group mb-2">
                <label class="fs-12 fw-600 mb-1">{{ translate('Customer Name') }}</label>
                <input type="text" class="form-control form-control-sm" name="review_name[${idx}]" placeholder="Customer Name" required>
            </div>
            <div class="row gutters-5 mb-2">
                <div class="col-7">
                    <label class="fs-12 fw-600 mb-1">{{ translate('Buyer Info / Location') }}</label>
                    <input type="text" class="form-control form-control-sm" name="review_subtitle[${idx}]" value="Verified buyer · Dhaka">
                </div>
                <div class="col-5">
                    <label class="fs-12 fw-600 mb-1">{{ translate('Rating (Stars)') }}</label>
                    <select class="form-control form-control-sm" name="review_rating[${idx}]">
                        <option value="5" selected>5 ★</option>
                        <option value="4">4 ★</option>
                        <option value="3">3 ★</option>
                        <option value="2">2 ★</option>
                        <option value="1">1 ★</option>
                    </select>
                </div>
            </div>
            <div class="form-group mb-0">
                <label class="fs-12 fw-600 mb-1">{{ translate('Review Text') }}</label>
                <textarea class="form-control form-control-sm" name="review_comment[${idx}]" rows="3" placeholder="{{ translate('Write customer review...') }}" required></textarea>
            </div>
        </div>
    </div>`;
    $('#reviewsContainer').append(html);
}
</script>
@endsection
