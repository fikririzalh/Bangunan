<div class="mb-3">
    <label for="code" class="form-label">Kode barang</label>
    <input type="text" class="form-control @error('code') is-invalid @enderror"
        id="code" name="code" value="{{ old('code', $product->code) }}" required>
    @error('code')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="name" class="form-label">Nama barang</label>
    <input type="text" class="form-control @error('name') is-invalid @enderror"
        id="name" name="name" value="{{ old('name', $product->name) }}" required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="category" class="form-label">Kategori <span class="text-muted">(boleh kosong)</span></label>
    <input type="text" list="category-list" class="form-control @error('category') is-invalid @enderror"
        id="category" name="category" value="{{ old('category', $product->category) }}">
    <datalist id="category-list">
        @foreach ($categories as $category)
            <option value="{{ $category }}"></option>
        @endforeach
    </datalist>
    @error('category')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="base_unit" class="form-label">Satuan dasar stok</label>
    <input type="text" class="form-control @error('base_unit') is-invalid @enderror"
        id="base_unit" name="base_unit" value="{{ old('base_unit', $product->base_unit) }}" required>
    <div class="form-text">Satuan terkecil yang dipakai menghitung stok, misalnya kg, pcs, atau meter.</div>
    @error('base_unit')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="stock" class="form-label">Stok <span class="text-muted">(dalam satuan dasar)</span></label>
    <input type="number" inputmode="decimal" step="0.001" min="0"
        class="form-control @error('stock') is-invalid @enderror"
        id="stock" name="stock" value="{{ old('stock', \App\Support\Format::plain($product->stock ?? 0)) }}">
    <div class="form-text">Contoh: 50 sak semen isi 50 kg ditulis 2500 (satuan dasarnya kg).</div>
    @error('stock')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-check mb-3">
    <input type="hidden" name="track_stock" value="0">
    <input type="checkbox" class="form-check-input" id="track_stock" name="track_stock" value="1"
        @checked(old('track_stock', $product->track_stock))>
    <label class="form-check-label" for="track_stock">Stok barang ini dihitung</label>
    <div class="form-text">Hilangkan centang untuk barang yang tidak dihitung stoknya (misalnya pasir curah).</div>
</div>

@if ($withUnit ?? false)
    <hr>
    <h5 class="fs-16 fw-semibold">Satuan jual pertama</h5>
    <p class="text-muted">Satuan jual lain bisa ditambah setelah barang tersimpan.</p>

    <div class="mb-3">
        <label for="unit_name" class="form-label">Nama satuan jual</label>
        <input type="text" class="form-control @error('unit_name') is-invalid @enderror"
            id="unit_name" name="unit_name" value="{{ old('unit_name') }}" required>
        <div class="form-text">Contoh: sak, kg, kresek.</div>
        @error('unit_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="unit_qty_in_base" class="form-label">Isi satuan ini <span class="text-muted">(dalam satuan dasar)</span></label>
        <input type="number" inputmode="decimal" step="0.001" min="0"
            class="form-control @error('unit_qty_in_base') is-invalid @enderror"
            id="unit_qty_in_base" name="unit_qty_in_base" value="{{ old('unit_qty_in_base') }}" required>
        <div class="form-text">Contoh: 1 sak = 50 kg, maka isi 50. Kalau satuan jualnya sama dengan satuan dasar, isi 1.</div>
        @error('unit_qty_in_base')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="unit_price" class="form-label">Harga per satuan jual <span class="text-muted">(rupiah)</span></label>
        <input type="number" inputmode="numeric" step="1" min="0"
            class="form-control @error('unit_price') is-invalid @enderror"
            id="unit_price" name="unit_price" value="{{ old('unit_price') }}" required>
        @error('unit_price')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

<button type="submit" class="btn btn-primary">Simpan</button>
<a href="{{ route('admin.products.index') }}" class="btn btn-light">Batal</a>