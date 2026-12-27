@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Hutang Supplier</h4>
                </div>
                <div>
                    <a href="{{ route('admin.supplier-bills.create') }}" class="btn btn-primary">Catat Bon Baru</a>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">

                    <ul class="nav nav-pills mb-3">
                        <li class="nav-item">
                            <a class="nav-link {{ $show === 'belum' ? 'active' : '' }}" href="{{ route('admin.supplier-bills.index') }}">Belum lunas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $show === 'lunas' ? 'active' : '' }}" href="{{ route('admin.supplier-bills.index', ['tampil' => 'lunas']) }}">Lunas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $show === 'batal' ? 'active' : '' }}" href="{{ route('admin.supplier-bills.index', ['tampil' => 'batal']) }}">Dibatalkan</a>
                        </li>
                    </ul>

                    @if ($show === 'belum')
                        <div class="card">
                            <div class="card-body d-flex justify-content-between fs-18 fw-semibold">
                                <span>Total hutang ke supplier</span>
                                <span>{{ App\Support\Format::rupiah($total) }}</span>
                            </div>
                        </div>

                        @forelse ($groups as $group)
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="fw-semibold">{{ $group['supplier']?->name ?? 'Tanpa nama supplier' }}</div>
                                            @if ($group['supplier']?->phone)
                                                <a href="tel:{{ $group['supplier']->phone }}">{{ $group['supplier']->phone }}</a>
                                            @endif
                                            @can('kelola-hutang-supplier')
                                                @if ($group['supplier'])
                                                    <div><a class="fs-12" href="{{ route('admin.suppliers.edit', $group['supplier']) }}">Ubah data supplier</a></div>
                                                @endif
                                            @endcan
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-semibold">{{ App\Support\Format::rupiah($group['remaining']) }}</div>
                                            @if ($group['overdue'])
                                                <span class="badge bg-danger">Lewat batas</span>
                                            @elseif ($group['due'])
                                                <span class="text-muted fs-12">Batas {{ $group['due']->format('d/m/Y') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <ul class="list-unstyled mt-2 mb-0">
                                        @foreach ($group['bills'] as $bill)
                                            <li class="d-flex justify-content-between">
                                                <a href="{{ route('admin.supplier-bills.show', $bill) }}">
                                                    Bon {{ $bill->bill_date->format('d/m/Y') }}
                                                </a>
                                                <span>
                                                    {{ App\Support\Format::rupiah($bill->remaining()) }}
                                                    @if ($bill->isOverdue($today))
                                                        <span class="badge bg-danger">Lewat {{ $bill->due_date->format('d/m') }}</span>
                                                    @elseif ($bill->due_date)
                                                        <span class="text-muted fs-12">s.d. {{ $bill->due_date->format('d/m') }}</span>
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @empty
                            <div class="card">
                                <div class="card-body text-center text-muted">Tidak ada hutang supplier yang belum lunas.</div>
                            </div>
                        @endforelse
                    @else
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Bon</th>
                                                <th class="text-end">Nominal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($bills as $bill)
                                                <tr>
                                                    <td>
                                                        <a href="{{ route('admin.supplier-bills.show', $bill) }}">{{ $bill->supplier?->name ?? 'Tanpa nama supplier' }}</a>
                                                        <div class="text-muted fs-12">{{ $bill->bill_date->format('d/m/Y') }}</div>
                                                    </td>
                                                    <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($bill->amount) }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted">
                                                        {{ $show === 'lunas' ? 'Belum ada bon yang lunas.' : 'Tidak ada bon yang dibatalkan.' }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

        </div>
    </div>

@endsection
