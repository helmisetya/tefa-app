

@extends('layouts.app')

@section('title', 'TEFA | Data Mahasiswa')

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
                        <a href="{{ route('koordinator.dataUser', ['filter_type' => 'mahasiswa']) }}">
                            Data User
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Detail Data Mahasiswa
                    </li>
                </ol>
            </nav>
        </div>

        <div class="section-data-mahasiswa" id="section-data-mahasiswa">
            @include('pages.Koordinator.DataMahasiswa.data_mahasiswa')
        </div>
        <div class="section-bidang-keahlian" id="section-bidang-keahlian">
            @include('pages.Koordinator.DataMahasiswa.data_bidang_keahlian')
        </div>
        <div class="section-riwayat-proyek" id="section-riwayat-proyek">
            @include('pages.Koordinator.DataMahasiswa.riwayat_proyek_mahasiswa')
        </div>
        <div class="section-portofolio-mahasiswa" id="section-portofolio">
            @include('pages.Koordinator.DataMahasiswa.data_portofolio_mahasiswa')
        </div>

    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/Koordinator/data_bidang_keahlian.js')
    @vite('resources/js/Koordinator/data_portofolio.js')
@endpush