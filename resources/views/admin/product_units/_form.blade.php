<div class="mb-3">
    <label for="name" class="form-label">Nama satuan jual</label>
    <input type="text" class="form-control @error('name') is-invalid @enderror"
        id="name" name="name" value="{{ old('name', $unit->name) }}" required>
    <div class="form-text">Contoh: sak, kg, kresek.</div>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="qty_in_base" class="form-label">Isi satuan ini <span class="text-muted">(dalam {{ $product->base_unit }})</span></label>
    <input type="number" inputmode="decimal" step="0.001" min="0"
        class="form-control @error('qty_in_base') is-invalid @enderror"
        id="qty_in_base" name="qty_in_base" value="{{ old('qty_in_base', $unit->exists ? \App\Support\Format::plain($unit->qty_in_base) : '') }}" required>
    <div class="form-text">Contoh: 1 sak = 50 {{ $product->base_unit }}, maka isi 50.</div>
    @error('qty_in_base')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="price" class="form-label">Harga per satuan jual <span class="text-muted">(rupiah)</span></label>
    <input type="number" inputmode="numeric" step="1" min="0"
        class="form-control @error('price') is-invalid @enderror"
        id="price" name="price" value="{{ old('price', $unit->price) }}" required>
    @error('price')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<button type="submit" class="btn btn-primary">Simpan</button>
<a href="{{ route('admin.products.edit', $product) }}" class="btn btn-light">Batal</a>