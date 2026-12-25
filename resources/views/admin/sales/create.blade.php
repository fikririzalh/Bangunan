@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Nota Baru</h4>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <div class="fw-semibold mb-1">Nota belum tersimpan. Periksa ini:</div>
                    <ul class="mb-0">
                        @foreach (array_unique($errors->all()) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.sales.store') }}" id="sale-form">
                @csrf

                <div class="row">
                    <div class="col-lg-8">

                        <div class="card">
                            <div class="card-body">
                                <h5 class="fs-16 fw-semibold mb-3">Barang</h5>

                                <datalist id="product-list">
                                    @foreach ($products as $product)
                                        <option value="{{ $product['label'] }}"></option>
                                    @endforeach
                                </datalist>

                                <div id="lines"></div>

                                <button type="button" class="btn btn-outline-primary" id="add-line">Tambah barang</button>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h5 class="fs-16 fw-semibold mb-3">Pembayaran</h5>

                                <div class="mb-3">
                                    <label for="delivery_fee" class="form-label">Ongkos kirim <span class="text-muted">(boleh kosong)</span></label>
                                    <input type="number" inputmode="numeric" step="1" min="0" class="form-control"
                                        id="delivery_fee" name="delivery_fee" value="{{ old('delivery_fee') }}">
                                </div>

                                <div class="d-flex justify-content-between fs-18 fw-semibold mb-3">
                                    <span>Total</span>
                                    <span id="total-text">Rp 0</span>
                                </div>

                                <div class="mb-3">
                                    <label for="paid" class="form-label">Dibayar sekarang <span class="text-muted">(rupiah)</span></label>
                                    <input type="number" inputmode="numeric" step="1" min="0" class="form-control"
                                        id="paid" name="paid" value="{{ old('paid') }}" required>
                                </div>

                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Cara bayar</label>
                                    <select class="form-select" id="payment_method" name="payment_method">
                                        <option value="tunai" @selected(old('payment_method', 'tunai') === 'tunai')>Tunai</option>
                                        <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                                    </select>
                                </div>

                                <div class="alert alert-warning" id="kasbon-box" style="display: none;">
                                    <div class="fw-semibold">Kasbon: <span id="remaining-text">Rp 0</span></div>
                                    Pilih pelanggan di bawah, atau isi nama pelanggan baru.
                                </div>

                                <div class="mb-3">
                                    <label for="customer_id" class="form-label">Pelanggan <span class="text-muted">(boleh kosong kalau lunas)</span></label>
                                    <select class="form-select" id="customer_id" name="customer_id">
                                        <option value="">Pembeli umum</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                                                {{ $customer->name }}@if ($customer->phone) ({{ $customer->phone }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="new_customer_name" class="form-label">Atau pelanggan baru: nama</label>
                                        <input type="text" class="form-control" id="new_customer_name"
                                            name="new_customer_name" value="{{ old('new_customer_name') }}">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="new_customer_phone" class="form-label">Telepon <span class="text-muted">(boleh kosong)</span></label>
                                        <input type="text" inputmode="tel" class="form-control" id="new_customer_phone"
                                            name="new_customer_phone" value="{{ old('new_customer_phone') }}">
                                    </div>
                                </div>

                                <div class="mb-3" id="due-box" style="display: none;">
                                    <label for="due_date" class="form-label">Batas bayar <span class="text-muted">(kosong = 7 hari dari sekarang)</span></label>
                                    <input type="date" class="form-control" id="due_date" name="due_date" value="{{ old('due_date') }}">
                                </div>

                                <div class="mb-3">
                                    <label for="notes" class="form-label">Catatan <span class="text-muted">(boleh kosong)</span></label>
                                    <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg" id="save-button">Simpan Nota</button>
                                <a href="{{ route('admin.sales.index') }}" class="btn btn-light btn-lg">Batal</a>
                            </div>
                        </div>

                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            var PRODUCTS = @json($products);
            var OLD_LINES = @json($oldLines);
            var CAN_CHANGE_PRICE = @json($canChangePrice);

            var byLabel = {};
            var unitInfo = {};
            PRODUCTS.forEach(function (p) {
                byLabel[p.label] = p;
                p.units.forEach(function (u) { unitInfo[u.id] = { product: p, unit: u }; });
            });

            var linesBox = document.getElementById('lines');
            var feeInput = document.getElementById('delivery_fee');
            var paidInput = document.getElementById('paid');
            var paidTouched = paidInput.value !== '';
            var nextIndex = 0;

            function rupiah(n) {
                return 'Rp ' + Math.round(n).toLocaleString('id-ID');
            }

            function number(value) {
                var n = parseFloat(value);
                return isNaN(n) ? 0 : n;
            }

            function addLine(old) {
                var i = nextIndex++;
                var row = document.createElement('div');
                row.className = 'line border rounded p-2 mb-3';
                row.innerHTML =
                    '<div class="mb-2">' +
                    '<label class="form-label">Barang</label>' +
                    '<input type="text" list="product-list" class="form-control product-input" autocomplete="off" placeholder="Ketik nama atau kode barang">' +
                    '</div>' +
                    '<div class="row g-2">' +
                    '<div class="col-6"><label class="form-label">Satuan</label>' +
                    '<select class="form-select unit-select" name="lines[' + i + '][product_unit_id]"></select></div>' +
                    '<div class="col-6"><label class="form-label">Jumlah</label>' +
                    '<input type="number" step="0.001" min="0" inputmode="decimal" class="form-control qty" name="lines[' + i + '][quantity]"></div>' +
                    '<div class="col-6"><label class="form-label">Harga satuan</label>' +
                    '<input type="number" step="1" min="0" inputmode="numeric" class="form-control price"' +
                    (CAN_CHANGE_PRICE ? ' name="lines[' + i + '][price]"' : ' readonly') + '></div>' +
                    '<div class="col-6"><label class="form-label">Subtotal</label>' +
                    '<div class="form-control-plaintext fw-semibold subtotal">Rp 0</div></div>' +
                    '</div>' +
                    '<div class="small text-muted stock-hint mt-1"></div>' +
                    '<button type="button" class="btn btn-sm btn-light mt-2 remove-line">Hapus baris</button>';
                linesBox.appendChild(row);

                var productInput = row.querySelector('.product-input');
                var unitSelect = row.querySelector('.unit-select');
                var qty = row.querySelector('.qty');
                var price = row.querySelector('.price');

                function fillUnits(product, selectedUnitId) {
                    unitSelect.innerHTML = '';
                    if (!product) { price.value = ''; row.querySelector('.stock-hint').textContent = ''; return; }
                    product.units.forEach(function (u) {
                        var opt = document.createElement('option');
                        opt.value = u.id;
                        opt.textContent = u.name + ' (' + rupiah(u.price) + ')';
                        unitSelect.appendChild(opt);
                    });
                    if (selectedUnitId) { unitSelect.value = selectedUnitId; }
                    var u = unitInfo[unitSelect.value];
                    price.value = u ? u.unit.price : '';
                    row.querySelector('.stock-hint').textContent = product.track_stock
                        ? 'Stok tercatat: ' + product.stock + ' ' + product.base_unit
                        : 'Stok barang ini tidak dihitung.';
                }

                productInput.addEventListener('input', function () {
                    fillUnits(byLabel[productInput.value] || null);
                    refresh();
                });
                unitSelect.addEventListener('change', function () {
                    var u = unitInfo[unitSelect.value];
                    price.value = u ? u.unit.price : '';
                    refresh();
                });
                qty.addEventListener('input', refresh);
                price.addEventListener('input', refresh);
                row.querySelector('.remove-line').addEventListener('click', function () {
                    row.remove();
                    refresh();
                });

                if (old && unitInfo[old.product_unit_id]) {
                    var info = unitInfo[old.product_unit_id];
                    productInput.value = info.product.label;
                    fillUnits(info.product, old.product_unit_id);
                    qty.value = old.quantity || '';
                    if (CAN_CHANGE_PRICE && old.price !== undefined && old.price !== null) { price.value = old.price; }
                }
            }

            function refresh() {
                var subtotal = 0;
                linesBox.querySelectorAll('.line').forEach(function (row) {
                    var line = Math.round(number(row.querySelector('.price').value) * number(row.querySelector('.qty').value));
                    row.querySelector('.subtotal').textContent = rupiah(line);
                    subtotal += line;
                });
                var total = subtotal + number(feeInput.value);
                document.getElementById('total-text').textContent = rupiah(total);
                if (!paidTouched) { paidInput.value = total; }
                var remaining = total - number(paidInput.value);
                document.getElementById('remaining-text').textContent = rupiah(Math.max(remaining, 0));
                var kasbon = remaining > 0;
                document.getElementById('kasbon-box').style.display = kasbon ? 'block' : 'none';
                document.getElementById('due-box').style.display = kasbon ? 'block' : 'none';
            }

            document.getElementById('add-line').addEventListener('click', function () { addLine(); });
            feeInput.addEventListener('input', refresh);
            paidInput.addEventListener('input', function () { paidTouched = true; refresh(); });

            document.getElementById('sale-form').addEventListener('submit', function () {
                var button = document.getElementById('save-button');
                button.disabled = true;
                button.textContent = 'Menyimpan...';
            });

            if (OLD_LINES.length) {
                OLD_LINES.forEach(function (line) { addLine(line); });
            } else {
                addLine();
            }
            refresh();
        })();
    </script>

@endsection
