<header class="header bg-white shadow-sm">
    <div class="container-fluid h-100">
        <div class="row align-items-center h-100">
            {{-- Kolom tengah: Project Select2 (hanya untuk Dosen) --}}
            <div class="col-md-8">
                @if(session('role') === 'Dosen' && isset($proyekList) && $proyekList->count() > 0 && $proyekList->isNotEmpty())
                <div class="d-flex align-items-center">
                    <span class="mx-3 fw-bold" style="font-size: 16px;">Proyek:</span>
                    <div style="min-width: 300px;">
                        <select class="form-select" id="projectSelect" style="width: 100%;">
                            <option value="">Pilih Proyek</option>
                            @foreach($proyekList as $proyek)
                                @php
                                $statusClass = match($proyek->status_proyek) {
                                    'Done' => 'bg-success',    
                                    'In Progress' => 'bg-primary', 
                                    'Initiation' => 'bg-secondary',
                                    default => 'bg-info'    
                                };
                                @endphp
                                <option value="{{ $proyek->proyek_id }}" 
                                        data-status="{{ $proyek->status_proyek }}"
                                        data-status-class="{{ $statusClass }}"
                                        data-peran="{{ $proyek->peran }}"
                                        {{ isset($activeProyekId) && $activeProyekId == $proyek->proyek_id ? 'selected' : '' }}>
                                    {{ $proyek->nama_proyek }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @elseif(session('role') === 'Dosen')
                {{-- Tampilkan pesan jika dosen tidak mengikuti proyek apapun --}}
                <div class="d-flex align-items-center">
                    <span class="mx-3 text-muted" style="font-size: 14px;">
                        <i class="bi bi-info-circle me-1"></i>Anda belum mengikuti proyek apapun
                    </span>
                </div>
                @endif
            </div>
            
            {{-- Kolom kanan: Info User --}}
            <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-end">
                    <div class="me-2">
                        @if(session('profile_img'))
                            <img src="{{ asset(session('profile_img')) }}" alt="Profile Image" class="rounded-circle" width="35" height="35">
                        @else
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                <span>{{ substr(session('nama') ?? 'K', 0, 1) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="text-start">
                        <small class="d-block fw-bold" style="font-size: 13px;">{{ session('nama') ?? 'KOORDINATOR TEFA' }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {

    if ($('#projectSelect').length === 0) {
        return;
    }
    
    // Initialize Select2
    $('#projectSelect').select2({
        placeholder: 'Pilih atau cari proyek...',
        allowClear: false,
        width: '100%',
        language: {
            noResults: function() {
                return "Tidak ada hasil ditemukan";
            },
            searching: function() {
                return "Mencari...";
            },
            loadingMore: function() {
                return "Memuat lebih banyak...";
            }
        },
        templateResult: formatProjectOption,
        templateSelection: formatProjectSelection,
        escapeMarkup: function(markup) {
            return markup;
        }
    });

    // Auto-select default project jika belum ada yang terpilih
    const currentSelection = $('#projectSelect').val();
    if (!currentSelection) {
        autoSelectDefaultProject();
    }

    // Handle selection change
    $('#projectSelect').on('change', function() {
        const selectedValue = $(this).val();
        
        if (selectedValue) {
            setActiveProject(selectedValue);
        }
    });
});


function autoSelectDefaultProject() {
    const $select = $('#projectSelect');
    
    if ($select.length === 0) {
        return;
    }
    
    const $options = $select.find('option');
    
    if ($options.length <= 1) {
        return;
    }
    
    const currentPath = window.location.pathname;
    const isKeuanganPage = currentPath.includes('keuangan') || 
                          currentPath.includes('keluar') || 
                          currentPath.includes('masuk') ||
                          currentPath.includes('no-access');
    
    console.log('autoSelectDefaultProject debug:', {
        current_path: currentPath,
        is_keuangan_page: isKeuanganPage,
        options_count: $options.length
    });
    
    const serverActiveProyek = '{{ $activeProyekId ?? "" }}';
    
    if (serverActiveProyek) {
        const serverOption = $select.find(`option[value="${serverActiveProyek}"]`);
        const peranDosen = serverOption.data('peran');
        
        console.log('Server active project found:', {
            proyek_id: serverActiveProyek,
            peran_dosen: peranDosen,
            is_keuangan_page: isKeuanganPage
        });
        
        $select.val(serverActiveProyek).trigger('change.select2');
        $select.data('current-active', serverActiveProyek);
        return;
    }
    
    // Rest of the function...
}

// Format untuk tampilan option dalam dropdown
function formatProjectOption(option) {
    if (!option.id) {
        return option.text;
    }
    
    const $option = $(option.element);
    const status = $option.data('status');
    const statusClass = $option.data('status-class');
    const peran = $option.data('peran');
    
    if (!status) {
        return option.text;
    }
    
    const peranBadgeClass = peran === 'Project Leader' ? 'bg-warning' : 'bg-secondary';
    
    return $(`
        <div class="d-flex flex-column">
            <div class="fw-semibold">${option.text}</div>
            <div class="text-muted small d-flex align-items-center">
                <span class="badge ${statusClass} me-2" style="font-size: 0.7rem;">${status}</span>
                <span class="badge ${peranBadgeClass}" style="font-size: 0.7rem;">${peran}</span>
            </div>
        </div>
    `);
}

// Format untuk tampilan selection (yang terpilih)
function formatProjectSelection(option) {
    if (!option.id) {
        return option.text;
    }
    
    const $option = $(option.element);
    const peran = $option.data('peran');
    
    if (peran) {
        return `${option.text}`;
    }
    
    return option.text;
}

// Di DataKeluarKeuanganProyekDosenController.php
function setActiveProject(proyekId, silentMode = false) {
    if ($('#projectSelect').length === 0) {
        return;
    }
    
    $('#projectSelect').prop('disabled', true);
    
    if (!silentMode) {
        const originalPlaceholder = $('#projectSelect').data('select2').options.options.placeholder;
        $('#projectSelect').data('select2').options.options.placeholder = 'Loading...';
    }
    
    fetch('{{ route("dosen.setActiveProject") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            proyek_id: proyekId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#projectSelect').data('current-active', proyekId);
            
            if (!silentMode) {
                const currentPath = window.location.pathname;
                const isKeuanganPage = currentPath.includes('keuangan') || 
                                     currentPath.includes('keluar') || 
                                     currentPath.includes('masuk') ||
                                     currentPath.includes('no-access'); // ✅ TAMBAHAN: include no-access page
                
                if (isKeuanganPage) {
                    // ✅ PERBAIKAN: Selalu redirect berdasarkan role, tidak peduli halaman saat ini
                    if (data.is_project_leader) {
                        console.log('Redirecting to keuangan detail for project leader');
                        window.location.href = '{{ route("dosen.detailDataKeluarKeuanganProyek", ":proyekId") }}'.replace(':proyekId', proyekId);
                    } else {
                        console.log('Redirecting to no access for non-leader');
                        window.location.href = '{{ route("dosen.noKeuanganAccess") }}';
                    }
                } else {
                    // Jika di halaman lain, redirect ke data proyek
                    window.location.href = '{{ route("dosen.dataProyek") }}';
                }
            } else {
                $('#projectSelect').prop('disabled', false);
            }
        } else {
            $('#projectSelect').prop('disabled', false);
            
            if (!silentMode) {
                const originalPlaceholder = $('#projectSelect').data('select2').options.options.placeholder || 'Pilih atau cari proyek...';
                $('#projectSelect').data('select2').options.options.placeholder = originalPlaceholder;
                alert(data.message || 'Gagal mengubah proyek aktif');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        $('#projectSelect').prop('disabled', false);
        
        if (!silentMode) {
            const originalPlaceholder = $('#projectSelect').data('select2').options.options.placeholder || 'Pilih atau cari proyek...';
            $('#projectSelect').data('select2').options.options.placeholder = originalPlaceholder;
            alert('Terjadi kesalahan saat mengubah proyek aktif');
        }
    });
}
</script>


<style>
.select2-container--default .select2-selection--single {
    height: 38px;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: #495057;
    line-height: 36px;
    padding-left: 12px;
    padding-right: 40px; /* Tambah padding kanan untuk memberi ruang arrow */
}

/* Styling untuk Arrow - posisi dan alignment */
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px; /* Sesuaikan dengan tinggi selection */
    right: 8px; /* Geser arrow lebih ke kiri dari kanan */
    top: 1px; /* Adjust posisi vertikal */
    width: 20px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow b {
    border-color: #6c757d transparent transparent transparent;
    border-style: solid;
    border-width: 5px 4px 0 4px;
    height: 0;
    left: 50%;
    margin-left: -4px;
    margin-top: -2px;
    position: absolute;
    top: 50%; /* Posisikan di tengah vertikal */
    width: 0;
}

/* Arrow saat dropdown terbuka */
.select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
    border-color: transparent transparent #6c757d transparent;
    border-width: 0 4px 5px 4px;
}

.select2-dropdown {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.select2-container--default .select2-search--dropdown .select2-search__field {
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    padding: 8px 12px;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #0d6efd;
    color: white;
}

.select2-container--default .select2-results__option[aria-selected=true] {
    background-color: #e9ecef;
    color: #495057;
}

/* Responsive */
@media (max-width: 768px) {
    .header .row {
        flex-wrap: wrap;
    }
    
    .header .col-md-8 {
        order: 3;
        width: 100%;
        margin-top: 10px;
        justify-content: center !important;
    }
    
    .header .col-md-8 > div {
        width: 100%;
        justify-content: center !important;
    }
    
    .header .col-md-8 > div > div {
        min-width: 250px !important;
    }
}

/* Loading state */
.select2-container--default.select2-container--disabled .select2-selection--single {
    background-color: #e9ecef;
    cursor: not-allowed;
}

.select2-container--default.select2-container--disabled .select2-selection--single .select2-selection__arrow b {
    border-color: #adb5bd transparent transparent transparent;
}

/* Custom badge styling dalam dropdown */
.select2-results__option .badge {
    font-size: 0.7rem !important;
    padding: 0.2rem 0.4rem !important;
}

/* Hover effect untuk arrow */
.select2-container--default .select2-selection--single:hover .select2-selection__arrow b {
    border-top-color: #495057;
}

/* Focus state arrow */
.select2-container--default.select2-container--focus .select2-selection--single .select2-selection__arrow b {
    border-top-color: #0d6efd;
}
</style>