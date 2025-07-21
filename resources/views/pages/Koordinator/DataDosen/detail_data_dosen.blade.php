{{-- resources/views/pages/Koordinator/DataDosen/detail_data_dosen.blade.php --}}
@extends('layouts.app')

@section('title', 'TEFA | Detail Data Dosen')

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
                        @php
                            $returnTab = request('returnTab', 'dosen');
                            $backUrl = route('koordinator.dataUser') . '?tab=' . $returnTab;
                        @endphp
                        <a href="{{ $backUrl }}" id="breadcrumb-back-link">
                            Data User
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Detail Data Dosen
                    </li>
                </ol>
            </nav>
        </div>

        <div>
            @include('pages.Koordinator.DataDosen.data_dosen')
        </div>
        
        <div>
            @include('pages.Koordinator.DataDosen.riwayat_proyek_dosen')
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Detail Data Dosen loaded with Tab State Management');
    
    // Ambil parameter returnTab dari URL
    const urlParams = new URLSearchParams(window.location.search);
    const returnTab = urlParams.get('returnTab') || 'dosen';
    
    console.log('Return tab:', returnTab);
    
    // Update semua link yang mengarah kembali ke Data User
    const backLinks = document.querySelectorAll('#breadcrumb-back-link, #back-button');
    backLinks.forEach(link => {
        const currentHref = link.getAttribute('href');
        // Pastikan parameter tab sudah ada di URL
        if (!currentHref.includes('tab=')) {
            const separator = currentHref.includes('?') ? '&' : '?';
            link.setAttribute('href', currentHref + separator + 'tab=' + returnTab);
        }
    });
    
    // Jika ada form di halaman ini, tambahkan field hidden untuk returnTab
    const forms = document.querySelectorAll('form[action*="updateData"], form[action*="tambah"], form[action*="edit"]');
    forms.forEach(form => {
        // Cek apakah sudah ada input returnTab
        let returnTabInput = form.querySelector('input[name="returnTab"]');
        if (!returnTabInput) {
            returnTabInput = document.createElement('input');
            returnTabInput.type = 'hidden';
            returnTabInput.name = 'returnTab';
            returnTabInput.value = returnTab;
            form.appendChild(returnTabInput);
        }
    });
    
    // Update semua modal dan form untuk include returnTab
    const modalForms = document.querySelectorAll('.modal form');
    modalForms.forEach(form => {
        let returnTabInput = form.querySelector('input[name="returnTab"]');
        if (!returnTabInput) {
            returnTabInput = document.createElement('input');
            returnTabInput.type = 'hidden';
            returnTabInput.name = 'returnTab';
            returnTabInput.value = returnTab;
            form.appendChild(returnTabInput);
        }
    });
    
    // Update delete links untuk include returnTab parameter
    const deleteLinks = document.querySelectorAll('a[href*="delete"], form[action*="delete"]');
    deleteLinks.forEach(element => {
        if (element.tagName === 'A') {
            const currentHref = element.getAttribute('href');
            if (currentHref && !currentHref.includes('returnTab=')) {
                const separator = currentHref.includes('?') ? '&' : '?';
                element.setAttribute('href', currentHref + separator + 'returnTab=' + returnTab);
            }
        } else if (element.tagName === 'FORM') {
            let returnTabInput = element.querySelector('input[name="returnTab"]');
            if (!returnTabInput) {
                returnTabInput = document.createElement('input');
                returnTabInput.type = 'hidden';
                returnTabInput.name = 'returnTab';
                returnTabInput.value = returnTab;
                element.appendChild(returnTabInput);
            }
        }
    });
    
    // Function untuk navigasi kembali dengan tab yang tepat
    window.navigateBackToDataUser = function() {
        const backUrl = '{{ route("koordinator.dataUser") }}' + '?tab=' + returnTab;
        window.location.href = backUrl;
    };
    
    // Override any existing form submissions to include returnTab
    const submitButtons = document.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const form = this.closest('form');
            if (form && !form.querySelector('input[name="returnTab"]')) {
                const returnTabInput = document.createElement('input');
                returnTabInput.type = 'hidden';
                returnTabInput.name = 'returnTab';
                returnTabInput.value = returnTab;
                form.appendChild(returnTabInput);
            }
        });
    });
    
    console.log('Return tab management initialized for detail page');
});

// Function global untuk navigasi kembali (dapat dipanggil dari manapun)
function navigateBackWithTab() {
    const urlParams = new URLSearchParams(window.location.search);
    const returnTab = urlParams.get('returnTab') || 'dosen';
    const backUrl = '{{ route("koordinator.dataUser") }}' + '?tab=' + returnTab;
    window.location.href = backUrl;
}
</script>

<style>
/* Style untuk tombol kembali */
#back-button {
    background-color: #6c757d;
    border-color: #6c757d;
    color: white;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    text-decoration: none;
    transition: all 0.3s ease;
}

#back-button:hover {
    background-color: #5a6268;
    border-color: #545b62;
    color: white;
    transform: translateY(-1px);
}

#back-button i {
    margin-right: 0.5rem;
}

/* Breadcrumb styling */
.breadcrumb-item a {
    color: #3C21F7;
    text-decoration: none;
    font-weight: 500;
}

.breadcrumb-item a:hover {
    color: #2f1ac6;
    text-decoration: underline;
}

.breadcrumb-item.active {
    color: #6c757d;
    font-weight: 500;
}

/* Header styling */
.d-flex.justify-content-between h4 {
    color: #495057;
    font-weight: 600;
}

/* Section styling */
.section-data-dosen {
    background-color: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

/* Responsive design */
@media (max-width: 768px) {
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start !important;
    }
    
    #back-button {
        align-self: flex-end;
    }
}
</style>

@endsection

@push('scripts')
    @vite('resources/js/Koordinator/data_dosen.js')
@endpush