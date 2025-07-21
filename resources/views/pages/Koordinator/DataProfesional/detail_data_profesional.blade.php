<!-- detail data profesional -->

@extends('layouts.app')

@section('title', 'TEFA | Data profesional')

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
                        <a href="{{ route('koordinator.dataUser', ['filter_type' => 'profesional']) }}">
                            Data User
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Detail Data Profesional
                    </li>
                </ol>
            </nav>
        </div>

        <div class="section-data-profesional">
            @include('pages.Koordinator.DataProfesional.data_profesional')
        </div>
        <div class="section-riwayat-profesional">
            @include('pages.Koordinator.DataProfesional.riwayat_proyek_profesional')
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/Koordinator/data_profesional.js')
@endpush