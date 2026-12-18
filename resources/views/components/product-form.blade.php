@props(['stall', 'categories', 'product' => null])
<form method="post" enctype="multipart/form-data" action="{{ route('manajer.catalog.product.save', ['stall' => $stall, 'product' => $product]) }}" class="stack">
    @csrf
    @php($suffix = $product?->id ?? 'new')
    <div class="form-grid">
        <x-field name="name" label="Nama menu" :id="'menu-name-'.$suffix" :value="$product?->name" :use-old="false" maxlength="100" required />
        <x-field name="food_category_id" label="Kategori" :id="'menu-category-'.$suffix" type="select" :options="$categories->pluck('name','id')->all()" :value="$product?->food_category_id" :use-old="false" required />
        <x-field name="price" label="Harga (rupiah)" :id="'menu-price-'.$suffix" type="number" min="1" max="100000000" :value="$product?->price" :use-old="false" required />
        <x-field name="active" label="Ketersediaan" :id="'menu-active-'.$suffix" type="select" :options="[1 => 'Tersedia', 0 => 'Tidak tersedia']" :value="$product ? (int) $product->active : 1" :use-old="false" />
    </div>
    <x-field name="description" label="Deskripsi (opsional)" :id="'menu-description-'.$suffix" type="textarea" rows="2" maxlength="1000" :value="$product?->description" :use-old="false" />
    <x-field name="image" label="Foto menu (maks. 4 MB)" :id="'menu-photo-'.$suffix" type="file" accept=".jpg,.jpeg,.png,.webp" />
    @if($product?->image_path)<img class="manage-thumbnail" src="{{ asset('storage/'.$product->image_path) }}" width="120" height="85" alt="{{ $product->name }}" loading="lazy">@endif
    <div><button class="btn btn-primary" type="submit">{{ $product ? 'Simpan menu' : 'Tambah menu' }}</button></div>
</form>
