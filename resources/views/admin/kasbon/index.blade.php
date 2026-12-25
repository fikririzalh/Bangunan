@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Kasbon</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">

                    <div class="card">
                        <div class="card-body d-flex justify-content-between fs-18 fw-semibold">
                            <span>Total kasbon belum lunas</span>
                            <span>{{ App\Support\Format::rupiah($total) }}</span>
                        </div>
                    </div>

                    @forelse ($groups as $group)
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold">{{ $group['customer']->name }}</div>
                                        @if ($group['customer']->phone)
                                            <a href="tel:{{ $group['customer']->phone }}">{{ $group['customer']->phone }}</a>
                                        @endif
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold">{{ App\Support\Format::rupiah($group['remaining']) }}</div>
                                        @if ($group['overdue'])
                                            <span class="badge bg-danger">Lewat batas {{ $group['due']->format('d/m/Y') }}</span>
                                        @elseif ($group['due'])
                                            <span class="text-muted fs-12">Batas {{ $group['due']->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <ul class="list-unstyled mt-2 mb-0">
                                    @foreach ($group['sales'] as $sale)
                                        <li class="d-flex justify-content-between">
                                            <a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->number }}</a>
                                            <span>{{ App\Support\Format::rupiah($sale->remaining()) }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                @if ($group['whatsapp'])
                                    <a href="{{ $group['whatsapp'] }}" target="_blank" rel="noopener"
                                        class="btn btn-sm btn-success mt-3">Ingatkan lewat WhatsApp</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="card">
                            <div class="card-body text-center text-muted">Tidak ada kasbon yang belum lunas.</div>
                        </div>
                    @endforelse

                    <div class="card">
                        <div class="card-body">
                            <h5 class="fs-16 fw-semibold mb-2">Teks rekap untuk WhatsApp</h5>
                            <textarea class="form-control mb-2" id="recap" rows="8" readonly>{{ $recap }}</textarea>
                            <button type="button" class="btn btn-primary" id="copy-recap">Salin teks</button>
                            <span class="text-muted ms-2" id="copy-info"></span>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <script>
        document.getElementById('copy-recap').addEventListener('click', function () {
            var box = document.getElementById('recap');
            var info = document.getElementById('copy-info');
            box.select();
            box.setSelectionRange(0, box.value.length);
            var done = function () { info.textContent = 'Tersalin.'; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(box.value).then(done, function () { document.execCommand('copy'); done(); });
            } else {
                document.execCommand('copy');
                done();
            }
        });
    </script>

@endsection
