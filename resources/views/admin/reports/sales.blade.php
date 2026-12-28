@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Laporan Omzet</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">

                    <div class="card">
                        <div class="card-body">
                            <form method="GET" action="{{ route('admin.reports.sales') }}">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="dari" class="form-label">Dari</label>
                                        <input type="date" class="form-control @error('dari') is-invalid @enderror"
                                            id="dari" name="dari" value="{{ $from->toDateString() }}">
                                        @error('dari')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-6">
                                        <label for="sampai" class="form-label">Sampai</label>
                                        <input type="date" class="form-control @error('sampai') is-invalid @enderror"
                                            id="sampai" name="sampai" value="{{ $to->toDateString() }}">
                                        @error('sampai')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <button class="btn btn-primary mt-3" type="submit">Tampilkan</button>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted mb-2">{{ $from->format('d/m/Y') }} sampai {{ $to->format('d/m/Y') }}</div>
                            <div class="d-flex justify-content-between fs-18 fw-semibold">
                                <span>Omzet</span>
                                <span>{{ App\Support\Format::rupiah($totalTurnover) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Jumlah nota</span>
                                <span>{{ $totalNotas }}</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-semibold">
                                <span>Uang masuk</span>
                                <span>{{ App\Support\Format::rupiah($totalReceived) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Tunai</span>
                                <span>{{ App\Support\Format::rupiah($totalCash) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Transfer</span>
                                <span>{{ App\Support\Format::rupiah($totalTransfer) }}</span>
                            </div>
                            @if ($cancelled > 0)
                                <hr>
                                <div class="text-muted">{{ $cancelled }} nota dibatalkan, tidak dihitung.</div>
                            @endif
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th class="text-end">Nota</th>
                                            <th class="text-end">Omzet</th>
                                            <th class="text-end">Uang masuk</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($rows as $row)
                                            <tr>
                                                <td class="text-nowrap">{{ $row['date']->format('d/m/Y') }}</td>
                                                <td class="text-end">{{ $row['notas'] }}</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($row['turnover']) }}</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($row['received']) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Tidak ada penjualan pada rentang ini.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-muted fs-12 mt-3 mb-0">
                                <strong>Omzet</strong> dihitung pada hari nota dibuat (termasuk ongkos kirim, tanpa nota batal).
                                <strong>Uang masuk</strong> dihitung pada hari uangnya diterima, jadi pelunasan kasbon masuk di hari pelunasan.
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

@endsection
