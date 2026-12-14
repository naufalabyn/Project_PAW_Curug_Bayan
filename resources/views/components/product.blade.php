@props(['product'])
<article class="product">
    @if($product->image_path)<img src="{{ asset('storage/'.$product->image_path) }}" width="320" height="200" alt="{{ $product->name }}" loading="lazy">@endif
    <div class="product-info">
        <h4>{{ $product->name }}</h4>
        @if($product->description)<p>{{ $product->description }}</p>@endif
        <strong>{{ \App\Support\Labels::rupiah($product->price) }}</strong>
        @if(!$product->active)<x-status value="closed" label="Tidak tersedia" />@endif
        {{ $slot }}
    </div>
</article>

