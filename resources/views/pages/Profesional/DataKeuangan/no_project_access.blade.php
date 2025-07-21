@extends('layouts.app')

@section('title', 'TEFA | Data Pengeluaran Keuangan Proyek')

@section('content')
<div class="main-layout">
    <!-- Sidebar -->
    @include('layouts.Profesional.sidebar')
    
    <div class="main-content">
        @include('layouts.Profesional.header')            
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{route('profesional.dataKeluarKeuanganProyek')}}">
                            Laporan Keuangan
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Detail Pengeluaran Proyek
                    </li>
                </ol>
            </nav>
        </div>

        <div class="content-table">
            <!-- Handling Error and Success -->
            @include('components.handling_error')
            
            <!-- Empty State -->
                    <div class="content-table">
            <div class="no-project-container text-center py-5">
                <h4 class="text-muted mb-3">Tidak Ada Akses Proyek</h4>
                <p class="text-muted mb-4">
                    Anda belum memiliki proyek yang dipimpin. <br> 
                    Hanya Project Leader yang dapat mengelola keuangan proyek.
                </p>
            </div>
        </div>
        </div>
    </div>
</div>
@endsection
