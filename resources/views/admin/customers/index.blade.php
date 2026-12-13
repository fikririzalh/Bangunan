@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Pelanggan</h4>
                </div>
                <div>
                    <a href="{{ route('admin.customers.create') }}" class="btn btn-primary">Tambah Pelanggan</a>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">

                            <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-3">
                                <div class="input-group">
                                    <input type="search" name="q" value="{{ $search }}" class="form-control"
                                        placeholder="Cari nama pelanggan">
                                    <button class="btn btn-primary" type="submit">Cari</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>Telepon</th>
                                            <th>Alamat</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($customers as $customer)
                                            <tr>
                                                <td>{{ $customer->name }}</td>
                                                <td>
                                                    @if ($customer->phone)
                                                        <a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ $customer->address ?: '-' }}</td>
                                                <td class="text-end">
                                                    <a href="{{ route('admin.customers.edit', $customer) }}"
                                                        class="btn btn-sm btn-light">Ubah</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">
                                                    {{ $search !== '' ? 'Tidak ada pelanggan dengan nama itu.' : 'Belum ada pelanggan.' }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                {{ $customers->links() }}
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection