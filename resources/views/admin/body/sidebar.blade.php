<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>

        <!--- Sidemenu -->
        <div id="sidebar-menu">

            <div class="logo-box">
                <a href="{{ route('dashboard') }}" class="logo logo-light">
                    <span class="logo-sm">
                        <img src="{{ asset('backend/assets/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <img src="{{ asset('backend/assets/images/logo-light.png') }}" alt="" height="24">
                    </span>
                </a>
                <a href="{{ route('dashboard') }}" class="logo logo-dark">
                    <span class="logo-sm">
                        <img src="{{ asset('backend/assets/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <img src="{{ asset('backend/assets/images/logo-dark.png') }}" alt="" height="24">
                    </span>
                </a>
            </div>

            <ul id="side-menu">

                <li class="menu-title">Menu</li>

                <li>
                    <a href="{{ route('dashboard') }}" class="tp-link">
                        <i data-feather="home"></i>
                        <span> Dashboard </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.sales.create') }}" class="tp-link">
                        <i data-feather="shopping-cart"></i>
                        <span> Nota Baru </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.sales.index') }}" class="tp-link">
                        <i data-feather="file-text"></i>
                        <span> Daftar Nota </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.kasbon.index') }}" class="tp-link">
                        <i data-feather="credit-card"></i>
                        <span> Kasbon </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.supplier-bills.index') }}" class="tp-link">
                        <i data-feather="truck"></i>
                        <span> Hutang Supplier </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.customers.index') }}" class="tp-link">


                        <i data-feather="users"></i>
                        <span> Pelanggan </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('admin.products.index') }}" class="tp-link">
                        <i data-feather="package"></i>
                        <span> Barang </span>
                    </a>
                </li>

                <li class="menu-title">Laporan</li>

                @can('lihat-omzet')
                    <li>
                        <a href="{{ route('admin.reports.sales') }}" class="tp-link">
                            <i data-feather="bar-chart-2"></i>
                            <span> Laporan Omzet </span>
                        </a>
                    </li>
                @endcan

                <li>
                    <a href="{{ route('admin.reports.stock') }}" class="tp-link">
                        <i data-feather="clipboard"></i>
                        <span> Laporan Stok </span>
                    </a>
                </li>

                @can('kelola-pengguna')

                    <li class="menu-title">Pengaturan</li>

                    <li>
                        <a href="{{ route('admin.users.index') }}" class="tp-link">
                            <i data-feather="user-check"></i>
                            <span> Kelola Pengguna </span>
                        </a>
                    </li>
                @endcan

            </ul>

        </div>
        <!-- End Sidebar -->

        <div class="clearfix"></div>

    </div>
</div>