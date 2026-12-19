@extends('backend.layouts.app')

@section('content')

<div class="card">
    <form class="" id="sort_orders" action="" method="GET">
      <div class="card-header row gutters-5">
        <div class="col text-center text-md-left">
          <h5 class="mb-md-0 h6">{{ translate('Inhouse Orders') }}</h5>
        </div>
        <div class="col-lg-2">
            <div class="form-group mb-0">
                <input type="text" class="aiz-date-range form-control" value="{{ $date }}" name="date" placeholder="{{ translate('Filter by date') }}" data-format="DD-MM-Y" data-separator=" to " data-advanced-range="true" autocomplete="off">
            </div>
        </div>
          <div class="col-lg-2 ml-auto">
            <select class="form-control aiz-selectpicker" name="payment_type" id="payment_type" onchange="sort_orders()">
                <option value="">{{translate('Filter by Payment Status')}}</option>
                <option value="paid"  @isset($payment_status) @if($payment_status == 'paid') selected @endif @endisset>{{translate('Paid')}}</option>
                <option value="unpaid"  @isset($payment_status) @if($payment_status == 'unpaid') selected @endif @endisset>{{translate('Un-Paid')}}</option>
            </select>
          </div>

          <div class="col-lg-2 ml-auto">
            <select class="form-control aiz-selectpicker" name="delivery_status" id="delivery_status" onchange="sort_orders()">
                <option value="">{{translate('Filter by Delivery Status')}}</option>
                <option value="pending" @isset($delivery_status) @if($delivery_status == 'pending') selected @endif @endisset>{{translate('Pending')}}</option>
                <option value="confirmed"   @isset($delivery_status) @if($delivery_status == 'confirmed') selected @endif @endisset>{{translate('Confirmed')}}</option>
                <option value="on_delivery"   @isset($delivery_status) @if($delivery_status == 'on_delivery') selected @endif @endisset>{{translate('On delivery')}}</option>
                <option value="delivered"   @isset($delivery_status) @if($delivery_status == 'delivered') selected @endif @endisset>{{translate('Delivered')}}</option>
            </select>
          </div>
          <div class="col-lg-2">
            <div class="form-group mb-0">
              <input type="text" class="form-control" id="search" name="search"@isset($sort_search) value="{{ $sort_search }}" @endisset placeholder="{{ translate('Type Order code & hit Enter') }}">
            </div>
          </div>
          <div class="col-auto">
            <div class="form-group mb-0">
              <button type="submit" class="btn btn-primary">{{ translate('Filter') }}</button>
            </div>
          </div>
      </div>
    </from>

    <div class="card-body">
        <table class="table aiz-table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{translate('Order Code')}}</th>
                    <th data-breakpoints="md">{{translate('Num. of Products')}}</th>
                    <th data-breakpoints="md">{{translate('Customer')}}</th>
                    <th data-breakpoints="md">{{translate('Amount')}}</th>
                    <th data-breakpoints="md">{{translate('Delivery Status')}}</th>
                    <th data-breakpoints="md">{{translate('Payment Method')}}</th>
                    <th data-breakpoints="md">{{translate('Payment Status')}}</th>
                    @if (addon_is_activated('refund_request'))
                        <th>{{translate('Refund')}}</th>
                    @endif
                    <th class="text-right" width="15%">{{translate('Options')}}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $key => $order)
                    <tr>
                        <td>
                            {{ ($key+1) + ($orders->currentPage() - 1)*$orders->perPage() }}
                        </td>
                        <td>
                            {{ $order->code }}@if($order->viewed == 0) <span class="badge badge-inline badge-info">{{translate('New')}}</span>@endif
                        </td>
                        <td>
                            {{ count($order->orderDetails->where('seller_id', $admin_user_id)) }}
                        </td>
                        <td>
                            @php
                                $orderShip = parse_shipping_address($order->shipping_address);
                            @endphp
                            @if ($order->user != null)
                                {{ $order->user->name }}
                            @else
                                Guest ({{ $order->guest_id }})
                            @endif
                            @if ($orderShip['district'] !== '')
                                <div class="fs-11 text-muted">{{ translate('District') }}: {{ $orderShip['district'] }}</div>
                            @endif
                        </td>
                        <td>
                            {{ single_price($order->orderDetails->where('seller_id', $admin_user_id)->sum('price') + $order->orderDetails->where('seller_id', $admin_user_id)->sum('tax')) }}
                        </td>
                        <td>
                            @php
                                $status = $order->delivery_status;
                            @endphp
                            {{ translate(ucfirst(str_replace('_', ' ', $status))) }}
                        </td>
                        <td>
                            {{ translate(ucfirst(str_replace('_', ' ', $order->payment_type))) }}
                        </td>
                        <td>
                            @if ($order->payment_status == 'paid')
                            <span class="badge badge-inline badge-success">{{translate('Paid')}}</span>
                            @else
                            <span class="badge badge-inline badge-danger">{{translate('Unpaid')}}</span>
                            @endif
                        </td>
                        @if (addon_is_activated('refund_request'))
                            <td>
                                @if (count($order->refund_requests) > 0)
                                    {{ count($order->refund_requests) }} {{ translate('Refund') }}
                                @else
                                    {{ translate('No Refund') }}
                                @endif
                            </td>
                        @endif

                        <td class="text-right">
                            @if(get_setting('pathao_courier_activation') == 1)
                                @if($order->pathao_consignment_id)
                                    <span class="btn btn-soft-success btn-icon btn-circle btn-sm" title="Pathao: {{ $order->pathao_consignment_id }} ({{ $order->pathao_order_status ?? 'Sent' }})">
                                        <i class="las la-shipping-fast text-success"></i>
                                    </span>
                                @else
                                    <a href="javascript:void(0);" class="btn btn-soft-danger btn-icon btn-circle btn-sm btn-send-pathao" data-id="{{ $order->id }}" data-code="{{ $order->code }}" title="{{ translate('Send to Pathao Courier') }}">
                                        <i class="las la-paper-plane"></i>
                                    </a>
                                @endif
                            @endif
                            @if(get_setting('redx_courier_activation') == 1)
                                @if(!empty($order->redx_tracking_id))
                                    <span class="btn btn-soft-info btn-icon btn-circle btn-sm" title="RedX: {{ $order->redx_tracking_id }} ({{ $order->redx_parcel_status ?? 'Sent' }})">
                                        <i class="las la-truck text-info"></i>
                                    </span>
                                @else
                                    <a href="javascript:void(0);" class="btn btn-soft-warning btn-icon btn-circle btn-sm btn-send-redx" data-id="{{ $order->id }}" data-code="{{ $order->code }}" title="{{ translate('Send to RedX Courier') }}">
                                        <i class="las la-truck"></i>
                                    </a>
                                @endif
                            @endif
                            <a class="btn btn-soft-primary btn-icon btn-circle btn-sm" href="{{route('inhouse_orders.show', encrypt($order->id))}}" title="{{ translate('View') }}">
                                <i class="las la-eye"></i>
                            </a>
                            <a class="btn btn-soft-info btn-icon btn-circle btn-sm" href="{{ route('invoice.download', $order->id) }}" title="{{ translate('Download Invoice') }}">
                                <i class="las la-download"></i>
                            </a>
                            <a href="#" class="btn btn-soft-danger btn-icon btn-circle btn-sm confirm-delete" data-href="{{route('orders.destroy', $order->id)}}" title="{{ translate('Delete') }}">
                                <i class="las la-trash"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="aiz-pagination">
            {{ $orders->appends(request()->input())->links() }}
        </div>
    </div>
