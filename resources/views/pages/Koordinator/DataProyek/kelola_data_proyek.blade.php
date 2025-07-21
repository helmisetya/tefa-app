@extends('layouts.app')

@section('title', 'TEFA | Data Proyek')

@section('content')
<div class="main-layout">
    <!-- Sidebar -->
    @include('layouts.Koordinator.sidebar')
    
    <div class="main-content">
        @include('layouts.Koordinator.header')
        
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('koordinator.dataProyek') }}">
                            Data Proyek
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Detail Data Proyek
                    </li>
                </ol>
            </nav>
        </div>

        <div class="section-dokumen-penunjang">
            @include('pages.Koordinator.DataProyek.data_proyek')
        </div>
        <div class="section-dokumen-penunjang">
            @include('pages.Koordinator.DataProyek.data_anggota_proyek')
        </div>

        <div class="section-dokumen-penunjang">
            @include('pages.Koordinator.DataProyek.data_dokumen_penunjang')
        </div>
        <div class="section-timeline-proyek">
            @include('pages.Koordinator.DataProyek.data_timeline_proyek')
        </div>
        <div class="section-progres-proyek">
            @include('pages.Koordinator.DataProyek.data_progres_proyek')
        </div>
        <div class="section-progres-proyek">
            @include('pages.Koordinator.DataProyek.data_luaran_proyek')
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/Koordinator/data_proyek.js')
    @vite('resources/js/Koordinator/detail_data_proyek.js')
    @vite('resources/js/Koordinator/data_dokumen_penunjang.js')
    @vite('resources/js/Koordinator/data_timeline.js')
    @vite('resources/js/Koordinator/data_luaran.js')
    @vite('resources/js/Koordinator/data_progres_proyek.js')
@endpush
