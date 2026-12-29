@extends('layouts.user')
@section('content')
<!-- Begin Page Content -->
<div class="container-fluid">

    <h1 class="h3 mb-2 text-gray-800">Home</h1>
    <!-- Page Heading -->
    <div class="row mt-4">
        <a href="#" data-toggle="modal" data-target="#dashboardRequestAreaModal">
            <button class="btn btn-lg btn-primary shadow-sm ms-auto mx-4 my-2" type="button">
                <i class="fas fa-bullhorn fa-sm text-white-50"></i> Request
            </button>
        </a>
    </div>
    <div class="row mt-4">
        <a href="{{ route('record') }}">
            <button class="btn btn-lg btn-primary shadow-sm ms-auto mx-4 my-2" type="button">
                <i class="fas fa-qrcode fa-sm text-white-50"></i> Record
            </button>
        </a>
    </div>
</div>
<!-- /.container-fluid -->
<!-- Modal Pilih Area Request -->
<div class="modal fade" id="dashboardRequestAreaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-map-marker-alt mr-1"></i> Pilih Area Request</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body d-flex flex-column" style="gap: 8px;">
                <a href="{{ route('request') }}?area=W" class="btn btn-outline-primary btn-sm font-weight-bold text-left">W - Transmisi &amp; Sub Engine</a>
                <a href="{{ route('request') }}?area=M" class="btn btn-outline-primary btn-sm font-weight-bold text-left">M - Sub Assy &amp; Main Line</a>
                <a href="{{ route('request') }}?area=E" class="btn btn-outline-primary btn-sm font-weight-bold text-left">E - Mower Collector</a>
                <a href="{{ route('request') }}?area=I" class="btn btn-outline-primary btn-sm font-weight-bold text-left">I - Inspeksi</a>
                <a href="{{ route('request') }}?area=P" class="btn btn-outline-primary btn-sm font-weight-bold text-left">P - Painting</a>
                <a href="{{ route('request') }}?area=GR" class="btn btn-outline-primary btn-sm font-weight-bold text-left">GR - Gear</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('style')
<!-- Custom styles for this page -->
<link href="{{asset('vendor/datatables/dataTables.bootstrap4.min.css')}}" rel="stylesheet">
<!-- Modal Pilih Area Request -->
<div class="modal fade" id="dashboardRequestAreaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-map-marker-alt mr-1"></i> Pilih Area Request</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body d-flex flex-column" style="gap: 8px;">
                <a href="{{ route('request') }}?area=W" class="btn btn-outline-primary btn-sm font-weight-bold text-left">W - Transmisi &amp; Sub Engine</a>
                <a href="{{ route('request') }}?area=M" class="btn btn-outline-primary btn-sm font-weight-bold text-left">M - Sub Assy &amp; Main Line</a>
                <a href="{{ route('request') }}?area=E" class="btn btn-outline-primary btn-sm font-weight-bold text-left">E - Mower Collector</a>
                <a href="{{ route('request') }}?area=I" class="btn btn-outline-primary btn-sm font-weight-bold text-left">I - Inspeksi</a>
                <a href="{{ route('request') }}?area=P" class="btn btn-outline-primary btn-sm font-weight-bold text-left">P - Painting</a>
                <a href="{{ route('request') }}?area=GR" class="btn btn-outline-primary btn-sm font-weight-bold text-left">GR - Gear</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<!-- Page level plugins -->
<script src="{{asset('vendor/datatables/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('vendor/datatables/dataTables.bootstrap4.min.js')}}"></script>

<!-- Page level custom scripts -->
<script src="{{asset('js/demo/datatables-demo.js')}}"></script>
<!-- Modal Pilih Area Request -->
<div class="modal fade" id="dashboardRequestAreaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-map-marker-alt mr-1"></i> Pilih Area Request</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body d-flex flex-column" style="gap: 8px;">
                <a href="{{ route('request') }}?area=W" class="btn btn-outline-primary btn-sm font-weight-bold text-left">W - Transmisi &amp; Sub Engine</a>
                <a href="{{ route('request') }}?area=M" class="btn btn-outline-primary btn-sm font-weight-bold text-left">M - Sub Assy &amp; Main Line</a>
                <a href="{{ route('request') }}?area=E" class="btn btn-outline-primary btn-sm font-weight-bold text-left">E - Mower Collector</a>
                <a href="{{ route('request') }}?area=I" class="btn btn-outline-primary btn-sm font-weight-bold text-left">I - Inspeksi</a>
                <a href="{{ route('request') }}?area=P" class="btn btn-outline-primary btn-sm font-weight-bold text-left">P - Painting</a>
                <a href="{{ route('request') }}?area=GR" class="btn btn-outline-primary btn-sm font-weight-bold text-left">GR - Gear</a>
            </div>
        </div>
    </div>
</div>
@endsection