@php
    $ship = parse_shipping_address($order->shipping_address);
@endphp
<address>
    <strong class="text-main">{{ $ship['name'] }}</strong><br>
    @if($ship['email'] !== '')
        {{ $ship['email'] }}<br>
    @endif
    @if($ship['phone'] !== '')
        {{ $ship['phone'] }}<br>
    @endif
    @if($ship['district'] !== '')
        <strong>{{ translate('District') }}:</strong>
        <span class="badge badge-inline badge-soft-primary">{{ $ship['district'] }}</span><br>
    @endif
    <strong>{{ translate('Full Address') }}:</strong> {{ $ship['address'] }}@if($ship['delivery_area'] !== ''), {{ $ship['delivery_area'] }}@endif<br>
    @if($ship['country'] !== '')
        {{ $ship['country'] }}
    @endif
</address>
