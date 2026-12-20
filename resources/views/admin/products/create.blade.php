@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Tambah Barang</h4>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.products.store') }}">
                                @csrf
                                @include('admin.products._form', ['withUnit' => true])
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection