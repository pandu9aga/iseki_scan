<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Iseki</title>
    <link rel="icon" type="image/x-icon" href="{{asset('img/logo-iseki.png')}}">

    <!-- Custom fonts for this template-->
    <link href="{{asset('vendor/fontawesome-free/css/all.min.css')}}" rel="stylesheet" type="text/css">
    {{--
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet"> --}}

    <!-- Custom styles for this template-->
    <link href="{{ asset('css/sb-admin-2.min.css') }}?v=1" rel="stylesheet">

    @yield('style')
    <style>
        /* Fix Navbar Mobile agar tampil rapi dan sub-menu tidak terpotong */
        @media (max-width: 768px) {

            /* Sembunyikan sidebar secara default di mobile */
            #accordionSidebar {
                display: none;
                width: 6.5rem !important;
                z-index: 1060;
            }

            /* Munculkan sidebar saat burger button diklik (class sidebar-toggled dihapus) */
            body:not(.sidebar-toggled) #accordionSidebar {
                display: block !important;
                position: absolute !important;
                /* Gunakan absolute agar tidak memotong popup dan bisa discroll halaman */
                top: 0;
                left: 0;
                height: auto !important;
                min-height: 100vh;
                overflow: visible !important;
                /* Agar popup/fly-out tidak terpotong */
            }

            /* Sub-menu (collapse) jadi popup ke samping kanan */
            .sidebar .nav-item .collapse {
                position: absolute !important;
                left: 6.5rem !important;
                top: 0 !important;
                z-index: 1070 !important;
                width: max-content !important;
                display: none;
            }

            .sidebar .nav-item .collapse.show {
                display: block !important;
            }

            .sidebar .nav-item .collapse .collapse-inner {
                width: max-content !important;
                min-width: 14rem;
                box-shadow: 0 0.15rem 1.75rem 0 rgba(0, 0, 0, 0.15);
                background: white;
                border: 1px solid #e3e6f0;
                padding-bottom: 1rem !important;
            }

            /* Backdrop untuk menutup navbar saat klik di luar */
            #navbarBackdrop {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1050;
            }

            body:not(.sidebar-toggled) #navbarBackdrop {
                display: block !important;
            }

            /* Tombol Close di Sidebar Mobile */
            #closeSidebarMobile {
                display: block !important;
                position: absolute;
                top: 10px;
                right: 10px;
                color: white;
                background: rgba(0, 0, 0, 0.2);
                border-radius: 50%;
                width: 30px;
                height: 30px;
                text-align: center;
                line-height: 30px;
                z-index: 1070;
                cursor: pointer;
            }
        }

        @media (min-width: 769px) {
            #closeSidebarMobile {
                display: none !important;
            }
        }
    </style>


    <!-- Dynamic Favicon -->
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setDynamicFavicon("qr_code", "Part");
        });
    </script>

    <!-- Dynamic Favicon Assets -->
    <link rel="stylesheet" href="/iseki_pro_app/css/icon.css">
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setDynamicFavicon("qr_code", "Part");
        });
    </script>
    <style>
        #accordionSidebar .nav-item .nav-link {
            padding: 0.4rem 0.75rem !important;
        }
        #accordionSidebar .sidebar-divider {
            margin: 0.35rem 0.75rem !important;
        }
        #accordionSidebar .sidebar-heading {
            padding: 0.25rem 0.75rem !important;
        }
        @media (min-width: 768px) {
            .sidebar:not(.toggled) {
                width: 11.5rem !important;
            }
            .sidebar:not(.toggled) .nav-item .nav-link {
                width: 11.5rem !important;
            }
        }
        @media (max-width: 767.98px) {
            #accordionSidebar {
                width: 11.5rem !important;
            }
            #accordionSidebar .nav-item .nav-link {
                width: 11.5rem !important;
                display: flex !important;
                align-items: center !important;
                text-align: left !important;
                padding: 0.45rem 0.75rem !important;
            }
            #accordionSidebar .nav-item .nav-link i {
                margin-right: 0.5rem !important;
                font-size: 0.85rem !important;
            }
            #accordionSidebar .nav-item .nav-link span {
                font-size: 0.8rem !important;
                display: inline !important;
            }
        }
    </style>
</head>

