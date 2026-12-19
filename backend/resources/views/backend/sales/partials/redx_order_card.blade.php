@php
    $redxService = app(\App\Services\RedxService::class);
    $redx_activated = $redxService->isActivated();
    $redx_sandbox = $redxService->isSandbox();
    $shipping = json_decode($order->shipping_address);
    $ship = parse_shipping_address($order->shipping_address);
    $courierAddress = format_courier_address($order->shipping_address);
    $districtAliases = district_search_aliases($ship['district']);
@endphp

@if($redx_activated)
<div class="card my-3 border shadow-sm" style="border-left: 4px solid #c81e1e !important; background: #fffafb;">
    <div class="card-body p-3">
        <div class="row align-items-center">
            <div class="col-md-7 mb-2 mb-md-0">
                <div class="d-flex align-items-center">
                    <div class="mr-3 bg-white p-2 rounded shadow-sm border border-danger" style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                        <span class="font-weight-bolder" style="font-size: 20px; line-height: 1; color: #c81e1e;">R</span>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap">
                            <h6 class="mb-0 font-weight-bold text-dark mr-2">RedX Courier Service</h6>
                            @if($redx_sandbox)
                                <span class="badge badge-inline badge-warning mr-1"><i class="las la-shield-alt"></i> Sandbox</span>
                            @else
                                <span class="badge badge-inline badge-primary mr-1"><i class="las la-broadcast-tower"></i> Live</span>
                            @endif

                            @if($order->redx_tracking_id)
                                <span class="badge badge-inline badge-success">{{ $order->redx_parcel_status ?? 'Sent to RedX' }}</span>
                            @else
                                <span class="badge badge-inline badge-secondary">Ready to Send</span>
                            @endif
                        </div>
                        @if($order->redx_tracking_id)
                            <div class="text-muted fs-12 mt-1">
                                Tracking ID: <strong class="font-weight-bold" style="color:#c81e1e;">{{ $order->redx_tracking_id }}</strong>
                                | COD: <strong class="text-dark">৳{{ $order->payment_status == 'paid' ? 0 : round($order->grand_total) }}</strong>
                            </div>
                        @else
                            <div class="text-muted fs-12 mt-1">
                                {{ $redx_sandbox ? 'Sandbox mode is active. Dispatches to RedX test environment.' : 'Live mode is active. Dispatches parcel to RedX Courier.' }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-right">
                @if($order->redx_tracking_id)
                    <button type="button" class="btn btn-sm btn-outline-info mr-1" onclick="trackRedxParcel('{{ $order->redx_tracking_id }}')">
                        <i class="las la-search-location"></i> {{ translate('Track Order') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#sendRedxModal">
                        <i class="las la-sync"></i> {{ translate('Re-send') }}
                    </button>
                @else
                    <button type="button" class="btn btn-sm px-3 font-weight-bold shadow-sm mr-1 text-white" style="background:#c81e1e;" id="btnDirectSendRedx" onclick="sendRedxImmediately({{ $order->id }})">
                        <span class="spinner-border spinner-border-sm d-none mr-1" id="directRedxSpinner" role="status"></span>
                        <i class="las la-paper-plane mr-1" id="directRedxIcon"></i> {{ translate('Send to RedX Now') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#sendRedxModal" title="{{ translate('Select RedX area or weight before sending') }}">
                        <i class="las la-sliders-h"></i>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal: Send to RedX -->
<div class="modal fade" id="sendRedxModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:#c81e1e;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="las la-shipping-fast mr-1"></i> {{ translate('Dispatch Order to RedX Courier') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="redxDispatchForm">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <div class="modal-body p-4">
                    <div class="row gutters-10">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-600">{{ translate('Recipient Name') }}</label>
                            <input type="text" class="form-control" name="customer_name" value="{{ $shipping->name ?? '' }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-600">{{ translate('Parcel Weight (grams)') }}</label>
                            <input type="number" class="form-control" name="parcel_weight" value="{{ get_setting('redx_default_weight', 500) }}" min="100" step="50">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="font-weight-600">{{ translate('Delivery Address') }}</label>
                            <input type="text" class="form-control" name="customer_address" value="{{ $courierAddress }}" required>
                            @if($ship['district'] !== '')
                                <small class="text-muted">{{ translate('Customer Selected District') }}: <strong>{{ $ship['district'] }}</strong></small>
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-600">{{ translate('RedX Delivery Area') }}</label>
                            <select class="form-control aiz-selectpicker" data-live-search="true" name="delivery_area_id" id="redxAreaSelect">
                                <option value="">{{ translate('-- Auto-detect from Address --') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-600">{{ translate('Special Instruction') }}</label>
                            <input type="text" class="form-control" name="instruction" value="Order #{{ $order->code }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ translate('Cancel') }}</button>
                    <button type="submit" class="btn text-white" style="background:#c81e1e;" id="redxModalSubmitBtn">
                        <i class="las la-paper-plane mr-1"></i> {{ translate('Dispatch via RedX') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function sendRedxImmediately(orderId) {
    if (!confirm('Dispatch Order #{{ $order->code }} to RedX Courier?')) return;
    $('#directRedxSpinner').removeClass('d-none');
    $('#directRedxIcon').addClass('d-none');
    $('#btnDirectSendRedx').prop('disabled', true);

    $.post('{{ route("orders.send_to_redx") }}', {
        _token: '{{ csrf_token() }}',
        order_id: orderId
    }, function(res) {
        if (res.success) {
            AIZ.plugins.notify('success', res.message);
            setTimeout(function() { location.reload(); }, 900);
        } else {
            AIZ.plugins.notify('danger', res.message || 'RedX dispatch failed');
            $('#directRedxSpinner').addClass('d-none');
            $('#directRedxIcon').removeClass('d-none');
            $('#btnDirectSendRedx').prop('disabled', false);
        }
    }).fail(function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'RedX API error';
        AIZ.plugins.notify('danger', msg);
        $('#directRedxSpinner').addClass('d-none');
        $('#directRedxIcon').removeClass('d-none');
        $('#btnDirectSendRedx').prop('disabled', false);
    });
}

function trackRedxParcel(trackingId) {
    $.post('{{ route("redx.track") }}', {
        _token: '{{ csrf_token() }}',
        tracking_id: trackingId
    }, function(res) {
        if (res.success) {
            AIZ.plugins.notify('info', 'RedX Status: ' + (res.status || 'Active'));
            setTimeout(function() { location.reload(); }, 1200);
        } else {
            AIZ.plugins.notify('warning', res.message || 'Tracking info unavailable');
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    var redxDistrictAliases = @json($districtAliases);
    $('#sendRedxModal').on('show.bs.modal', function() {
        var $sel = $('#redxAreaSelect');
        if ($sel.find('option').length <= 1) {
            $.get('{{ route("redx.areas") }}', function(res) {
                if (res.success && res.areas) {
                    var matched = [];
                    var others = [];
                    res.areas.forEach(function(a) {
                        var dist = String(a.district_name || '').toLowerCase().trim();
                        var isDistMatch = dist && redxDistrictAliases.some(function(alias) {
                            return dist === alias || dist.indexOf(alias) !== -1 || alias.indexOf(dist) !== -1;
                        });
                        if (isDistMatch) {
                            matched.push(a);
                        } else {
                            others.push(a);
                        }
                    });
                    matched.concat(others).forEach(function(a) {
                        $sel.append('<option value="' + a.id + '">' + a.name + (a.district_name ? ' (' + a.district_name + ')' : '') + '</option>');
                    });
                    if (window.AIZ && AIZ.plugins) AIZ.plugins.bootstrapSelect('refresh');
                }
            });
        }
    });

    $('#redxDispatchForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#redxModalSubmitBtn');
        $btn.prop('disabled', true);
        $.post('{{ route("orders.send_to_redx") }}', $(this).serialize(), function(res) {
            if (res.success) {
                AIZ.plugins.notify('success', res.message);
                setTimeout(function() { location.reload(); }, 900);
            } else {
                AIZ.plugins.notify('danger', res.message || 'Dispatch failed');
                $btn.prop('disabled', false);
            }
        }).fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'RedX API error';
            AIZ.plugins.notify('danger', msg);
            $btn.prop('disabled', false);
        });
    });
});
</script>
@endif
