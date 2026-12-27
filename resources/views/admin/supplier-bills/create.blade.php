@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Catat Bon Supplier</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.supplier-bills.store') }}"
                                onsubmit="this.querySelector('button[type=submit]').disabled = true">
                                @csrf

                                <div class="mb-3">
                                    <label for="supplier_id" class="form-label">Supplier <span class="text-muted">(boleh kosong)</span></label>
                                    <select class="form-select @error('supplier_id') is-invalid @enderror" id="supplier_id" name="supplier_id">
                                        <option value="">Belum dipilih</option>
                                        @foreach ($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="new_supplier_name" class="form-label">Atau supplier baru <span class="text-muted">(ketik nama kalau belum ada di daftar)</span></label>
                                    <input type="text" class="form-control @error('new_supplier_name') is-invalid @enderror"
                                        id="new_supplier_name" name="new_supplier_name" value="{{ old('new_supplier_name') }}" maxlength="255">
                                    @error('new_supplier_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="new_supplier_phone" class="form-label">Telepon supplier baru <span class="text-muted">(boleh kosong)</span></label>
                                    <input type="text" inputmode="tel" class="form-control @error('new_supplier_phone') is-invalid @enderror"
                                        id="new_supplier_phone" name="new_supplier_phone" value="{{ old('new_supplier_phone') }}" maxlength="20">
                                    @error('new_supplier_phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="bill_date" class="form-label">Tanggal bon</label>
                                    <input type="date" class="form-control @error('bill_date') is-invalid @enderror"
                                        id="bill_date" name="bill_date" value="{{ old('bill_date', now()->toDateString()) }}" required>
                                    @error('bill_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="amount" class="form-label">Nominal bon <span class="text-muted">(rupiah)</span></label>
                                    <input type="number" inputmode="numeric" step="1" min="1" class="form-control @error('amount') is-invalid @enderror"
                                        id="amount" name="amount" value="{{ old('amount') }}" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="due_date" class="form-label">Batas bayar <span class="text-muted">(boleh kosong)</span></label>
                                    <input type="date" class="form-control @error('due_date') is-invalid @enderror"
                                        id="due_date" name="due_date" value="{{ old('due_date') }}">
                                    @error('due_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="notes" class="form-label">Catatan <span class="text-muted">(boleh kosong)</span></label>
                                    <input type="text" class="form-control @error('notes') is-invalid @enderror"
                                        id="notes" name="notes" value="{{ old('notes') }}" maxlength="255">
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary">Simpan Bon</button>
                                <a href="{{ route('admin.supplier-bills.index') }}" class="btn btn-light">Batal</a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection
