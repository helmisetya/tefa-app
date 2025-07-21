<!-- blade data my progres -->
<div class="data-progres-container flex-grow-1 pb-3" id="dataMyProgresContainer">
    <div class="card shadow-sm border-0 rounded-3 h-100">
        <div class="card-body">
            <div id="my-progres-proyek-section" class="title-table d-flex justify-content-between align-items-center mb-3">
                <h4 class="m-0">
                    Progres Saya
                </h4>
                <div class="d-flex gap-2 align-items-center">
                    <div class="position-relative">
                        <form id="searchMyProgresForm">
                            <input type="text" name="search_my_progres_proyek" id="searchMyProgres" class="form-control pe-5 form-search" placeholder="Cari Progres Saya..." value="">
                            <button type="submit" class="btn position-absolute top-50 end-0 translate-middle-y pe-2 py-2 border-0 bg-transparent">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="11.7664" cy="11.7669" r="8.98856" stroke="#130F26" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.0181 18.4854L21.5421 22.0002" stroke="#130F26" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" id="tableMyProgresProyek">
                    <thead>
                        <tr>
                            <th>Nama Progres</th>
                            <th>Status</th>
                            <th>Persentase</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Update</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data akan dimuat via AJAX -->
                    </tbody>
                </table>
            </div>
            <div id="emptyMyProgresMessage" class="text-center py-3 d-none">
                <div class="py-4">
                    <!-- Pesan kosong akan dimuat melalui JavaScript -->
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <!-- Info showing entries - akan diupdate via JavaScript -->
                <div id="myProgresProyekPaginationInfo" class="showing-text">
                    Showing 0 to 0 of 0 entries
                </div>
                
                <!-- Pagination links -->
                <div id="myProgresPagination">
                    <!-- Pagination akan dimuat via AJAX -->
                </div>
            </div>
        </div>
    </div>
 </div>


<!-- Modal Tambah Progres Saya - UPDATED VERSION WITH DATE FIELDS -->
<div class="modal fade" id="modalTambahProgresFromProfSelf" aria-hidden="true" aria-labelledby="modalTambahMyProgresLabel" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="formTambahMyProgres" novalidate>
                @csrf
                <!-- Hidden input untuk proyek_id -->
                <input type="hidden" name="proyek_id" id="my_proyek_id" value="{{ $proyek->proyek_id ?? '' }}">
                
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modalTambahMyProgresLabel">
                        Tambah Progres Saya
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body label-form">
                    <!-- Alert untuk error keseluruhan form -->
                    <div class="alert alert-danger d-none" id="my_form_progres_error"></div>
                    
                    <!-- Info untuk Progres Saya -->
                    <div class="alert alert-info alert-sm mb-3">
                        <i class="bi bi-info-circle me-2"></i>
                        <small>
                            <strong>Progres Saya:</strong> Progres yang Anda buat akan otomatis ditugaskan kepada Anda sesuai dengan posisi Anda di proyek ini.
                        </small>
                    </div>
                    
                    <div class="row mb-3">
                        <!-- Nama Progres -->
                        <div class="mb-3 col-md-6">
                            <label for="my_nama_progres" class="form-label">Nama Progres <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="my_nama_progres" name="nama_progres" required placeholder="Masukkan nama progres">
                            <div class="invalid-feedback" id="my_nama_progres_error"></div>
                        </div>
                        
                        <!-- Status Progres -->
                        <div class="mb-3 col-md-6">
                            <label for="my_status_progres" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="my_status_progres" name="status_progres" required>
                                <option value="" selected disabled>Pilih Status</option>
                                <option value="To Do">To Do</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Done">Done</option>
                            </select>
                            <div class="invalid-feedback" id="my_status_progres_error"></div>
                        </div>

                        <!-- Tanggal Mulai - Hidden by default -->
                        <div class="mb-3 col-md-6 d-none" id="my_tanggal_mulai_progres_section">
                            <label for="my_tanggal_mulai_progres" class="form-label">
                                Tanggal Mulai <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="my_tanggal_mulai_progres" name="tanggal_mulai_progres">
                            <div class="invalid-feedback" id="my_tanggal_mulai_progres_error"></div>
                            <small class="text-muted" id="my_tanggal_mulai_progres_hint"></small>
                        </div>

                        <!-- Tanggal Selesai - Hidden by default -->
                        <div class="mb-3 col-md-6 d-none" id="my_tanggal_selesai_progres_section">
                            <label for="my_tanggal_selesai_progres" class="form-label">
                                Tanggal Selesai <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="my_tanggal_selesai_progres" name="tanggal_selesai_progres">
                            <div class="invalid-feedback" id="my_tanggal_selesai_progres_error"></div>
                            <small class="text-muted" id="my_tanggal_selesai_progres_hint"></small>
                        </div>
                        
                        <!-- Persentase Progres -->
                        <div class="mb-3 col-md-6">
                            <label for="my_persentase_progres" class="form-label">Persentase Pengerjaan</label>
                            <div class="input-group">
                                <input type="number" min="0" max="100" class="form-control" id="my_persentase_progres" name="persentase_progres" required placeholder="0" value="0">
                                <span class="input-group-text">%</span>
                            </div>
                            <div class="invalid-feedback" id="my_persentase_progres_error"></div>
                        </div>
                        
                        <!-- Auto Assignment Display - Read Only -->
                        <div class="mb-3 col-md-6">
                            <label for="my_assignment_display" class="form-label">Ditugaskan Kepada</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="my_assignment_display" disabled value="{{ $profesionalInfo->nama_profesional ?? 'Nama tidak ditemukan' }}">
                            </div>
                            <small class="form-text text-muted">Otomatis ditugaskan kepada Anda</small>
                        </div>
                        
                        <!-- Hidden Assignment Fields -->
                        <input type="hidden" id="my_assigned_to" name="assigned_to" value="">
                        <input type="hidden" id="my_assigned_type_hidden" name="assigned_type" value="">
                        
                        <!-- Deskripsi -->
                        <div class="mb-3 col-12">
                            <label for="my_deskripsi_progres" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="my_deskripsi_progres" name="deskripsi_progres" rows="3" placeholder="Masukkan deskripsi progres"></textarea>
                            <div class="invalid-feedback" id="my_deskripsi_progres_error"></div>
                        </div>
                        
                        <div class="mt-3">
                            <div class="col-12 text-end">
                                <button type="button" class="btn btn-add" id="btnTambahkanKeDaftarMyProgres">
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Tambahkan ke Daftar
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="daftar-progres-container mt-5">
                        <h5>Daftar Progres yang Akan Ditambahkan</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Nama Progres</th>
                                        <th>Status</th>
                                        <th>Persentase</th>
                                        <th>Tanggal Mulai</th>
                                        <th>Tanggal Selesai</th>
                                        <th>Ditugaskan Kepada</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="daftarMyProgres">
                                    <tr id="emptyRowMyProgres">
                                        <td colspan="7" class="text-center">Belum ada progres yang ditambahkan ke daftar</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Hidden input untuk menyimpan data multiple progres -->
                        <input type="hidden" name="progres_data" id="myProgresJsonData" value="[]">
                        <input type="hidden" name="is_single" id="myIsSingleProgres" value="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup" id="btnCancelMyProgres" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-add" id="btnSimpanMyProgres">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit My Progres - FIXED VERSION -->
