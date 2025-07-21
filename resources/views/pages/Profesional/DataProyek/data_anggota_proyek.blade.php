<div class="anggota-proyek-container flex-grow-1 me-3">
    <div class="card shadow-sm border-0 rounded-3 h-100">
        <div class="card-body">
            <h5 class="fw-bold mb-4">Anggota Proyek</h5>
            
            {{-- Hanya tampilkan handling_error di bagian anggota proyek --}}
            @include('components.handling_error', ['section' => 'anggota_proyek'])
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card-project-leader h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="card-subtitle mb-0">Project Leader</div>
                            <!-- Di tempat tombol Edit -->
                            @if(!$isLeader && !$isMember)
                                <button type="button" class="btn btn-add btn-sm px-3 py-1 rounded-pill" data-bs-toggle="modal" data-bs-target="#addLeaderModal">Edit</button>
                            @endif
                        </div>
                        
                        @if(isset($projectLeader) && $leaderInfo)
                        <div class="d-flex align-items-center justify-content-between py-2">
                            <div class="text-anggota">
                                {{ $leaderInfo->nama }}
                            </div>
                        </div>
                        @else
                        <p class="text-muted small">Belum ada project leader</p>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Anggota Dosen Section -->
                    <div class="card-project-leader h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-subtitle mb-0">Dosen</h6>
                            @if($isLeader)
                                <button type="button" class="btn btn-add btn-sm px-3 py-1 rounded-pill" data-bs-toggle="modal" data-bs-target="#addDosenModal">
                                    Tambah
                                </button>
                            @endif
                        </div>
                        
                        @if(isset($anggotaDosen) && count($anggotaDosen) > 0)
                            <div class="list-anggota">
                                @foreach($anggotaDosen as $anggota)
                                    <div class="d-flex align-items-center justify-content-between py-2">
                                        <div>
                                            <div class="text-anggota">{{ $anggota->nama_dosen }}</div>
                                        </div>
                                        <div>
                                            @if($isLeader)
                                            <form action="{{ route('profesional.hapusAnggotaDosen', ['proyekId' => $proyek->proyek_id, 'memberId' => $anggota->project_member_dosen_id]) }}" method="POST" class="d-inline delete-form-dosen">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm border-0 bg-transparent p-0 btn-delete-dosen" data-nama="{{ $anggota->nama_dosen }}">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M21.7627 13.2734C21.7627 18.677 17.6296 23.0575 12.5312 23.0575C7.43286 23.0575 3.2998 18.677 3.2998 13.2734C3.2998 7.86976 7.43286 3.48926 12.5312 3.48926C17.6296 3.48926 21.7627 7.86976 21.7627 13.2734ZM15.9478 8.19757L16.0215 8.12654C16.4027 7.79716 16.965 7.82103 17.3203 8.19757C17.6756 8.57412 17.6981 9.17013 17.3873 9.57414L17.3203 9.65228L13.9038 13.2734L17.3204 16.8945C17.6994 17.2963 17.6994 17.9475 17.3204 18.3492C16.9413 18.751 16.3268 18.751 15.9478 18.3492L12.5312 14.7281L9.11464 18.3492C8.73563 18.751 8.12112 18.751 7.74211 18.3492C7.3631 17.9475 7.3631 17.2963 7.74211 16.8945L11.1587 13.2734L7.74214 9.65227L7.67513 9.57414C7.36436 9.17012 7.38687 8.57411 7.74214 8.19757C8.09742 7.82102 8.65976 7.79716 9.04095 8.12654L9.11467 8.19757L12.5312 11.8187L15.9478 8.19757Z" fill="#E56F8C"/>
                                                    </svg>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small">Belum ada anggota dosen</p>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Anggota Profesional Section -->
                    <div class="card-project-leader h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-subtitle mb-0">Profesional</h6>
                            <!-- Tombol Tambah Anggota Profesional -->
                            @if($isLeader)
                                <button type="button" class="btn btn-add btn-sm px-3 py-1 rounded-pill" data-bs-toggle="modal" data-bs-target="#addProfesionalModal">
                                    Tambah
                                </button>
                            @endif
                        </div>
                        
                        @if(isset($anggotaProfesional) && count($anggotaProfesional) > 0)
                            <div class="list-anggota">
                                @foreach($anggotaProfesional as $anggota)
                                    <div class="d-flex align-items-center justify-content-between py-2">
                                        <div>
                                            <div class="text-anggota">{{ $anggota->nama_profesional }}</div>
                                        </div>
                                        <div>
                                            @if($isLeader)
                                            <form action="{{ route('profesional.hapusAnggotaProfesional', ['proyekId' => $proyek->proyek_id, 'memberId' => $anggota->project_member_profesional_id]) }}" method="POST" class="d-inline delete-form-profesional">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm border-0 bg-transparent p-0 btn-delete-profesional" data-nama="{{ $anggota->nama_profesional }}">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M21.7627 13.2734C21.7627 18.677 17.6296 23.0575 12.5312 23.0575C7.43286 23.0575 3.2998 18.677 3.2998 13.2734C3.2998 7.86976 7.43286 3.48926 12.5312 3.48926C17.6296 3.48926 21.7627 7.86976 21.7627 13.2734ZM15.9478 8.19757L16.0215 8.12654C16.4027 7.79716 16.965 7.82103 17.3203 8.19757C17.6756 8.57412 17.6981 9.17013 17.3873 9.57414L17.3203 9.65228L13.9038 13.2734L17.3204 16.8945C17.6994 17.2963 17.6994 17.9475 17.3204 18.3492C16.9413 18.751 16.3268 18.751 15.9478 18.3492L12.5312 14.7281L9.11464 18.3492C8.73563 18.751 8.12112 18.751 7.74211 18.3492C7.3631 17.9475 7.3631 17.2963 7.74211 16.8945L11.1587 13.2734L7.74214 9.65227L7.67513 9.57414C7.36436 9.17012 7.38687 8.57411 7.74214 8.19757C8.09742 7.82102 8.65976 7.79716 9.04095 8.12654L9.11467 8.19757L12.5312 11.8187L15.9478 8.19757Z" fill="#E56F8C"/>
                                                    </svg>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small">Belum ada anggota profesional</p>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Anggota Mahasiswa Section -->
                    <div class="card-project-leader h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-subtitle mb-0">Mahasiswa</h6>
                            <!-- Tombol Tambah Anggota Mahasiswa -->
                            @if($isLeader)
                                <button type="button" class="btn btn-add btn-sm px-3 py-1 rounded-pill" data-bs-toggle="modal" data-bs-target="#addMahasiswaModal">
                                    Tambah
                                </button>
                            @endif
                        </div>
                        
                        @if(isset($anggotaMahasiswa) && count($anggotaMahasiswa) > 0)
                            <div class="list-anggota">
                                @foreach($anggotaMahasiswa as $anggota)
                                    <div class="d-flex align-items-center justify-content-between py-2">
                                        <div>
                                            <div class="text-anggota">{{ $anggota->nama_mahasiswa }}</div>
                                        </div>
                                        <div>
                                            @if($isLeader)
                                                <form action="{{ route('profesional.hapusAnggotaMahasiswa', ['proyekId' => $proyek->proyek_id, 'memberId' => $anggota->project_member_mahasiswa_id]) }}" method="POST" class="d-inline delete-form-mahasiswa">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm border-0 bg-transparent p-0 btn-delete-mahasiswa" data-nama="{{ $anggota->nama_mahasiswa }}">
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M21.7627 13.2734C21.7627 18.677 17.6296 23.0575 12.5312 23.0575C7.43286 23.0575 3.2998 18.677 3.2998 13.2734C3.2998 7.86976 7.43286 3.48926 12.5312 3.48926C17.6296 3.48926 21.7627 7.86976 21.7627 13.2734ZM15.9478 8.19757L16.0215 8.12654C16.4027 7.79716 16.965 7.82103 17.3203 8.19757C17.6756 8.57412 17.6981 9.17013 17.3873 9.57414L17.3203 9.65228L13.9038 13.2734L17.3204 16.8945C17.6994 17.2963 17.6994 17.9475 17.3204 18.3492C16.9413 18.751 16.3268 18.751 15.9478 18.3492L12.5312 14.7281L9.11464 18.3492C8.73563 18.751 8.12112 18.751 7.74211 18.3492C7.3631 17.9475 7.3631 17.2963 7.74211 16.8945L11.1587 13.2734L7.74214 9.65227L7.67513 9.57414C7.36436 9.17012 7.38687 8.57411 7.74214 8.19757C8.09742 7.82102 8.65976 7.79716 9.04095 8.12654L9.11467 8.19757L12.5312 11.8187L15.9478 8.19757Z" fill="#E56F8C"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small">Belum ada anggota mahasiswa</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @include('pages.Profesional.DataProyek.modal_anggota_proyek')
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function untuk konfirmasi hapus dengan SweetAlert
    function confirmDelete(button, title, text, type) {
        const nama = button.getAttribute('data-nama');
        const form = button.closest(`form.delete-form-${type}`);
        
        if (!form) {
            console.error(`Form tidak ditemukan untuk type: ${type}`);
            return;
        }
        
        Swal.fire({
            title: title,
            text: text.replace('{nama}', nama),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Tampilkan loading
                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Sedang memproses permintaan Anda',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Submit form
                form.submit();
            }
        });
    }
    
    // Event listener untuk hapus anggota dosen
    document.querySelectorAll('.btn-delete-dosen').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            confirmDelete(
                this,
                'Hapus Anggota Dosen?',
                'Apakah Anda yakin ingin menghapus "{nama}" dari anggota dosen proyek ini?',
                'dosen'
            );
        });
    });

    // Event listener untuk hapus anggota profesional
    document.querySelectorAll('.btn-delete-profesional').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            confirmDelete(
                this,
                'Hapus Anggota Profesional?',
                'Apakah Anda yakin ingin menghapus "{nama}" dari anggota profesional proyek ini?',
                'profesional'
            );
        });
    });

    // Event listener untuk hapus anggota mahasiswa
    document.querySelectorAll('.btn-delete-mahasiswa').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            confirmDelete(
                this,
                'Hapus Anggota Mahasiswa?',
                'Apakah Anda yakin ingin menghapus "{nama}" dari anggota mahasiswa proyek ini?',
                'mahasiswa'
            );
        });
    });
    
    // Handle response jika ada error
    @if(session('error'))
        Swal.fire({
            title: 'Error!',
            text: '{{ session('error') }}',
            icon: 'error',
            confirmButtonText: 'OK'
        });
    @endif
    
    // Handle response jika berhasil
    @if(session('success'))
        Swal.fire({
            title: 'Berhasil!',
            text: '{{ session('success') }}',
            icon: 'success',
            confirmButtonText: 'OK',
            timer: 3000,
            timerProgressBar: true
        });
    @endif
});
</script>