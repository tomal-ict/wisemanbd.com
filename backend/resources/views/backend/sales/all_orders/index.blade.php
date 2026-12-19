@extends('backend.layouts.app')

@section('content')

<div class="card">
    <form class="" action="" id="sort_orders" method="GET">
        <div class="card-header row gutters-5">
            <div class="col">
                <h5 class="mb-md-0 h6">{{ translate('All Orders') }}</h5>
            </div>

            <div class="dropdown mb-2 mb-md-0">
                <button class="btn border dropdown-toggle" type="button" data-toggle="dropdown">
                    {{translate('Bulk Action')}}
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="#" onclick="bulk_delete()"> {{translate('Delete selection')}}</a>
<!--                    <a class="dropdown-item" href="#" data-toggle="modal" data-target="#exampleModal">
                        <i class="las la-sync-alt"></i>
                        {{translate('Change Order Status')}}
                    </a>-->
                </div>
            </div>

            <!-- Change Status Modal -->
            <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel">
                                {{translate('Choose an order status')}}
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <select class="form-control aiz-selectpicker" onchange="change_status()" data-minimum-results-for-search="Infinity" id="update_delivery_status">
                                <option value="pending">{{translate('Pending')}}</option>
                                <option value="confirmed">{{translate('Confirmed')}}</option>
                                <option value="picked_up">{{translate('Picked Up')}}</option>
                                <option value="on_the_way">{{translate('On The Way')}}</option>
                                <option value="delivered">{{translate('Delivered')}}</option>
                                <option value="cancelled">{{translate('Cancel')}}</option>
                            </select>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary">Save changes</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-2 ml-auto">
                <select class="form-control aiz-selectpicker" name="delivery_status" id="delivery_status">
                    <option value="">{{translate('Filter by Delivery Status')}}</option>
                    <option value="pending" @if ($delivery_status == 'pending') selected @endif>{{translate('Pending')}}</option>
                    <option value="confirmed" @if ($delivery_status == 'confirmed') selected @endif>{{translate('Confirmed')}}</option>
                    <option value="picked_up" @if ($delivery_status == 'picked_up') selected @endif>{{translate('Picked Up')}}</option>
                    <option value="on_the_way" @if ($delivery_status == 'on_the_way') selected @endif>{{translate('On The Way')}}</option>
                    <option value="delivered" @if ($delivery_status == 'delivered') selected @endif>{{translate('Delivered')}}</option>
                    <option value="cancelled" @if ($delivery_status == 'cancelled') selected @endif>{{translate('Cancel')}}</option>
                </select>
            </div>
            <div class="col-lg-2">
                <div class="form-group mb-0">
                    <input type="text" class="aiz-date-range form-control" value="{{ $date }}" name="date" placeholder="{{ translate('Filter by date') }}" data-format="DD-MM-Y" data-separator=" to " data-advanced-range="true" autocomplete="off">
                </div>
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

        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <!--<th>#</th>-->
                        <th>
                            <div class="form-group">
                                <div class="aiz-checkbox-inline">
                                    <label class="aiz-checkbox">
                                        <input type="checkbox" class="check-all">
                                        <span class="aiz-square-check"></span>
                                    </label>
                                </div>
                            </div>
                        </th>
                        <th>{{ translate('Order Code') }}</th>
                        <th data-breakpoints="md">{{ translate('Num. of Products') }}</th>
                        <th data-breakpoints="md">{{ translate('Customer') }}</th>
                        <th data-breakpoints="md">{{ translate('Amount') }}</th>
                        <th data-breakpoints="md">{{ translate('Delivery Status') }}</th>
                        <th data-breakpoints="md">{{ translate('Payment Status') }}</th>
                        @if (addon_is_activated('refund_request'))
                        <th>{{ translate('Refund') }}</th>
                        @endif
                        <th class="text-right" width="15%">{{translate('options')}}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $key => $order)
                    <tr>
    <!--                    <td>
                            {{ ($key+1) + ($orders->currentPage() - 1)*$orders->perPage() }}
                        </td>-->
                        <td>
                            <div class="form-group">
                                <div class="aiz-checkbox-inline">
                                    <label class="aiz-checkbox">
                                        <input type="checkbox" class="check-one" name="id[]" value="{{$order->id}}">
                                        <span class="aiz-square-check"></span>
                                    </label>
                                </div>
                            </div>
                        </td>
                        <td>
                            {{ $order->code }}
                        </td>
                        <td>
                            {{ count($order->orderDetails) }}
                        </td>
                        <td>
                            @php
                                $orderShip = parse_shipping_address($order->shipping_address);
                            @endphp
                            @if ($order->user != null)
                            {{ $order->user->name }}
                            @else
                            {{ $orderShip['name'] }}
                            @endif
                            @if ($orderShip['district'] !== '')
                            <div class="fs-11 text-muted">{{ translate('District') }}: {{ $orderShip['district'] }}</div>
                            @endif
                        </td>
                        <td>
                            {{ single_price($order->grand_total) }}
                        </td>
                        <td>
                            @php
                                $status = $order->delivery_status;
                                if($order->delivery_status == 'cancelled') {
                                    $status = '<span class="badge badge-inline badge-danger">'.translate('Cancel').'</span>';
                                }

                            @endphp
                            {!! $status !!}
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
                            <a class="btn btn-soft-primary btn-icon btn-circle btn-sm" href="{{route('all_orders.show', encrypt($order->id))}}" title="{{ translate('View') }}">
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
    </form>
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

        $(document).on("change", ".check-all", function() {
            if(this.checked) {
                // Iterate each checkbox
                $('.check-one:checkbox').each(function() {
                    this.checked = true;
                });
            } else {
                $('.check-one:checkbox').each(function() {
                    this.checked = false;
                });
            }

        });

//        function change_status() {
//            var data = new FormData($('#order_form')[0]);
//            $.ajax({
//                headers: {
//                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
//                },
//                url: "{{route('bulk-order-status')}}",
//                type: 'POST',
//                data: data,
//                cache: false,
//                contentType: false,
//                processData: false,
//                success: function (response) {
//                    if(response == 1) {
//                        location.reload();
//                    }
//                }
//            });
//        }

        function bulk_delete() {
            var data = new FormData($('#sort_orders')[0]);
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{route('bulk-order-delete')}}",
                type: 'POST',
                data: data,
                cache: false,
                contentType: false,
                processData: false,
                success: function (response) {
                    if(response == 1) {
                        location.reload();
                    }
                }
            });
        }
    </script>
@endsection
