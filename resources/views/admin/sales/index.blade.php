@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Daftar Nota</h4>
                </div>
                <div>
                    <a href="{{ route('admin.sales.create') }}" class="btn btn-primary">Nota Baru</a>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">

                            <form method="GET" action="{{ route('admin.sales.index') }}" class="mb-3">
                                <div class="input-group">
                                    <input type="date" name="tanggal" value="{{ $date->toDateString() }}" class="form-control">
                                    <button class="btn btn-primary" type="submit">Lihat</button>
                                </div>
                            </form>

                            <div class="d-flex justify-content-between fw-semibold mb-3">
                                <span>Omzet {{ $date->format('d/m/Y') }}</span>
                                <span>{{ App\Support\Format::rupiah($turnover) }}</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Nota</th>
                                            <th>Pelanggan</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($sales as $sale)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->number }}</a>
                                                    <div class="text-muted fs-12">{{ $sale->sold_at->format('H:i') }}</div>
                                                </td>
                                                <td>
                                                    {{ $sale->customer?->name ?? 'Pembeli umum' }}
                                                    @if ($sale->isCancelled())
                                                        <div><span class="badge bg-danger">Dibatalkan</span></div>
                                                    @elseif ($sale->remaining() > 0)
                                                        <div><span class="badge bg-warning text-dark">Sisa {{ App\Support\Format::rupiah($sale->remaining()) }}</span></div>
                                                    @else
                                                        <div><span class="badge bg-success">Lunas</span></div>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($sale->total) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">Belum ada nota pada tanggal ini.</td>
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
