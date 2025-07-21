<!-- Modal untuk Project Leader -->
<div class="modal fade" id="addLeaderModal" tabindex="-1" aria-labelledby="addLeaderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addLeaderModalLabel">Pilih Project Leader</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formLeader" action="{{ route('dosen.updateProjectLeader', $proyek->proyek_id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="jenisPL" class="form-label">Jenis Project Leader:</label>
                        <select id="jenisPL" name="leader_type" class="form-select" onchange="tampilkanNamaPL()" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="Dosen">Dosen</option>
                            <option value="Profesional">Profesional</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="namaPL" class="form-label">Nama Project Leader:</label>
                        <select id="namaPL" name="leader_id" class="form-select" required style="width: 100%;">
                            <option value="">-- Pilih Nama --</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-add">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal untuk Dosen -->
<div class="modal fade" id="addDosenModal" tabindex="-1" aria-labelledby="addDosenModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addDosenModalLabel">Tambah Anggota Dosen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formAddDosen" action="{{ route('dosen.tambahAnggotaDosen', $proyek->proyek_id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="dosen_select" class="form-label">Pilih Dosen</label>
                            <select class="form-select" id="dosen_select">
                                <option value="">-- Pilih Dosen --</option>
                                @foreach($dataDosen ?? [] as $dosen)
                                    @php
                                        $isLeader = ($projectLeader && 
                                                    $projectLeader->leader_type === 'Dosen' && 
                                                    $projectLeader->leader_id === $dosen->dosen_id);
                                    @endphp
                                    
                                    @if(!$isLeader)
                                        <option value="{{ $dosen->dosen_id }}" 
                                                data-nama="{{ $dosen->nama_dosen }}" 
                                                data-nidn="{{ $dosen->nidn_dosen ?? '' }}">
                                            {{ $dosen->nama_dosen }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" class="btn btn-add" id="btnAddToList">
                                Tambahkan ke Daftar
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive mb-3 mt-5">
                        <label for="selectedDosenTable" class="form-label">Daftar Dosen yang Dipilih</label>
                        <table class="table table-bordered" id="selectedDosenTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Dosen</th>
                                    <th>NIDN</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data dosen yang dipilih -->
                                <tr id="emptyRow">
                                    <td colspan="3" class="text-center">Belum ada dosen yang dipilih</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Input tersembunyi untuk menyimpan data dosen terakhir yang dipilih -->
                    <input type="hidden" name="dosen_id" id="dosen_id">
                    
                    <!-- Hidden input untuk menyimpan data dosen yang dipilih -->
                    <input type="hidden" name="selected_dosen" id="selectedDosenInput" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-add">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal untuk Profesional -->
<div class="modal fade" id="addProfesionalModal" tabindex="-1" aria-labelledby="addProfesionalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProfesionalModalLabel">Tambah Anggota Profesional</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formAddProfesional" action="{{ route('dosen.tambahAnggotaProfesional', $proyek->proyek_id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="profesional_select" class="form-label">Pilih Profesional</label>
                            <select class="form-select" id="profesional_select">
                                <option value="">-- Pilih Profesional --</option>
                                @foreach($dataProfesional ?? [] as $profesional)
                                    @php
                                        $isLeader = ($projectLeader && 
                                                    $projectLeader->leader_type === 'Profesional' && 
                                                    $projectLeader->leader_id === $profesional->profesional_id);
                                        
                                        // Get email from user table
                                        $userEmail = DB::table('d_user')
                                            ->where('user_id', $profesional->user_id)
                                            ->value('email');
                                    @endphp
                                    
                                    @if(!$isLeader)
                                        <option value="{{ $profesional->profesional_id }}" 
                                                data-nama="{{ $profesional->nama_profesional }}" 
                                                data-email="{{ $userEmail ?? '' }}">
                                            {{ $profesional->nama_profesional }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" class="btn btn-add" id="btnAddProfesionalToList">
                                Tambahkan ke Daftar
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive mb-3 mt-5">
                        <label for="selectedProfesionalTable" class="form-label">Daftar Profesional yang Dipilih</label>
                        <table class="table table-bordered" id="selectedProfesionalTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Profesional</th>
                                    <th>Email</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data profesional yang dipilih akan ditampilkan di sini -->
                                <tr id="emptyProfesionalRow">
                                    <td colspan="3" class="text-center">Belum ada profesional yang dipilih</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Input tersembunyi untuk menyimpan data profesional terakhir yang dipilih (agar backward compatible) -->
                    <input type="hidden" name="profesional_id" id="profesional_id">
                    
                    <!-- Hidden input untuk menyimpan data profesional yang dipilih -->
                    <input type="hidden" name="selected_profesional" id="selectedProfesionalInput" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-add">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal untuk Mahasiswa -->
<div class="modal fade" id="addMahasiswaModal" tabindex="-1" aria-labelledby="addMahasiswaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMahasiswaModalLabel">Tambah Anggota Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formAddMahasiswa" action="{{ route('dosen.tambahAnggotaMahasiswa', $proyek->proyek_id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="mahasiswa_select" class="form-label">Pilih Mahasiswa</label>
                            <select class="form-select" id="mahasiswa_select">
                                <option value="">-- Pilih Mahasiswa --</option>
                                @foreach($dataMahasiswa ?? [] as $mahasiswa)
                                    <option value="{{ $mahasiswa->mahasiswa_id }}" 
                                            data-nama="{{ $mahasiswa->nama_mahasiswa }}" 
                                            data-nim="{{ $mahasiswa->nim_mahasiswa ?? '' }}">
                                        {{ $mahasiswa->nama_mahasiswa }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" class="btn btn-add" id="btnAddMahasiswaToList">
                                Tambahkan ke Daftar
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive mb-3 mt-5">
                        <label for="selectedMahasiswaTable" class="form-label">Daftar Mahasiswa yang Dipilih</label>
                        <table class="table table-bordered" id="selectedMahasiswaTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Mahasiswa</th>
                                    <th>NIM</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data mahasiswa yang dipilih akan ditampilkan di sini -->
                                <tr id="emptyMahasiswaRow">
                                    <td colspan="3" class="text-center">Belum ada mahasiswa yang dipilih</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Input tersembunyi untuk menyimpan data mahasiswa terakhir yang dipilih (agar backward compatible) -->
                    <input type="hidden" name="mahasiswa_id" id="mahasiswa_id">
                    
                    <!-- Hidden input untuk menyimpan data mahasiswa yang dipilih -->
                    <input type="hidden" name="selected_mahasiswa" id="selectedMahasiswaInput" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-tutup" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-add">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Fixed script untuk modal anggota proyek
// Ganti script yang ada di modal_anggota_proyek.blade.php dengan ini

document.addEventListener('DOMContentLoaded', function() {
    console.log('Modal anggota script loaded');
    
    // Function to initialize all modal events
    function initializeModalEvents() {
        console.log('Initializing modal events...');
        
        // Check if jQuery is available
        if (typeof jQuery === 'undefined') {
            console.error('jQuery tidak ditemukan! Select2 membutuhkan jQuery.');
            return;
        }

        // Initialize Select2 untuk semua modal
        initializeSelect2();
        
        // Initialize Project Leader functionality
        initializeProjectLeader();
        
        // Initialize Dosen functionality
        initializeDosenModal();
        
        // Initialize Profesional functionality  
        initializeProfesionalModal();
        
        // Initialize Mahasiswa functionality
        initializeMahasiswaModal();
    }

    function initializeSelect2() {
        // Project Leader Modal Select2
        if ($('#namaPL').length) {
            $('#namaPL').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addLeaderModal'),
                placeholder: '-- Pilih Nama --',
                allowClear: true,
                width: '100%'
            });
        }
        
        // Dosen Modal Select2
        if ($('#dosen_select').length) {
            $('#dosen_select').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addDosenModal'),
                placeholder: '-- Pilih Dosen --',
                allowClear: true,
                width: '100%'
            });
        }
        
        // Profesional Modal Select2
        if ($('#profesional_select').length) {
            $('#profesional_select').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addProfesionalModal'),
                placeholder: '-- Pilih Profesional --',
                allowClear: true,
                width: '100%'
            });
        }
        
        // Mahasiswa Modal Select2
        if ($('#mahasiswa_select').length) {
            $('#mahasiswa_select').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addMahasiswaModal'),
                placeholder: '-- Pilih Mahasiswa --',
                allowClear: true,
                width: '100%'
            });
        }
    }

    function initializeProjectLeader() {
        // Project Leader functionality
        window.tampilkanNamaPL = function() {
            const jenisPL = document.getElementById('jenisPL').value;
            const namaPLDropdown = $('#namaPL');
            
            namaPLDropdown.empty().append('<option value="">-- Pilih Nama --</option>');
            
            if (jenisPL === 'Dosen') {
                // Options akan diisi dari PHP
                @if(isset($dataDosen))
                @foreach($dataDosen as $dosen)
                namaPLDropdown.append(new Option("{{ $dosen->nama_dosen }}", "{{ $dosen->dosen_id }}"));
                @endforeach
                @endif
            } else if (jenisPL === 'Profesional') {
                @if(isset($dataProfesional))
                @foreach($dataProfesional as $profesional)
                namaPLDropdown.append(new Option("{{ $profesional->nama_profesional }}", "{{ $profesional->profesional_id }}"));
                @endforeach
                @endif
            }
            
            namaPLDropdown.trigger('change');
        };

        // Event handler untuk modal Project Leader - menggunakan event delegation
        $(document).off('shown.bs.modal', '#addLeaderModal').on('shown.bs.modal', '#addLeaderModal', function() {
            $('#namaPL').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addLeaderModal'),
                placeholder: '-- Pilih Nama --',
                allowClear: true,
                width: '100%'
            });
        });

        // Set nilai yang sudah ada untuk Project Leader
        @if(isset($projectLeader))
        const existingLeaderType = "{{ $projectLeader->leader_type ?? '' }}";
        const existingLeaderId = "{{ $projectLeader->leader_id ?? '' }}";
        
        if (existingLeaderType) {
            document.getElementById('jenisPL').value = existingLeaderType;
            if (typeof window.tampilkanNamaPL === 'function') {
                window.tampilkanNamaPL();
            }

            if (existingLeaderId) {
                setTimeout(() => {
                    $('#namaPL').val(existingLeaderId).trigger('change');
                }, 100);
            }
        }
        @endif

        // Validasi form Project Leader
        $(document).off('submit', '#formLeader').on('submit', '#formLeader', function(event) {
            const jenisPL = document.getElementById('jenisPL').value;
            const namaPL = $('#namaPL').val();
            
            if (!jenisPL || !namaPL) {
                event.preventDefault();
                alert('Mohon lengkapi semua field!');
            }
        });
    }

    function initializeDosenModal() {
        // Array untuk menyimpan dosen yang dipilih
        if (!window.selectedDosen) {
            window.selectedDosen = [];
        }
        
        // Fungsi untuk memeriksa apakah dosen sudah dipilih
        function isDosenSelected(dosenId) {
            return window.selectedDosen.some(function(dosen) {
                return dosen.id === dosenId;
            });
        }
        
        // Fungsi untuk memperbarui tabel dan hidden input
        function updateSelectedDosenTable() {
            var tbody = $('#selectedDosenTable tbody');
            
            // Hapus semua row kecuali row kosong
            tbody.find('tr:not(#emptyRow)').remove();
            
            if (window.selectedDosen.length === 0) {
                $('#emptyRow').show();
            } else {
                $('#emptyRow').hide();
                
                window.selectedDosen.forEach(function(dosen, index) {
                    tbody.append(`
                        <tr>
                            <td>${dosen.nama}</td>
                            <td>${dosen.nidn || '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn-remove-dosen btn btn-sm btn-danger" data-index="${index}">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    `);
                });
            }
            
            // Update hidden input dengan data dosen yang dipilih
            $('#selectedDosenInput').val(JSON.stringify(window.selectedDosen.map(d => d.id)));
            
            // Set dosen_id dengan ID terakhir yang dipilih untuk kompatibilitas
            if (window.selectedDosen.length > 0) {
                $('#dosen_id').val(window.selectedDosen[window.selectedDosen.length - 1].id);
            } else {
                $('#dosen_id').val('');
            }
        }
        
        // Event click untuk tombol "Tambahkan ke Daftar" - menggunakan event delegation
        $(document).off('click', '#btnAddToList').on('click', '#btnAddToList', function() {
            console.log('Button Add Dosen clicked!');
            
            var select = $('#dosen_select');
            var dosenId = select.val();
            
            if (!dosenId) {
                swal.fire({
                    icon: 'warning',
                    title: 'Pilih Dosen',
                    text: 'Silakan pilih dosen terlebih dahulu!'
                });
                return;
            }
            
            if (isDosenSelected(dosenId)) {
                swal.fire({
                    icon: 'warning',
                    title: 'Dosen Sudah Ditambahkan',
                    text: 'Dosen ini sudah ditambahkan ke daftar!'
                });
                return;
            }
            
            var option = select.find('option:selected');
            var dosenData = {
                id: dosenId,
                nama: option.data('nama'),
                nidn: option.data('nidn')
            };
            
            window.selectedDosen.push(dosenData);
            updateSelectedDosenTable();
            
            // Reset select
            select.val('').trigger('change');
        });
        
        // Event click untuk tombol hapus dosen dari daftar
        $(document).off('click', '.btn-remove-dosen').on('click', '.btn-remove-dosen', function() {
            var index = $(this).data('index');
            window.selectedDosen.splice(index, 1);
            updateSelectedDosenTable();
        });
        
        // Event submit form
        $(document).off('submit', '#formAddDosen').on('submit', '#formAddDosen', function(e) {
            if (window.selectedDosen.length === 0) {
                e.preventDefault();
                swal.fire({
                    icon: 'warning',
                    title: 'Pilih Dosen',
                    text: 'Silakan pilih minimal satu dosen!'
                });
                return false;
            }
        });
        
        // Reset array saat modal dibuka
        $(document).off('shown.bs.modal', '#addDosenModal').on('shown.bs.modal', '#addDosenModal', function() {
            window.selectedDosen = [];
            updateSelectedDosenTable();
        });
        
        // Inisialisasi tabel
        updateSelectedDosenTable();
    }

    function initializeProfesionalModal() {
        // Array untuk menyimpan profesional yang dipilih
        if (!window.selectedProfesional) {
            window.selectedProfesional = [];
        }
        
        // Fungsi untuk memeriksa apakah profesional sudah dipilih
        function isProfesionalSelected(profesionalId) {
            return window.selectedProfesional.some(function(profesional) {
                return profesional.id === profesionalId;
            });
        }
        
        // Fungsi untuk memperbarui tabel dan hidden input
        function updateSelectedProfesionalTable() {
            var tbody = $('#selectedProfesionalTable tbody');
            
            // Hapus semua row kecuali row kosong
            tbody.find('tr:not(#emptyProfesionalRow)').remove();
            
            if (window.selectedProfesional.length === 0) {
                $('#emptyProfesionalRow').show();
            } else {
                $('#emptyProfesionalRow').hide();
                
                window.selectedProfesional.forEach(function(profesional, index) {
                    tbody.append(`
                        <tr>
                            <td>${profesional.nama}</td>
                            <td>${profesional.email || '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn-remove-profesional btn btn-sm btn-danger" data-index="${index}">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    `);
                });
            }
            
            // Update hidden input dengan data profesional yang dipilih
            $('#selectedProfesionalInput').val(JSON.stringify(window.selectedProfesional.map(p => p.id)));
            
            // Set profesional_id dengan ID terakhir yang dipilih untuk kompatibilitas
            if (window.selectedProfesional.length > 0) {
                $('#profesional_id').val(window.selectedProfesional[window.selectedProfesional.length - 1].id);
            } else {
                $('#profesional_id').val('');
            }
        }
        
        // Event click untuk tombol "Tambahkan ke Daftar" - menggunakan event delegation
        $(document).off('click', '#btnAddProfesionalToList').on('click', '#btnAddProfesionalToList', function() {
            console.log('Button Add Profesional clicked!');
            
            var select = $('#profesional_select');
            var profesionalId = select.val();
            
            if (!profesionalId) {
                alert('Silakan pilih profesional terlebih dahulu!');
                return;
            }
            
            if (isProfesionalSelected(profesionalId)) {
                alert('Profesional ini sudah ditambahkan ke daftar!');
                return;
            }
            
            var option = select.find('option:selected');
            var profesionalData = {
                id: profesionalId,
                nama: option.data('nama'),
                email: option.data('email')
            };
            
            window.selectedProfesional.push(profesionalData);
            updateSelectedProfesionalTable();
            
            // Reset select
            select.val('').trigger('change');
        });
        
        // Event click untuk tombol hapus profesional dari daftar
        $(document).off('click', '.btn-remove-profesional').on('click', '.btn-remove-profesional', function() {
            var index = $(this).data('index');
            window.selectedProfesional.splice(index, 1);
            updateSelectedProfesionalTable();
        });
        
        // Event submit form
        $(document).off('submit', '#formAddProfesional').on('submit', '#formAddProfesional', function(e) {
            if (window.selectedProfesional.length === 0) {
                e.preventDefault();
                swal.fire({
                    icon: 'warning',
                    title: 'Pilih Profesional',
                    text: 'Silakan pilih minimal satu profesional!'
                });
                return false;
            }
        });
        
        // Reset array saat modal dibuka
        $(document).off('shown.bs.modal', '#addProfesionalModal').on('shown.bs.modal', '#addProfesionalModal', function() {
            window.selectedProfesional = [];
            updateSelectedProfesionalTable();
        });
        
        // Inisialisasi tabel
        updateSelectedProfesionalTable();
    }

    function initializeMahasiswaModal() {
        // Array untuk menyimpan mahasiswa yang dipilih
        if (!window.selectedMahasiswa) {
            window.selectedMahasiswa = [];
        }
        
        // Fungsi untuk memeriksa apakah mahasiswa sudah dipilih
        function isMahasiswaSelected(mahasiswaId) {
            return window.selectedMahasiswa.some(function(mahasiswa) {
                return mahasiswa.id === mahasiswaId;
            });
        }
        
        // Fungsi untuk memperbarui tabel dan hidden input
        function updateSelectedMahasiswaTable() {
            var tbody = $('#selectedMahasiswaTable tbody');
            
            // Hapus semua row kecuali row kosong
            tbody.find('tr:not(#emptyMahasiswaRow)').remove();
            
            if (window.selectedMahasiswa.length === 0) {
                $('#emptyMahasiswaRow').show();
            } else {
                $('#emptyMahasiswaRow').hide();
                
                window.selectedMahasiswa.forEach(function(mahasiswa, index) {
                    tbody.append(`
                        <tr>
                            <td>${mahasiswa.nama}</td>
                            <td>${mahasiswa.nim || '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn-remove-mahasiswa btn btn-sm btn-danger" data-index="${index}">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    `);
                });
            }
            
            // Update hidden input dengan data mahasiswa yang dipilih
            $('#selectedMahasiswaInput').val(JSON.stringify(window.selectedMahasiswa.map(m => m.id)));
            
            // Set mahasiswa_id dengan ID terakhir yang dipilih untuk kompatibilitas
            if (window.selectedMahasiswa.length > 0) {
                $('#mahasiswa_id').val(window.selectedMahasiswa[window.selectedMahasiswa.length - 1].id);
            } else {
                $('#mahasiswa_id').val('');
            }
        }
        
        // Event click untuk tombol "Tambahkan ke Daftar" - menggunakan event delegation
        $(document).off('click', '#btnAddMahasiswaToList').on('click', '#btnAddMahasiswaToList', function() {
            console.log('Button Add Mahasiswa clicked!');
            
            var select = $('#mahasiswa_select');
            var mahasiswaId = select.val();
            
            if (!mahasiswaId) {
                alert('Silakan pilih mahasiswa terlebih dahulu!');
                return;
            }
            
            if (isMahasiswaSelected(mahasiswaId)) {
                alert('Mahasiswa ini sudah ditambahkan ke daftar!');
                return;
            }
            
            var option = select.find('option:selected');
            var mahasiswaData = {
                id: mahasiswaId,
                nama: option.data('nama'),
                nim: option.data('nim')
            };
            
            window.selectedMahasiswa.push(mahasiswaData);
            updateSelectedMahasiswaTable();
            
            // Reset select
            select.val('').trigger('change');
        });
        
        // Event click untuk tombol hapus mahasiswa dari daftar
        $(document).off('click', '.btn-remove-mahasiswa').on('click', '.btn-remove-mahasiswa', function() {
            var index = $(this).data('index');
            window.selectedMahasiswa.splice(index, 1);
            updateSelectedMahasiswaTable();
        });
        
        // Event submit form
        $(document).off('submit', '#formAddMahasiswa').on('submit', '#formAddMahasiswa', function(e) {
            if (window.selectedMahasiswa.length === 0) {
                e.preventDefault();
                swal.fire({
                    icon: 'warning',
                    title: 'Pilih Mahasiswa',
                    text: 'Silakan pilih minimal satu mahasiswa!'
                });
                return false;
            }
        });
        
        // Reset array saat modal dibuka
        $(document).off('shown.bs.modal', '#addMahasiswaModal').on('shown.bs.modal', '#addMahasiswaModal', function() {
            window.selectedMahasiswa = [];
            updateSelectedMahasiswaTable();
        });
        
        // Inisialisasi tabel
        updateSelectedMahasiswaTable();
    }

    // Initialize events immediately
    initializeModalEvents();
    
    // Re-initialize when project detail is loaded
    document.addEventListener('proyekDetailLoaded', function(event) {
        console.log('Proyek detail loaded, re-initializing modal events');
        setTimeout(function() {
            initializeModalEvents();
        }, 500);
    });
    
    // Re-initialize when any modal is shown
    $(document).on('shown.bs.modal', '.modal', function() {
        console.log('Modal shown, re-initializing events');
        setTimeout(function() {
            initializeModalEvents();
        }, 100);
    });
});
</script>