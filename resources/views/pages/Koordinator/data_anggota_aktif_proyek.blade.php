<!-- Halaman Data User -->
@extends('layouts.app')

@section('title', 'TEFA | Dashboard Koordinator')

@section('content')
<div class="main-layout">
    <!-- Sidebar -->
    @include('layouts.Koordinator.sidebar')
    
    <div class="main-content">
        @include('layouts.Koordinator.header')
        
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item">
                        <a href="{{ route('koordinator.dataAnggotaAktifProyek') }}" class="breadcrumb-item active" aria-current="page">
                            Data Anggota Aktif Proyek
                        </a>
                    </li>
                </ol>
            </nav>
        </div>

        <div class="container-fluid">
            <!-- Filter Buttons -->
            <div class="mx-3">
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-filter {{ $filterType === 'dosen' ? 'active' : '' }}" data-filter="dosen">
                        <i class="fas fa-chalkboard-teacher me-1"></i>Data Dosen
                    </button>
                    <button class="btn btn-filter {{ $filterType === 'profesional' ? 'active' : '' }}" data-filter="profesional">
                        <i class="fas fa-briefcase me-1"></i>Data Profesional
                    </button>
                    <button class="btn btn-filter {{ $filterType === 'mahasiswa' ? 'active' : '' }}" data-filter="mahasiswa">
                        <i class="fas fa-graduation-cap me-1"></i>Data Mahasiswa
                    </button>
                </div>
            </div>

            <!-- Content Container -->
            <div id="contentContainer">
                <!-- Dosen Content -->
                <div id="dosenContent" class="content-section" style="display: {{ $filterType === 'dosen' ? 'block' : 'none' }};">
                    @include('pages.Koordinator.DataDosen.current_dosen')
                </div>

                <!-- Profesional Content -->
                <div id="profesionalContent" class="content-section" style="display: {{ $filterType === 'profesional' ? 'block' : 'none' }};">
                    @include('pages.Koordinator.DataProfesional.current_profesional')
                </div>

                <!-- Mahasiswa Content -->
                <div id="mahasiswaContent" class="content-section" style="display: {{ $filterType === 'mahasiswa' ? 'block' : 'none' }};">
                    @include('pages.Koordinator.DataMahasiswa.current_mahasiswa')
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Data User page loaded - Redirect version');
    
    // Get elements
    const buttons = document.querySelectorAll('[data-filter]');
    
    // Get filter type from server-side variable
    const currentFilter = '{{ $filterType }}';
    console.log(`Current active filter: ${currentFilter}`);
    
    // Add event listeners to buttons
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            
            // If clicking the same filter, do nothing
            if (filter === currentFilter) {
                console.log(`Already on ${filter} tab`);
                return;
            }
            
            console.log(`Redirecting to ${filter} filter`);
            
            // Redirect to the same page with new filter parameter
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('filter_type', filter);
            
            // Keep search parameter if exists
            const searchParam = currentUrl.searchParams.get('search');
            if (searchParam) {
                currentUrl.searchParams.set('search', searchParam);
            }
            
            window.location.href = currentUrl.toString();
        });
    });
    
    console.log(`Redirect approach initialized - Active: ${currentFilter}`);
});
</script>

@endsection