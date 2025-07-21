@extends('layouts.app')

@section('title', 'TEFA | Dashboard Profesional')

@section('content')
<div class="main-layout">
    <!-- Sidebar -->
    @include('layouts.Profesional.sidebar')
    
    <div class="main-content">
        <!-- Header -->
        @include('layouts.Profesional.header')
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('profesional.dashboard') }}" class="breadcrumb-item active" aria-current="page">
                            Dashboard
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                    </li>
                </ol>
            </nav>
        </div>
        
        <div class="section-summary-data-proyek">
            @include('pages.Profesional.summary_data_proyek')
        </div>
    </div>
</div>
@endsection