</div>

@endsection

@section('modal')
    @include('modals.delete_modal')
@endsection

@section('script')
    <script type="text/javascript">
        $(document).on('click', '.btn-send-pathao', function() {
            var $btn = $(this);
            var orderId = $btn.data('id');
            var code = $btn.data('code');
            if (!confirm('Send Order #' + code + ' to Pathao Courier?')) {
                return;
            }
            $btn.addClass('disabled').html('<span class="spinner-border spinner-border-sm" role="status"></span>');
            $.post('{{ route("orders.send_to_pathao") }}', {
                _token: '{{ csrf_token() }}',
                order_id: orderId
            }, function(res) {
                if (res.success) {
                    AIZ.plugins.notify('success', res.message);
                    $btn.replaceWith('<span class="btn btn-soft-success btn-icon btn-circle btn-sm" title="Pathao: ' + res.consignment_id + '"><i class="las la-shipping-fast text-success"></i></span>');
                } else {
                    $btn.removeClass('disabled').html('<i class="las la-paper-plane"></i>');
                    AIZ.plugins.notify('danger', res.message || 'Failed to dispatch order');
                }
            }).fail(function(xhr) {
                $btn.removeClass('disabled').html('<i class="las la-paper-plane"></i>');
                var msg = 'Failed to communicate with Pathao API.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                AIZ.plugins.notify('danger', msg);
            });
        });

        $(document).on('click', '.btn-send-redx', function() {
            var $btn = $(this);
            var orderId = $btn.data('id');
            var code = $btn.data('code');
            if (!confirm('Send Order #' + code + ' to RedX Courier?')) {
                return;
            }
            $btn.addClass('disabled').html('<span class="spinner-border spinner-border-sm" role="status"></span>');
            $.post('{{ route("orders.send_to_redx") }}', {
                _token: '{{ csrf_token() }}',
                order_id: orderId
            }, function(res) {
                if (res.success) {
                    AIZ.plugins.notify('success', res.message);
                    $btn.replaceWith('<span class="btn btn-soft-info btn-icon btn-circle btn-sm" title="RedX: ' + res.tracking_id + '"><i class="las la-truck text-info"></i></span>');
                } else {
                    $btn.removeClass('disabled').html('<i class="las la-truck"></i>');
                    AIZ.plugins.notify('danger', res.message || 'Failed to dispatch order to RedX');
                }
            }).fail(function(xhr) {
                $btn.removeClass('disabled').html('<i class="las la-truck"></i>');
                var msg = 'Failed to communicate with RedX API.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                AIZ.plugins.notify('danger', msg);
            });
        });

        function sort_orders(el){
            $('#sort_orders').submit();
        }
    </script>
@endsection
