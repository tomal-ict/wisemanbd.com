@extends('backend.layouts.app')

@section('content')

<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="h3">{{ translate('RedX Courier API Configuration') }}</h1>
        </div>
        <div class="col-md-6 text-md-right">
            <a href="https://redx.com.bd/dashboard/" target="_blank" class="btn btn-outline-danger btn-sm">
                <i class="las la-external-link-alt"></i> {{ translate('RedX Merchant Dashboard') }}
            </a>
        </div>
    </div>
</div>

<div class="row">
    {{-- RedX API Credentials Form --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 h6">{{ translate('RedX Courier Credentials') }}</h5>
                <span class="badge badge-inline badge-danger fw-700 px-2 py-1">REDX</span>
            </div>
            <div class="card-body">
                <form class="form-horizontal" action="{{ route('business_settings.update') }}" method="POST">
                    @csrf

                    {{-- Activation Toggle --}}
                    <div class="form-group row align-items-center">
                        <input type="hidden" name="types[]" value="redx_courier_activation">
                        <label class="col-md-4 col-from-label">{{ translate('RedX Activation') }}</label>
                        <div class="col-md-8">
                            <label class="aiz-switch aiz-switch-success mb-0">
                                <input type="checkbox" name="redx_courier_activation" value="1" @if(get_setting('redx_courier_activation') == 1) checked @endif>
                                <span class="slider round"></span>
                            </label>
                            <small class="form-text text-muted">{{ translate('Enable or disable RedX Courier delivery alongside Pathao') }}</small>
                        </div>
                    </div>

                    {{-- Sandbox / Live Mode --}}
                    <div class="form-group row align-items-center">
                        <input type="hidden" name="types[]" value="redx_sandbox">
                        <label class="col-md-4 col-from-label">{{ translate('Sandbox (Test) Mode') }}</label>
                        <div class="col-md-8">
                            <label class="aiz-switch aiz-switch-warning mb-0">
                                <input type="checkbox" name="redx_sandbox" value="1" @if(get_setting('redx_sandbox') == 1) checked @endif>
                                <span class="slider round"></span>
                            </label>
                            <small class="form-text text-muted">{{ translate('Enable Sandbox (sandbox.redx.com.bd) for testing, disable for Live (openapi.redx.com.bd)') }}</small>
                        </div>
                    </div>

                    <hr>

                    {{-- API Access Token --}}
                    <div class="form-group row">
                        <input type="hidden" name="types[]" value="redx_access_token">
                        <label class="col-md-4 col-from-label">{{ translate('API Access Token (JWT)') }} <span class="text-danger">*</span></label>
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="password" class="form-control" id="redx_token_input" name="redx_access_token" value="{{ get_setting('redx_access_token') }}" placeholder="{{ translate('Paste RedX JWT Access Token from Developer/API tab') }}" required>
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" onclick="toggleRedxToken()">
                                        <i class="las la-eye" id="redx_eye_icon"></i>
                                    </button>
                                </div>
                            </div>
                            <small class="form-text text-muted">{{ translate('Copy from RedX Dashboard -> Open API / Developer Settings') }}</small>
                        </div>
                    </div>

                    {{-- Pickup Store ID --}}
                    <div class="form-group row">
                        <input type="hidden" name="types[]" value="redx_pickup_store_id">
                        <label class="col-md-4 col-from-label">{{ translate('Pickup Store') }}</label>
                        <div class="col-md-8">
                            <div class="input-group">
                                <select class="form-control" name="redx_pickup_store_id" id="redx_pickup_store_select">
                                    <option value="">{{ translate('-- Auto / Default Pickup Store --') }}</option>
                                    @foreach($stores as $st)
                                        @php $stId = $st['id'] ?? ''; $stName = $st['name'] ?? ('Store #' . $stId); @endphp
                                        <option value="{{ $stId }}" @if((string)get_setting('redx_pickup_store_id') === (string)$stId) selected @endif>
                                            {{ $stName }} @if(!empty($st['address'])) ({{ \Illuminate\Support\Str::limit($st['address'], 35) }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-soft-primary" onclick="fetchRedxStores()">
                                        <i class="las la-sync"></i> {{ translate('Load Stores') }}
                                    </button>
                                </div>
                            </div>
                            <small class="form-text text-muted">{{ translate('Paste your API Access Token first, then click Load Stores') }}</small>
                        </div>
                    </div>

                    {{-- Default Parcel Weight --}}
                    <div class="form-group row">
                        <input type="hidden" name="types[]" value="redx_default_weight">
                        <label class="col-md-4 col-from-label">{{ translate('Default Parcel Weight (grams)') }}</label>
                        <div class="col-md-8">
                            <input type="number" class="form-control" name="redx_default_weight" value="{{ get_setting('redx_default_weight', 500) }}" min="100" step="50">
                        </div>
                    </div>

                    <div class="form-group mb-0 text-right">
                        <button type="submit" class="btn btn-primary">{{ translate('Save Configuration') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Setup Instructions --}}
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('How to Connect RedX Courier API') }}</h5>
            </div>
            <div class="card-body fs-13">
                <ol class="pl-3 mb-3">
                    <li class="mb-2">{{ translate('Log in to your RedX Merchant Dashboard (redx.com.bd/dashboard).') }}</li>
                    <li class="mb-2">{{ translate('Go to Developer / Open API settings and generate or copy your Access Token (JWT).') }}</li>
                    <li class="mb-2">{{ translate('Paste the token in the API Access Token field, turn ON RedX Activation, and click Save Configuration.') }}</li>
                    <li class="mb-2">{{ translate('Click Load Stores to select your Pickup Store.') }}</li>
                </ol>
                <div class="alert alert-soft-info mb-0">
                    <strong>{{ translate('Dual Courier Ready:') }}</strong> {{ translate('Both Pathao and RedX can stay active together. On every order, you can choose whether to dispatch via Pathao or RedX.') }}
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
function toggleRedxToken() {
    var inp = document.getElementById('redx_token_input');
    var ico = document.getElementById('redx_eye_icon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'las la-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'las la-eye';
    }
}

function fetchRedxStores() {
    var token = $('#redx_token_input').val();
    if (!token) {
        AIZ.plugins.notify('warning', '{{ translate("Please paste RedX API Access Token first.") }}');
        return;
    }
    $.post('{{ route("redx.stores") }}', {
        _token: '{{ csrf_token() }}',
        token: token
    }, function(res) {
        if (res.success && res.stores && res.stores.length) {
            var $sel = $('#redx_pickup_store_select');
            var cur = $sel.val();
            $sel.html('<option value="">-- Auto / Default Pickup Store --</option>');
            res.stores.forEach(function(st) {
                var id = st.id || '';
                var name = st.name || ('Store #' + id);
                $sel.append('<option value="' + id + '">' + name + '</option>');
            });
            if (cur) $sel.val(cur);
            AIZ.plugins.notify('success', '{{ translate("Pickup stores loaded from RedX!") }}');
        } else {
            AIZ.plugins.notify('danger', res.message || '{{ translate("Could not load pickup stores.") }}');
        }
    });
}
</script>
@endsection