<body id="page-top" class="sidebar-toggled">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion toggled" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ route('/') }}">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-globe"></i>
                </div>
                <div class="sidebar-brand-text mx-3">Iseki</div>
            </a>

            <!-- Mobile Close Button -->
            <div id="closeSidebarMobile" onclick="$('#sidebarToggleTop').click();">
                <i class="fas fa-times"></i>
            </div>

            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Nav Item - Report -->
            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc_submission') }}">
                    <i class="fas fa-fw fa-chart-area"></i>
                    <span>1. Request</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.urgents') }}">
                    <i class="fas fa-fw fa-exclamation-circle"></i>
                    <span>2. Urgent</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.sum') }}">
                    <i class="fas fa-fw fa-balance-scale"></i>
                    <span>3. Sum</span></a>
            </li>

            {{-- <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.validate') }}">
            <i class="fas fa-fw fa-qrcode"></i>
            <span>Validate</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc_validation') }}">
                    <i class="fas fa-fw fa-file"></i>
                    <span>Validation</span></a>
            </li> --}}

            {{-- <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.missing') }}">
            <i class="fas fa-fw fa-ban"></i>
            <span>Missing DST</span></a>
            </li> --}}

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.missing.mc') }}">
                    <i class="fas fa-fw fa-ban"></i>
                    <span>4. Missing MC</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.missing.estimation') }}">
                    <i class="fas fa-fw fa-clock"></i>
                    <span>5. Missing Est</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc.oke.estimation') }}">
                    <i class="fas fa-fw fa-check-circle"></i>
                    <span>6. Ok Est</span></a>
            </li>


            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Evaluation
            </div>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc_achievement') }}">
                    <i class="fas fa-fw fa-trophy"></i>
                    <span>7.Achievement</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc_mistake') }}">
                    <i class="fas fa-fw fa-flag"></i>
                    <span>8. Mistake</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{ route('mc_forgot') }}">
                    <i class="fas fa-fw fa-question-circle"></i>
                    <span>9/ Forgot</span></a>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider d-none d-md-block">

            <!-- Sidebar Toggler (Sidebar) -->
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>

        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-lg-inline text-gray-600 small">{{ session('Username_User') }}</span>
                                <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                @yield('content')

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Iseki</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="{{ route('logout') }}">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="{{asset('vendor/jquery/jquery.min.js')}}"></script>
    <script src="{{asset('vendor/bootstrap/js/bootstrap.bundle.min.js')}}"></script>

    <!-- Core plugin JavaScript-->
    <script src="{{asset('vendor/jquery-easing/jquery.easing.min.js')}}"></script>

    <!-- Custom scripts for all pages-->
    <script src="{{asset('js/sb-admin-2.min.js?v=3')}}"></script>

    <script>
        $(document).ready(function() {
            var table;

            if ($.fn.DataTable.isDataTable('#dataTable')) {
                table = $('#dataTable').DataTable();
                table.page.len(100).draw(); // ✅ paksa default 100
            } else {
                table = $('#dataTable').DataTable({
                    pageLength: 100,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ]
                });
            }

        });
    </script>

    @yield('script')

    <script>
        // MOBILE SIDEBAR: Robust toggle — resize events won't close the sidebar
        (function() {
            var sidebarOpen = window.innerWidth >= 768;

            function openSidebar() {
                sidebarOpen = true;
                $('body').removeClass('sidebar-toggled');
                $('.sidebar').removeClass('toggled');
            }

            function closeSidebar() {
                sidebarOpen = false;
                $('body').addClass('sidebar-toggled');
                $('.sidebar').addClass('toggled');
            }

            if (sidebarOpen) {
                openSidebar();
            }

            $(document).off('click', '#sidebarToggle, #sidebarToggleTop');
            $(document).on('click', '#sidebarToggle, #sidebarToggleTop', function(e) {
                e.stopPropagation();
                if (sidebarOpen) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });

            $(document).on('click', '#closeSidebarMobile', function(e) {
                e.stopPropagation();
                closeSidebar();
            });

            $(window).off('resize');
            $(window).on('resize', function() {
                if ($(window).width() < 768 && sidebarOpen) {
                    /* keep open */ }
            });

            $('#navbarBackdrop').off('click touchstart');
        })();
    </script>

    <div id="navbarBackdrop"></div>
</body>

</html>