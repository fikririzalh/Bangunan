@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Nota {{ $sale->number }}</h4>
                </div>
                <div>
                    <a href="{{ route('admin.sales.create') }}" class="btn btn-primary">Nota Baru</a>
                    <a href="{{ route('admin.sales.index') }}" class="btn btn-light">Daftar Nota</a>
                </div>
            </div>

            @if (session('stock_warning'))
                <div class="alert alert-warning">{{ session('stock_warning') }}</div>
            @endif

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">

                            @if ($sale->isCancelled())
                                 <div class="alert alert-danger">
                                    <div class="fw-semibold">Nota ini dibatalkan.</div>
                                    {{ $sale->cancelled_at->format('d/m/Y H:i') }}@if ($sale->canceller), oleh {{ $sale->canceller->name }}@endif.
                                    Alasan: {{ $sale->cancel_reason }}
                                </div>

                            @endif

                            <dl class="row mb-0">
                                <dt class="col-5 col-md-3">Tanggal</dt>
                                <dd class="col-7 col-md-9">{{ $sale->sold_at->format('d/m/Y H:i') }}</dd>
                                <dt class="col-5 col-md-3">Pelanggan</dt>
                                <dd class="col-7 col-md-9">
                                    @if ($sale->customer)
                                        {{ $sale->customer->name }}
                                        @if ($sale->customer->phone)
                                            <a href="tel:{{ $sale->customer->phone }}">{{ $sale->customer->phone }}</a>
                                        @endif
                                    @else
                                        Pembeli umum
                                    @endif
                                </dd>
                                <dt class="col-5 col-md-3">Dibuat oleh</dt>
                                <dd class="col-7 col-md-9">{{ $sale->user->name }}</dd>
                                @if ($sale->notes)
                                    <dt class="col-5 col-md-3">Catatan</dt>
                                    <dd class="col-7 col-md-9">{{ $sale->notes }}</dd>
                                @endif
                            </dl>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Barang</th>
                                            <th class="text-end">Jumlah</th>
                                            <th class="text-end">Harga</th>
                                            <th class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sale->items as $item)
                                            <tr>
                                                <td>{{ $item->product_name }}</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::quantity($item->quantity) }} {{ $item->unit_name }}</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($item->unit_price) }}</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($item->line_total) }}</td>
                                            </tr>
                                        @endforeach
                                        @if ($sale->delivery_fee > 0)
                                            <tr>
                                                <td colspan="3">Ongkos kirim</td>
                                                <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($sale->delivery_fee) }}</td>
                                            </tr>
                                        @endif
                                        <tr class="fw-semibold">
                                            <td colspan="3">Total</td>
                                            <td class="text-end text-nowrap">{{ App\Support\Format::rupiah($sale->total) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h5 class="fs-16 fw-semibold mb-3">Pembayaran</h5>

                            @forelse ($sale->payments as $payment)
                                <div class="d-flex justify-content-between">
                                    <span>{{ $payment->paid_at->format('d/m/Y H:i') }} · {{ ucfirst($payment->method) }}</span>
                                    <span>{{ App\Support\Format::rupiah($payment->amount) }}</span>
                                </div>
                            @empty
                                <div class="text-muted">Belum ada pembayaran.</div>
                            @endforelse

                            <hr>

                            @if ($sale->remaining() > 0)
                                <div class="d-flex justify-content-between fw-semibold text-danger">
                                    <span>Sisa (kasbon)</span>
                                    <span>{{ App\Support\Format::rupiah($sale->remaining()) }}</span>
                                </div>
                                @if ($sale->due_date)
                                    <div class="text-muted">Batas bayar: {{ $sale->due_date->format('d/m/Y') }}</div>
                                @endif
                                                    @elseif ($sale->isCancelled())
                                <div class="fw-semibold text-danger">Dibatalkan, tidak ada tagihan.</div>
                            @else
                                                                <div class="fw-semibold text-success">Lunas</div>
                            @endif
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach (array_unique($errors->all()) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! $sale->isCancelled() && $sale->remaining() > 0)
                        <div class="card">
                            <div class="card-body">
                                <h5 class="fs-16 fw-semibold mb-3">Catat pembayaran</h5>
                                <form method="POST" action="{{ route('admin.sales.payments.store', $sale) }}"
                                    onsubmit="this.querySelector('button').disabled = true">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="amount" class="form-label">Jumlah dibayar <span class="text-muted">(rupiah)</span></label>
                                        <input type="number" inputmode="numeric" step="1" min="1" max="{{ $sale->remaining() }}"
                                            class="form-control" id="amount" name="amount"
                                            value="{{ old('amount', $sale->remaining()) }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="method" class="form-label">Cara bayar</label>
                                        <select class="form-select" id="method" name="method">
                                            <option value="tunai" @selected(old('method', 'tunai') === 'tunai')>Tunai</option>
                                            <option value="transfer" @selected(old('method') === 'transfer')>Transfer</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @can('batalkan-nota')
                        @if (! $sale->isCancelled())
                            <div class="card">
                                <div class="card-body">
                                    <details>
                                        <summary class="fw-semibold text-danger">Batalkan nota ini</summary>
                                        <form method="POST" action="{{ route('admin.sales.cancel', $sale) }}" class="mt-3"
                                            onsubmit="this.querySelector('button').disabled = true">
                                            @csrf
                                            <p class="text-muted">
                                                Nota tetap tersimpan dengan tanda batal, dan stok barang dikembalikan.
                                                Kalau pembeli sudah membayar, uangnya dikembalikan di luar sistem.
                                                Pembatalan tidak bisa diurungkan.
                                            </p>
                                            <div class="mb-3">
                                                <label for="cancel_reason" class="form-label">Alasan pembatalan</label>
                                                <input type="text" class="form-control" id="cancel_reason" name="cancel_reason"
                                                    maxlength="255" value="{{ old('cancel_reason') }}" required>
                                            </div>
                                            <button type="submit" class="btn btn-danger">Ya, batalkan nota ini</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                        @endif
                    @endcan

                </div>
            </div>

        </div>
    </div>

@endsection
