@php
    $has_discount = discount_in_percentage($product) > 0;
    $colors_arr = json_decode($product->colors, true);
    $choice_arr = $product->choice_options != null ? json_decode($product->choice_options, true) : [];
    $product_sizes = ($product->sizes != null && is_array(json_decode($product->sizes, true))) ? json_decode($product->sizes, true) : [];
    $pb_has_options = (is_array($colors_arr) && count($colors_arr) > 0)
        || (is_array($choice_arr) && count($choice_arr) > 0)
        || count($product_sizes) > 0;
@endphp
<article class="pcard" data-url="{{ route('product', $product->slug) }}">
    <div class="pimg">
        <a href="{{ route('product', $product->slug) }}">
            <img src="{{ uploaded_asset($product->thumbnail_img) }}" alt="{{ $product->getTranslation('name') }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';" draggable="false">
        </a>
        @if($has_discount)
            <span class="badge-disc">{{ discount_in_percentage($product) }}% OFF</span>
        @endif
        <button type="button" class="wish" onclick="event.stopPropagation(); addToWishList({{ $product->id }})" aria-label="Wishlist" title="{{ translate('Add to wishlist') }}">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
        </button>
    </div>
    <div class="pbody">
        <h3>
            <a href="{{ route('product', $product->slug) }}" title="{{ $product->getTranslation('name') }}">
                {{ Str::limit($product->getTranslation('name'), 45) }}
            </a>
        </h3>
        <div class="price">
            <b>{{ home_discounted_base_price($product) }}</b>
            @if(home_base_price($product) != home_discounted_base_price($product))
                <s>{{ home_base_price($product) }}</s>
            @endif
        </div>
        <div class="sizes">
            @if(!empty($product_sizes))
                @foreach(array_slice($product_sizes, 0, 5) as $size)
                    <span>{{ $size }}</span>
                @endforeach
            @endif
        </div>
    </div>
    <div class="actions">
        <button type="button" class="cartbtn" onclick="event.stopPropagation(); addToCartDirect({{ $product->id }}, {{ $pb_has_options ? 'true' : 'false' }})" aria-label="Add to cart" title="{{ translate('Add to cart') }}">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.2a1.6 1.6 0 0 0 1.6 1.3h8.2a1.6 1.6 0 0 0 1.6-1.2L21 8H6"/></svg>
        </button>
        <button type="button" class="buy" onclick="event.stopPropagation(); buyNowDirect({{ $product->id }}, {{ $pb_has_options ? 'true' : 'false' }})">Buy Now &rarr;</button>
    </div>
</article>
