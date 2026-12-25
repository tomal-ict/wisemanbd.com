@if($products->count() > 0)
<div class="wrap">
    <section class="sec">
        <div class="sechead">
            <div>
                <h2 class="stitle">{{ $title }}</h2>
                <p class="stag">{{ $subtitle }}</p>
            </div>
            <a class="vall" href="{{ $viewAllUrl }}">View all &rarr;</a>
        </div>
        <div class="track" id="{{ $trackId }}">
            @foreach($products as $product)
                @include('frontend.partials.wiseman_product_card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>
@endif
