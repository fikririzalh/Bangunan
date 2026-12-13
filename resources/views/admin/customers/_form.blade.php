<div class="mb-3">
    <label for="name" class="form-label">Nama</label>
    <input type="text" class="form-control @error('name') is-invalid @enderror"
        id="name" name="name" value="{{ old('name', $customer->name) }}" required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="phone" class="form-label">Telepon <span class="text-muted">(boleh kosong)</span></label>
    <input type="text" inputmode="tel" class="form-control @error('phone') is-invalid @enderror"
        id="phone" name="phone" value="{{ old('phone', $customer->phone) }}">
    @error('phone')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="address" class="form-label">Alamat <span class="text-muted">(boleh kosong)</span></label>
    <textarea class="form-control @error('address') is-invalid @enderror"
        id="address" name="address" rows="3">{{ old('address', $customer->address) }}</textarea>
    @error('address')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<button type="submit" class="btn btn-primary">Simpan</button>
<a href="{{ route('admin.customers.index') }}" class="btn btn-light">Batal</a>