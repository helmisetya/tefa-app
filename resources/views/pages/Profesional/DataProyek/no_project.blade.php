{{-- File: resources/views/pages/Dosen/DataProyek/no_project.blade.php --}}
@extends('layouts.app')

@section('title', 'TEFA | Data Proyek')

@section('content')
<div class="main-layout">
    <!-- Sidebar -->
    @include('layouts.Profesional.sidebar')
    
    <div class="main-content">
        @include('layouts.Profesional.header')

        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item active" aria-current="page">
                        Data Proyek
                    </li>
                </ol>
            </nav>
        </div>
        
        <div class="content-table">
            <div class="no-project-container text-center py-5">
                <div class="no-project-icon mb-4">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9 12L11 14L15 10M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="#6B7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h4 class="text-muted mb-3">Belum Ada Proyek</h4>
                <p class="text-muted mb-4">
                    Anda belum mengikuti atau memimpin proyek apapun.<br>
                    Silakan hubungi koordinator untuk bergabung dengan proyek.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
.no-project-container {
    min-height: 400px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.no-project-icon {
    opacity: 0.6;
}

.no-project-container h4 {
    font-weight: 600;
}

.no-project-container p {
    max-width: 400px;
    line-height: 1.6;
}
</style>
@endsection