<div class="modal fade" id="modalEditMyProgres" tabindex="-1" aria-labelledby="modalEditMyProgresLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="formEditMyProgres" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="my_edit_progres_id" id="my_edit_progres_id">
                
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modalEditMyProgresLabel">Edit Progres Saya</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body label-form">
                    <!-- Error Alert -->
                    <div class="alert alert-danger d-none" id="my_edit_form_error" role="alert" style="margin-bottom: 1.5rem;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-triangle-fill me-2 flex-shrink-0" style="margin-top: 2px;"></i>
                            <div class="flex-grow-1" id="my_edit_form_error_content"></div>
                        </div>
                    </div>
                    
                    <!-- Info Alert -->
                    <div class="alert alert-info alert-sm mb-3">
                        <i class="bi bi-info-circle me-2"></i>
                        <small>
                            <strong>Edit Terbatas:</strong> Anda hanya dapat mengubah status, tanggal, deskripsi, dan detail pekerjaan untuk progres yang ditugaskan kepada Anda.
                        </small>
                    </div>
                    
                    <div class="row mb-3">
                        <!-- Nama Progres - READ ONLY -->
                        <div class="mb-3 col-md-6">
                            <label for="my_edit_nama_progres" class="form-label">Nama Progres</label>
                            <input type="text" class="form-control bg-light" id="my_edit_nama_progres" name="nama_progres" readonly>
                        </div>
                        
                        <!-- Status Progres - EDITABLE -->
                        <div class="mb-3 col-md-6">
                            <label for="my_edit_status_progres" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="my_edit_status_progres" name="status_progres" required>
                                <option value="" selected disabled>Pilih Status</option>
                                <option value="To Do">To Do</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Done">Done</option>
                            </select>
                            <div class="invalid-feedback" id="my_edit_status_progres_error"></div>
                        </div>
                        
                        <!-- Tanggal Mulai - EDITABLE (Conditional) -->
                        <div class="mb-3 col-md-6 d-none" id="my_edit_tanggal_mulai_progres_section">
                            <label for="my_edit_tanggal_mulai_progres" class="form-label">
                                Tanggal Mulai <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="my_edit_tanggal_mulai_progres" name="tanggal_mulai_progres">
                            <div class="invalid-feedback" id="my_edit_tanggal_mulai_progres_error"></div>
                            <small class="text-muted" id="my_edit_tanggal_mulai_progres_hint"></small>
                        </div>

                        <!-- Tanggal Selesai - EDITABLE (Conditional) -->
                        <div class="mb-3 col-md-6 d-none" id="my_edit_tanggal_selesai_progres_section">
                            <label for="my_edit_tanggal_selesai_progres" class="form-label">
                                Tanggal Selesai <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="my_edit_tanggal_selesai_progres" name="tanggal_selesai_progres">
                            <div class="invalid-feedback" id="my_edit_tanggal_selesai_progres_error"></div>
                            <small class="text-muted" id="my_edit_tanggal_selesai_progres_hint"></small>
                        </div>
                        
                        <!-- Persentase Progres - READ ONLY -->
                        <div class="mb-3 col-md-6">
                            <label for="my_edit_persentase_progres" class="form-label">Persentase Progres</label>
                            <div class="input-group">
                                <input type="number" min="0" max="100" class="form-control bg-light" id="my_edit_persentase_progres" name="persentase_progres" readonly>
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Otomatis dihitung dari detail pekerjaan atau status</small>
                            <div class="invalid-feedback" id="my_edit_persentase_progres_error"></div>
                        </div>
                        
                        <!-- Ditugaskan Kepada - READ ONLY -->
                        <div class="mb-3 col-md-6">
                            <label for="my_edit_assignment_display" class="form-label">Ditugaskan Kepada</label>
                            <input type="text" class="form-control bg-light" id="my_edit_assignment_display" readonly>
                        </div>
                        
                        <!-- Deskripsi - EDITABLE -->
                        <div class="mb-3 col-md-6">
                            <label for="my_edit_deskripsi_progres" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="my_edit_deskripsi_progres" name="deskripsi_progres" rows="3"></textarea>
                            <div class="invalid-feedback" id="my_edit_deskripsi_progres_error"></div>
                        </div>

                        <!-- Sub Progres Section - FULLY EDITABLE -->
                        <div class="col-12">
                            <hr class="my-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Detail Pekerjaan</h5>
                                <button type="button" class="btn btn-add" id="btnTambahMySubProgres">
                                    Tambah Detail Pekerjaan
                                </button>
                            </div>
                            
                            <!-- Alert untuk total persentase -->
                            <div class="alert alert-warning d-none" id="myAlertTotalPersentase">
                                <span id="myAlertTotalPersentaseText"></span>
                            </div>
                            
                            <!-- Form Input Sub Progres (hidden by default) -->
                            <div class="card mb-3 d-none" id="formMySubProgresContainer">
                                <div class="card-body">
                                    <h6>Tambah Detail Pekerjaan</h6>
                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <label for="my_nama_sub_progres" class="form-label">Nama Pekerjaan <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="my_nama_sub_progres" placeholder="Masukkan nama sub progres">
                                            <div class="invalid-feedback" id="my_nama_sub_progres_error"></div>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="my_persentase_sub_progres" class="form-label">Persentase Pengerjaan <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="number" min="0" max="100" class="form-control" id="my_persentase_sub_progres" placeholder="0">
                                                <span class="input-group-text">%</span>
                                            </div>
                                            <div class="invalid-feedback" id="my_persentase_sub_progres_error"></div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-success btn-sm" id="btnSimpanMySubProgres" title="Simpan">
                                                    <i class="bi bi-check"></i>
                                                </button>
                                                <button type="button" class="btn btn-secondary btn-sm" id="btnBatalMySubProgres" title="Batal">
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-12">
                                            <label for="my_deskripsi_sub_progres" class="form-label">Deskripsi</label>
                                            <textarea class="form-control" id="my_deskripsi_sub_progres" rows="2" placeholder="Deskripsi sub progres"></textarea>
                                            <div class="invalid-feedback" id="my_deskripsi_sub_progres_error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabel Sub Progres -->
                            <div class="table-responsive">
                                <table class="table table-striped" id="tableMySubProgres">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50%">Nama Sub Progres</th>
                                            <th width="20%">Persentase</th>
                                            <th width="30%">Deskripsi</th>
                                            <th width="20%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="mySubProgresTableBody">
                                        <tr id="emptyMySubProgresRow">
                                            <td colspan="4" class="text-center text-muted">
                                                Belum ada detail pekerjaan.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup btn-tutup-my" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-add" id="btnUpdateMyProgres">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize modal properly when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Ensure modal element exists and is properly initialized
    const modalElement = document.getElementById('modalEditMyProgres');
    if (modalElement) {
        // Initialize modal with Bootstrap
        window.myProgresModal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false
        });
        
        console.log('My Progres Modal initialized successfully');
    } else {
        console.warn('Modal #modalEditMyProgres not found in DOM');
    }
});
</script>

<style>
/* CSS untuk My Progres Edit Modal */
#my_edit_form_error {
    border-left: 4px solid #dc3545;
    background-color: #f8d7da;
    color: #721c24;
    font-weight: 500;
}

#my_edit_form_error.show {
    display: block !important;
}

.my-dynamic-error-alert {
    animation: slideDown 0.3s ease-out;
    border-left: 4px solid #dc3545;
}

.my-status-suggestion {
    border-left: 4px solid #0dcaf0;
    background-color: #cff4fc;
    animation: slideDown 0.3s ease-out;
}

/* Read-only field styling */
.form-control.bg-light:read-only {
    background-color: #f8f9fa !important;
    opacity: 0.8;
    cursor: not-allowed;
}

/* Green theme for my progres */
#modalEditMyProgres .btn-success {
    background-color: #198754;
    border-color: #198754;
}

#modalEditMyProgres .btn-success:hover {
    background-color: #157347;
    border-color: #146c43;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>