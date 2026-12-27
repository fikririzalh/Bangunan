@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Bon {{ $bill->supplier?->name ?? 'Tanpa nama supplier' }}</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">

                    @if ($bill->isCancelled())
                        <div class="alert alert-danger">
                            <div class="fw-semibold">Bon ini dibatalkan.</div>
                            {{ $bill->cancelled_at->format('d/m/Y H:i') }}@if ($bill->canceller), oleh {{ $bill->canceller->name }}@endif.
                            Alasan: {{ $bill->cancel_reason }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach (array_unique($errors->all()) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="card">
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-5">Supplier</dt>
                                <dd class="col-7">{{ $bill->supplier?->name ?? 'Belum dipilih' }}</dd>
                                <dt class="col-5">Tanggal bon</dt>
                                <dd class="col-7">{{ $bill->bill_date->format('d/m/Y') }}</dd>
                                <dt class="col-5">Batas bayar</dt>
                                <dd class="col-7">{{ $bill->due_date?->format('d/m/Y') ?? '-' }}</dd>
                                <dt class="col-5">Dicatat oleh</dt>
                                <dd class="col-7">{{ $bill->user->name }}</dd>
                                @if ($bill->notes)
                                    <dt class="col-5">Catatan</dt>
                                    <dd class="col-7">{{ $bill->notes }}</dd>
                                @endif
                            </dl>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between fw-semibold">
                                <span>Nominal bon</span>
                                <span>{{ App\Support\Format::rupiah($bill->amount) }}</span>
                            </div>

                            <h5 class="fs-16 fw-semibold mt-3">Pembayaran</h5>
                            @forelse ($bill->payments as $payment)
                                <div class="d-flex justify-content-between">
                                    <span>{{ $payment->paid_at->format('d/m/Y H:i') }} · {{ ucfirst($payment->method) }}</span>
                                    <span>{{ App\Support\Format::rupiah($payment->amount) }}</span>
                                </div>
                            @empty
                                <div class="text-muted">Belum ada pembayaran.</div>
                            @endforelse

                            <hr>
                            @if ($bill->isCancelled())
                                <div class="fw-semibold text-danger">Dibatalkan, bukan hutang lagi.</div>
                            @elseif ($bill->remaining() > 0)
                                <div class="d-flex justify-content-between fw-semibold text-warning">
                                    <span>Sisa hutang</span>
                                    <span>{{ App\Support\Format::rupiah($bill->remaining()) }}</span>
                                </div>
                            @else
                                <div class="fw-semibold text-success">Lunas</div>
                            @endif
                        </div>
                    </div>

                    @can('kelola-hutang-supplier')
                        @if (! $bill->isCancelled() && $bill->remaining() > 0)
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="fs-16 fw-semibold mb-3">Catat pembayaran ke supplier</h5>
                                    <form method="POST" action="{{ route('admin.supplier-bills.payments.store', $bill) }}"
                                        onsubmit="this.querySelector('button').disabled = true">
                                        @csrf
                                        <div class="mb-3">
                                            <label for="amount" class="form-label">Jumlah dibayar <span class="text-muted">(rupiah)</span></label>
                                            <input type="number" inputmode="numeric" step="1" min="1" max="{{ $bill->remaining() }}"
                                                class="form-control" id="amount" name="amount"
                                                value="{{ old('amount', $bill->remaining()) }}" required>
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

                        @if (! $bill->isCancelled())
                            <div class="card">
                                <div class="card-body">
                                    <details>
                                        <summary class="fw-semibold text-danger">Batalkan bon ini</summary>
                                        <form method="POST" action="{{ route('admin.supplier-bills.cancel', $bill) }}" class="mt-3"
                                            onsubmit="this.querySelector('button').disabled = true">
                                            @csrf
                                            <p class="text-muted">
                                                Pakai ini kalau bon salah dicatat (misalnya salah nominal). Bon tetap tersimpan dengan tanda batal
                                                dan tidak dihitung sebagai hutang. Pembatalan tidak bisa diurungkan. Catat ulang bon yang benar.
                                            </p>
                                            <div class="mb-3">
                                                <label for="cancel_reason" class="form-label">Alasan pembatalan</label>
                                                <input type="text" class="form-control" id="cancel_reason" name="cancel_reason"
                                                    maxlength="255" value="{{ old('cancel_reason') }}" required>
                                            </div>
                                            <button type="submit" class="btn btn-danger">Ya, batalkan bon ini</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                        @endif
                    @endcan

                    <a href="{{ route('admin.supplier-bills.index') }}" class="btn btn-light">Kembali ke daftar</a>

                </div>
            </div>

        </div>
    </div>

@endsection
