@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Dashboard</h4>
                <div class="text-muted">TB. Bintek, {{ now()->format('d/m/Y') }}</div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('admin.sales.create') }}" class="btn btn-primary">Nota Baru</a>
                <a href="{{ route('admin.supplier-bills.create') }}" class="btn btn-outline-primary">Catat Bon Supplier</a>
            </div>

            <div class="row g-3">

                @can('lihat-omzet')
                    <div class="col-6 col-xl-3">
                        <a href="{{ route('admin.reports.sales') }}" class="text-reset">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="fs-14 mb-1">Omzet hari ini</div>
                                    <div class="fs-20 fw-semibold text-black">{{ App\Support\Format::rupiah($turnover) }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endcan

                <div class="col-6 col-xl-3">
                    <a href="{{ route('admin.sales.index') }}" class="text-reset">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="fs-14 mb-1">Nota hari ini</div>
                                <div class="fs-20 fw-semibold text-black">{{ $saleCount }}</div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-xl-3">
                    <a href="{{ route('admin.kasbon.index') }}" class="text-reset">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="fs-14 mb-1">Kasbon belum lunas</div>
                                <div class="fs-20 fw-semibold text-black">{{ App\Support\Format::rupiah($kasbonTotal) }}</div>
                                <div class="text-muted fs-12">{{ $kasbonCustomers }} pelanggan</div>
                                @if ($kasbonOverdue > 0)
                                    <span class="badge bg-danger">{{ $kasbonOverdue }} lewat batas</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>

                @can('lihat-omzet')
                    <div class="col-6 col-xl-3">
                        <a href="{{ route('admin.supplier-bills.index') }}" class="text-reset">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="fs-14 mb-1">Hutang supplier</div>
                                    <div class="fs-20 fw-semibold text-black">{{ App\Support\Format::rupiah($supplierTotal) }}</div>
                                    @if ($supplierOverdue > 0)
                                        <span class="badge bg-danger">{{ $supplierOverdue }} bon lewat batas</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endcan

                <div class="col-6 col-xl-3">
                    <a href="{{ route('admin.reports.stock', ['tampil' => 'habis']) }}" class="text-reset">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="fs-14 mb-1">Stok perlu dicek</div>
                                <div class="fs-20 fw-semibold text-black">{{ $stockNegative + $stockEmpty }}</div>
                                <div class="text-muted fs-12">{{ $stockEmpty }} habis, {{ $stockNegative }} minus</div>
                            </div>
                        </div>
                    </a>
                </div>

            </div>

        </div>
    </div>

@endsection
