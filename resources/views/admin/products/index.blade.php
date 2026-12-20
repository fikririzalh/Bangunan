@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Barang</h4>
                </div>
                @can('kelola-barang')
                    <div>
                        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Tambah Barang</a>
                    </div>
                @endcan
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">

                            <form method="GET" action="{{ route('admin.products.index') }}" class="mb-3">
                                <div class="input-group">
                                    <input type="search" name="q" value="{{ $search }}" class="form-control"
                                        placeholder="Cari nama atau kode barang">
                                    <button class="btn btn-primary" type="submit">Cari</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Barang</th>
                                            <th>Stok</th>
                                            <th>Satuan jual dan harga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($products as $product)
                                            <tr>
                                                <td>
                                                    {{ $product->name }}
                                                    <div class="text-muted fs-12">
                                                        {{ $product->code }}@if ($product->category) · {{ $product->category }}@endif
                                                    </div>
                                                    @can('kelola-barang')
                                                        <a href="{{ route('admin.products.edit', $product) }}"
                                                            class="btn btn-sm btn-light mt-1">Ubah</a>
                                                    @endcan
                                                </td>
                                                <td>
                                                    @if ($product->track_stock)
                                                        {{ App\Support\Format::quantity($product->stock) }} {{ $product->base_unit }}
                                                    @else
                                                        <span class="text-muted">tidak dihitung</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @forelse ($product->units as $unit)
                                                        <div class="text-nowrap">
                                                            {{ $unit->name }}
                                                            @if ((float) $unit->qty_in_base !== 1.0)
                                                                <span class="text-muted">({{ App\Support\Format::quantity($unit->qty_in_base) }} {{ $product->base_unit }})</span>
                                                            @endif
                                                            <div class="fw-semibold">{{ App\Support\Format::rupiah($unit->price) }}</div>
                                                        </div>
                                                    @empty
                                                        <span class="text-muted">-</span>
                                                    @endforelse
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">
                                                    {{ $search !== '' ? 'Tidak ada barang dengan nama atau kode itu.' : 'Belum ada barang.' }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                {{ $products->links() }}
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection