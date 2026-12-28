@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Laporan Stok</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <span>Barang yang stoknya dihitung</span>
                                <span class="fw-semibold">{{ $trackedCount }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Stok habis</span>
                                <span class="fw-semibold">{{ $emptyCount }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Stok minus (perlu dicek)</span>
                                <span class="fw-semibold {{ $negativeCount > 0 ? 'text-danger' : '' }}">{{ $negativeCount }}</span>
                            </div>
                            @if ($untrackedCount > 0)
                                <div class="text-muted fs-12 mt-2">
                                    {{ $untrackedCount }} barang lain stoknya tidak dihitung (misalnya pasir), jadi tidak tampil di sini.
                                </div>
                            @endif
                        </div>
                    </div>

                    <ul class="nav nav-pills mb-3">
                        <li class="nav-item">
                            <a class="nav-link {{ $show === 'semua' ? 'active' : '' }}" href="{{ route('admin.reports.stock') }}">Semua</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $show === 'habis' ? 'active' : '' }}" href="{{ route('admin.reports.stock', ['tampil' => 'habis']) }}">Habis atau minus</a>
                        </li>
                    </ul>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Barang</th>
                                            <th class="text-end">Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($products as $product)
                                            <tr>
                                                <td>
                                                    {{ $product->name }}
                                                    <div class="text-muted fs-12">{{ $product->code }}</div>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    {{ App\Support\Format::quantity($product->stock) }} {{ $product->base_unit }}
                                                    @if ((float) $product->stock < 0)
                                                        <div><span class="badge bg-danger">Minus, perlu dicek</span></div>
                                                    @elseif ((float) $product->stock == 0.0)
                                                        <div><span class="badge bg-warning text-dark">Habis</span></div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">
                                                    {{ $show === 'habis' ? 'Tidak ada barang yang habis atau minus.' : 'Belum ada barang yang stoknya dihitung.' }}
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
