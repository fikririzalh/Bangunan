@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Ubah Barang</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.products.update', $product) }}">
                                @csrf
                                @method('PUT')
                                @include('admin.products._form')
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <h5 class="fs-16 fw-semibold m-0 flex-grow-1">Satuan jual dan harga</h5>
                                <a href="{{ route('admin.products.units.create', $product) }}"
                                    class="btn btn-sm btn-primary">Tambah Satuan</a>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Satuan</th>
                                            <th>Isi</th>
                                            <th class="text-end">Harga</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($product->units as $unit)
                                            <tr>
                                                <td>{{ $unit->name }}</td>
                                                <td>{{ App\Support\Format::quantity($unit->qty_in_base) }} {{ $product->base_unit }}</td>
                                                <td class="text-end">{{ App\Support\Format::rupiah($unit->price) }}</td>
                                                <td class="text-end">
                                                    <a href="{{ route('admin.products.units.edit', [$product, $unit]) }}"
                                                        class="btn btn-sm btn-light">Ubah</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Belum ada satuan jual.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection