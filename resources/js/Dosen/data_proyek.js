document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 (existing code remains the same)
    $('#jenis_proyek, #mitra_id').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#exampleModalToggle')
    });

    $('.select2-dosen, .select2-profesional').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#exampleModalToggle'),
        placeholder: 'Cari nama...',
        allowClear: true
    });

    // Project Leader Type Change Handler (existing code remains the same)
    $('#leader_type').change(function() {
        const selectedType = $(this).val();
        
        $('#dosen_leader_section, #profesional_leader_section').hide();
        $('#dosen_leader_id, #profesional_leader_id').val(null).trigger('change');
        
        if (selectedType === 'Dosen') {
            $('#dosen_leader_section').show();
            $('#profesional_leader_id').prop('disabled', true).prop('required', false);
            $('#dosen_leader_id').prop('disabled', false).prop('required', true);
        } else if (selectedType === 'Profesional') {
            $('#profesional_leader_section').show();
            $('#dosen_leader_id').prop('disabled', true).prop('required', false);
            $('#profesional_leader_id').prop('disabled', false).prop('required', true);
        }
    });

    // Date Validation (existing code remains the same)
    $('#tanggal_mulai, #tanggal_selesai').change(function() {
        const tanggalMulai = $('#tanggal_mulai').val();
        const tanggalSelesai = $('#tanggal_selesai').val();
        
        if (tanggalMulai && tanggalSelesai && new Date(tanggalMulai) > new Date(tanggalSelesai)) {
            alert('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            $('#tanggal_selesai').val('');
        }
    });

    // Currency Formatting Function (existing)
    function formatCurrency(value) {
        let numericValue = value.replace(/\D/g, '');
        if (numericValue !== '') {
            numericValue = parseInt(numericValue, 10).toLocaleString('id-ID');
        }
        return numericValue;
    }

    // Parse Currency Function (existing)
    function parseCurrency(value) {
        if (!value) return 0;
        return parseInt(value.replace(/\D/g, ''), 10) || 0;
    }

    // NEW: Format number to currency display
    function formatCurrencyDisplay(value) {
        return 'Rp ' + value.toLocaleString('id-ID');
    }

    // NEW: Calculate and display percentages
    function calculatePercentages() {
        const danaPendanaan = parseCurrency($('#dana_pendanaan').val());
        const honorariumDosen = parseCurrency($('#honorarium_dosen').val());
        const honorariumProfesional = parseCurrency($('#honorarium_profesional').val());
        const honorariumMahasiswa = parseCurrency($('#honorarium_mahasiswa').val());
        
        const totalHonorarium = honorariumDosen + honorariumProfesional + honorariumMahasiswa;
        
        // Show/hide summary card
        const summaryCard = $('#summary_card');
        if (danaPendanaan > 0) {
            summaryCard.show();
        } else {
            summaryCard.hide();
        }
        
        // Calculate percentages
        const dosenPercentage = danaPendanaan > 0 ? (honorariumDosen / danaPendanaan * 100) : 0;
        const profesionalPercentage = danaPendanaan > 0 ? (honorariumProfesional / danaPendanaan * 100) : 0;
        const mahasiswaPercentage = danaPendanaan > 0 ? (honorariumMahasiswa / danaPendanaan * 100) : 0;
        const totalPercentage = danaPendanaan > 0 ? (totalHonorarium / danaPendanaan * 100) : 0;
        
        // Update percentage displays
        $('#dosen_percentage').text(`${dosenPercentage.toFixed(1)}% dari total dana`);
        $('#profesional_percentage').text(`${profesionalPercentage.toFixed(1)}% dari total dana`);
        $('#mahasiswa_percentage').text(`${mahasiswaPercentage.toFixed(1)}% dari total dana`);
        
        // Update progress bars
        const updateProgressBar = (selector, percentage) => {
            const bar = $(selector);
            bar.css('width', Math.min(percentage, 100) + '%');
            
            if (percentage > 100) {
                bar.addClass('percentage-over');
            } else {
                bar.removeClass('percentage-over');
            }
        };
        
        updateProgressBar('#dosen_bar', dosenPercentage);
        updateProgressBar('#profesional_bar', profesionalPercentage);
        updateProgressBar('#mahasiswa_bar', mahasiswaPercentage);
        
        // Update summary if elements exist
        if ($('#total_dana_display').length) {
            $('#total_dana_display').text(formatCurrencyDisplay(danaPendanaan));
            $('#total_honorarium_display').text(formatCurrencyDisplay(totalHonorarium));
            $('#sisa_dana_display').text(formatCurrencyDisplay(danaPendanaan - totalHonorarium));
            $('#total_percentage_display').text(totalPercentage.toFixed(1) + '%');
        }
        
        return totalPercentage <= 100 && totalHonorarium <= danaPendanaan;
    }

    // Modified: Validation Function for Honorarium Total
    function validateHonorariumTotal() {
        const danaPendanaan = parseCurrency($('#dana_pendanaan').val());
        const honorariumDosen = parseCurrency($('#honorarium_dosen').val());
        const honorariumProfesional = parseCurrency($('#honorarium_profesional').val());
        const honorariumMahasiswa = parseCurrency($('#honorarium_mahasiswa').val());
        
        const totalHonorarium = honorariumDosen + honorariumProfesional + honorariumMahasiswa;
        
        // Remove existing error message
        $('.honorarium-error').remove();
        $('.currency-format').removeClass('is-invalid');
        
        if (danaPendanaan > 0 && totalHonorarium > danaPendanaan) {
            // Add error styling
            $('#honorarium_dosen, #honorarium_profesional, #honorarium_mahasiswa').addClass('is-invalid');
            
            // Add error message
            const errorMessage = `
                <div class="alert alert-danger mt-3 honorarium-error">
                    <strong><i class="fas fa-exclamation-triangle me-2"></i>
                        Total honorarium ${formatCurrencyDisplay(totalHonorarium)} melebihi dana pendanaan ${formatCurrencyDisplay(danaPendanaan)}.
                    </strong>
                    <br><small>Silakan sesuaikan nominal honorarium agar tidak melebihi dana pendanaan.</small>
                </div>
            `;
            
            $('#honorarium_mahasiswa').closest('.row').after(errorMessage);
            
            return false;
        }
        
        return true;
    }

    // Modified: Currency Format Handler
    document.querySelectorAll('.currency-format').forEach(function(input) {
        input.addEventListener('input', function(e) {
            this.value = formatCurrency(this.value);
            
            // Calculate percentages and validate
            calculatePercentages();
            validateHonorariumTotal();
        });
    });

    // Modified: Form Submission Validation
    $('form').submit(function(event) {
        const leaderType = $('#leader_type').val();
        let leaderId;
        
        if (leaderType === 'Dosen') {
            leaderId = $('#dosen_leader_id').val();
        } else if (leaderType === 'Profesional') {
            leaderId = $('#profesional_leader_id').val();
        }
        
        // Validate Project Leader
        if (leaderType && !leaderId) {
            event.preventDefault();
            alert('Silakan pilih nama Project Leader');
            return false;
        }
        
        // Validate Honorarium Total
        if (!validateHonorariumTotal()) {
            event.preventDefault();
            alert('Total honorarium tidak boleh melebihi dana pendanaan. Silakan periksa kembali.');
            return false;
        }
        
        // Additional check using percentage calculation
        if (!calculatePercentages()) {
            event.preventDefault();
            alert('Terdapat kesalahan dalam perhitungan honorarium. Silakan periksa kembali.');
            return false;
        }
    });

    // Additional Modal Handlers (existing code remains the same)
    if ($('#addLeaderModal').length) {
        $('#namaPL').select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#addLeaderModal'),
            placeholder: 'Cari nama...',
            allowClear: true,
            width: '100%'
        });
        
        $('#addLeaderModal').on('shown.bs.modal', function() {
            $('#namaPL').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addLeaderModal'),
                placeholder: 'Cari nama...',
                allowClear: true,
                width: '100%'
            });
        });
    }

    // Real-time validation trigger saat modal dibuka
    $('#exampleModalToggle').on('shown.bs.modal', function() {
        $('.honorarium-error').remove();
        $('.currency-format').removeClass('is-invalid');
        calculatePercentages(); // Initialize percentage calculation
    });

    // Initialize percentage calculation on page load
    calculatePercentages();
});