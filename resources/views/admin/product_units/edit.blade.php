@extends('admin.admin_master')
@section('admin')

    <div class="content">
        <div class="container-xxl">

            <div class="py-3">
                <h4 class="fs-18 fw-semibold m-0">Ubah Satuan Jual</h4>
                <div class="text-muted">{{ $product->name }}</div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.products.units.update', [$product, $unit]) }}">
                                @csrf
                                @method('PUT')
                                @include('admin.product_units._form')
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

@endsection