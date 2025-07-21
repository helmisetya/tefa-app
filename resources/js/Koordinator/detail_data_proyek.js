
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2
    $('.select2-basic').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // Currency Formatting Function
    function formatCurrency(value) {
        let numericValue = value.replace(/\D/g, '');
        if (numericValue !== '') {
            numericValue = parseInt(numericValue, 10).toLocaleString('id-ID');
        }
        return numericValue;
    }

    // Parse Currency Function
    function parseCurrency(value) {
        if (!value) return 0;
        return parseInt(value.replace(/\D/g, ''), 10) || 0;
    }

    // Format number to currency display
    function formatCurrencyDisplay(value) {
        return 'Rp ' + value.toLocaleString('id-ID');
    }

    // ================== FIELD VALIDATION FUNCTIONS ==================

    // Show error message for a field
    function showFieldError(fieldId, message) {
        const field = document.getElementById(fieldId);
        const errorDiv = document.getElementById(fieldId + '_error');
        
        if (field && errorDiv) {
            field.classList.add('is-invalid');
            errorDiv.style.display = 'block';
            errorDiv.innerHTML = `${message}`;
            
            // Add shake animation
            field.classList.add('error-shake');
            setTimeout(() => {
                field.classList.remove('error-shake');
            }, 500);
        }
    }

    // Hide error message for a field
    function hideFieldError(fieldId) {
        const field = document.getElementById(fieldId);
        const errorDiv = document.getElementById(fieldId + '_error');
        
        if (field && errorDiv) {
            field.classList.remove('is-invalid');
            errorDiv.style.display = 'none';
        }
    }

    // Validate project name
    function validateNamaProyek() {
        const namaProyek = document.getElementById('nama_proyek');
        const value = namaProyek.value.trim();
        
        if (value.length === 0) {
            showFieldError('nama_proyek', 'Nama proyek wajib diisi');
            return false;
        }
        
        if (value.length < 3) {
            showFieldError('nama_proyek', 'Nama proyek minimal 3 karakter');
            return false;
        }
        
        if (value.length > 255) {
            showFieldError('nama_proyek', 'Nama proyek maksimal 255 karakter');
            return false;
        }
        
        // Check for special characters (allow letters, numbers, spaces, and basic punctuation)
        const validPattern = /^[a-zA-Z0-9\s\-_.,()&]+$/;
        if (!validPattern.test(value)) {
            showFieldError('nama_proyek', 'Nama proyek mengandung karakter yang tidak diizinkan');
            return false;
        }
        
        hideFieldError('nama_proyek');
        return true;
    }

    // Validate dates
    function validateDates() {
        const tanggalMulai = document.getElementById('tanggal_mulai');
        const tanggalSelesai = document.getElementById('tanggal_selesai');
        
        let isValid = true;
        
        // Check if both dates are filled
        if (!tanggalMulai.value) {
            showFieldError('tanggal_mulai', 'Tanggal mulai wajib diisi');
            isValid = false;
        } else {
            hideFieldError('tanggal_mulai');
        }
        
        if (!tanggalSelesai.value) {
            showFieldError('tanggal_selesai', 'Tanggal selesai wajib diisi');
            isValid = false;
        } else if (tanggalMulai.value) {
            const startDate = new Date(tanggalMulai.value);
            const endDate = new Date(tanggalSelesai.value);
            
            if (endDate < startDate) {
                showFieldError('tanggal_selesai', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai');
                isValid = false;
            } else {
                hideFieldError('tanggal_selesai');
            }
        }
        
        return isValid;
    }

    // Validate GitHub URL
    function validateGitHubURL() {
        const linkGithub = document.getElementById('link_github');
        const value = linkGithub.value.trim();
        
        if (value === '') {
            hideFieldError('link_github');
            return true; // Optional field
        }
        
        // GitHub URL patterns
        const githubPatterns = [
            /^https?:\/\/[a-zA-Z0-9\-._~%]+\/[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_]+(\?[^\/]*)?$/,
            /^http?:\/\/[a-zA-Z0-9\-._~%]+\/[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_]+(\?[^\/]*)?$/,
        ];

        
        const isValidGithub = githubPatterns.some(pattern => pattern.test(value));
        
        if (!isValidGithub) {
            showFieldError('link_github', 'Format URL GitHub tidak valid');
            return false;
        }
        
        hideFieldError('link_github');
        return true;
    }

    // Validate Google Drive URL
    function validateDriveURL() {
        const linkDrive = document.getElementById('link_drive');
        const value = linkDrive.value.trim();
        
        if (value === '') {
            hideFieldError('link_drive');
            return true; // Optional field
        }
        
        // Google Drive URL patterns
        const drivePatterns = [
            /^https?:\/\/[a-zA-Z0-9\-._~%]+\/[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_]+(\?[^\/]*)?$/,
            /^http?:\/\/[a-zA-Z0-9\-._~%]+\/[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_]+(\?[^\/]*)?$/,
        ];
        
        const isValidDrive = drivePatterns.some(pattern => pattern.test(value));
        
        if (!isValidDrive) {
            showFieldError('link_drive', 'Format URL Google Drive tidak valid');
            return false;
        }
        
        hideFieldError('link_drive');
        return true;
    }

    // Validate description
    function validateDeskripsi() {
        const deskripsi = document.getElementById('deskripsi_proyek');
        const charCount = document.getElementById('char_count');
        const value = deskripsi.value;
        
        // Update character count
        if (charCount) {
            charCount.textContent = value.length;
            
            if (value.length > 1000) {
                charCount.style.color = '#dc3545';
            } else if (value.length > 900) {
                charCount.style.color = '#fd7e14';
            } else {
                charCount.style.color = '#6c757d';
            }
        }
        
        if (value.length > 1000) {
            showFieldError('deskripsi_proyek', 'Deskripsi maksimal 1000 karakter');
            return false;
        }
        
        hideFieldError('deskripsi_proyek');
        return true;
    }

    // Validate dana pendanaan
    function validateDanaPendanaan() {
        const danaPendanaan = document.getElementById('dana_pendanaan');
        const value = parseCurrency(danaPendanaan.value);
        
        if (value <= 0) {
            showFieldError('dana_pendanaan', 'Dana pendanaan harus lebih dari 0');
            return false;
        }
        
        if (value < 100000) {
            showFieldError('dana_pendanaan', 'Dana pendanaan minimal Rp 100.000');
            return false;
        }
        
        hideFieldError('dana_pendanaan');
        return true;
    }

    // ================== PERCENTAGE CALCULATION ==================

    // Calculate and display percentages
    function calculatePercentages() {
        const danaPendanaan = parseCurrency(document.getElementById('dana_pendanaan').value);
        const honorariumDosen = parseCurrency(document.getElementById('honorarium_dosen').value);
        const honorariumProfesional = parseCurrency(document.getElementById('honorarium_profesional').value);
        const honorariumMahasiswa = parseCurrency(document.getElementById('honorarium_mahasiswa').value);
        
        const totalHonorarium = honorariumDosen + honorariumProfesional + honorariumMahasiswa;
        
        // Show/hide summary card
        const summaryCard = document.getElementById('summary_card');
        if (danaPendanaan > 0) {
            summaryCard.style.display = 'block';
        } else {
            summaryCard.style.display = 'none';
        }
        
        // Calculate percentages
        const dosenPercentage = danaPendanaan > 0 ? (honorariumDosen / danaPendanaan * 100) : 0;
        const profesionalPercentage = danaPendanaan > 0 ? (honorariumProfesional / danaPendanaan * 100) : 0;
        const mahasiswaPercentage = danaPendanaan > 0 ? (honorariumMahasiswa / danaPendanaan * 100) : 0;
        const totalPercentage = danaPendanaan > 0 ? (totalHonorarium / danaPendanaan * 100) : 0;
        
        // Update percentage displays
        document.getElementById('dosen_percentage').textContent = `${dosenPercentage.toFixed(1)}% dari total dana`;
        document.getElementById('profesional_percentage').textContent = `${profesionalPercentage.toFixed(1)}% dari total dana`;
        document.getElementById('mahasiswa_percentage').textContent = `${mahasiswaPercentage.toFixed(1)}% dari total dana`;
        
        // Update progress bars
        const updateProgressBar = (selector, percentage) => {
            const bar = document.querySelector(selector);
            if (bar) {
                bar.style.width = Math.min(percentage, 100) + '%';
                
                if (percentage > 100) {
                    bar.classList.add('percentage-over');
                } else {
                    bar.classList.remove('percentage-over');
                }
            }
        };
        
        updateProgressBar('#dosen_bar', dosenPercentage);
        updateProgressBar('#profesional_bar', profesionalPercentage);
        updateProgressBar('#mahasiswa_bar', mahasiswaPercentage);
        
        // Update summary
        const totalDanaDisplay = document.getElementById('total_dana_display');
        const totalHonorariumDisplay = document.getElementById('total_honorarium_display');
        const sisaDanaDisplay = document.getElementById('sisa_dana_display');
        const totalPercentageDisplay = document.getElementById('total_percentage_display');
        
        if (totalDanaDisplay) totalDanaDisplay.textContent = formatCurrencyDisplay(danaPendanaan);
        if (totalHonorariumDisplay) totalHonorariumDisplay.textContent = formatCurrencyDisplay(totalHonorarium);
        if (sisaDanaDisplay) sisaDanaDisplay.textContent = formatCurrencyDisplay(danaPendanaan - totalHonorarium);
        if (totalPercentageDisplay) totalPercentageDisplay.textContent = totalPercentage.toFixed(1) + '%';
        
        return totalPercentage <= 100 && totalHonorarium <= danaPendanaan;
    }

    // Validation Function for Honorarium Total
    function validateHonorariumTotal() {
        const danaPendanaan = parseCurrency(document.getElementById('dana_pendanaan').value);
        const honorariumDosen = parseCurrency(document.getElementById('honorarium_dosen').value);
        const honorariumProfesional = parseCurrency(document.getElementById('honorarium_profesional').value);
        const honorariumMahasiswa = parseCurrency(document.getElementById('honorarium_mahasiswa').value);
        
        const totalHonorarium = honorariumDosen + honorariumProfesional + honorariumMahasiswa;
        
        // Remove existing error message
        const existingError = document.querySelector('.honorarium-error');
        if (existingError) {
            existingError.remove();
        }
        
        // Remove error styling
        document.querySelectorAll('.currency-format').forEach(input => {
            if (input.id !== 'dana_pendanaan') {
                input.classList.remove('is-invalid');
            }
        });
        
        if (danaPendanaan > 0 && totalHonorarium > danaPendanaan) {
            // Add error styling
            document.getElementById('honorarium_dosen').classList.add('is-invalid');
            document.getElementById('honorarium_profesional').classList.add('is-invalid');
            document.getElementById('honorarium_mahasiswa').classList.add('is-invalid');
            
            // Add error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-danger mt-3 honorarium-error';
            errorDiv.innerHTML = `
                <strong><i class="fas fa-exclamation-triangle me-2"></i>Peringatan!</strong>
                Total honorarium (${formatCurrencyDisplay(totalHonorarium)}) melebihi dana pendanaan (${formatCurrencyDisplay(danaPendanaan)}).
                <br><small>Silakan sesuaikan nominal honorarium agar tidak melebihi dana pendanaan.</small>
            `;
            
            // Insert after honorarium section
            const honorariumSection = document.getElementById('honorarium_mahasiswa').closest('.row').parentNode;
            honorariumSection.appendChild(errorDiv);
            
            return false;
        }
        
        return true;
    }

    // ================== EVENT LISTENERS ==================

    // Nama Proyek validation
    const namaProyek = document.getElementById('nama_proyek');
    namaProyek.addEventListener('input', validateNamaProyek);
    namaProyek.addEventListener('blur', validateNamaProyek);

    // Date validation
    const tanggalMulai = document.getElementById('tanggal_mulai');
    const tanggalSelesai = document.getElementById('tanggal_selesai');
    
    tanggalMulai.addEventListener('change', validateDates);
    tanggalSelesai.addEventListener('change', validateDates);

    // GitHub URL validation
    const linkGithub = document.getElementById('link_github');
    linkGithub.addEventListener('input', validateGitHubURL);
    linkGithub.addEventListener('blur', validateGitHubURL);

    // Drive URL validation
    const linkDrive = document.getElementById('link_drive');
    linkDrive.addEventListener('input', validateDriveURL);
    linkDrive.addEventListener('blur', validateDriveURL);

    // Description validation
    const deskripsiProyek = document.getElementById('deskripsi_proyek');
    deskripsiProyek.addEventListener('input', validateDeskripsi);

    // Dana pendanaan validation
    const danaPendanaan = document.getElementById('dana_pendanaan');
    danaPendanaan.addEventListener('input', function() {
        validateDanaPendanaan();
        calculatePercentages();
        validateHonorariumTotal();
    });

    // Currency Format Handler for all currency inputs
    document.querySelectorAll('.currency-format').forEach(function(input) {
        input.addEventListener('input', function(e) {
            this.value = formatCurrency(this.value);
            
            // Calculate percentages and validate
            calculatePercentages();
            validateHonorariumTotal();
        });
    });

    // Form submission handler
    const formProyek = document.getElementById('formProyek');
    if (formProyek) {
        formProyek.addEventListener('submit', function(event) {
            let isFormValid = true;

            // Validate all fields
            if (!validateNamaProyek()) isFormValid = false;
            if (!validateDates()) isFormValid = false;
            if (!validateGitHubURL()) isFormValid = false;
            if (!validateDriveURL()) isFormValid = false;
            if (!validateDeskripsi()) isFormValid = false;
            if (!validateDanaPendanaan()) isFormValid = false;
            if (!validateHonorariumTotal()) isFormValid = false;

            if (!isFormValid) {
                event.preventDefault();
                
                // Scroll to first error
                const firstError = document.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                
                return false;
            }

            // Clean up currency formatting before submit
            document.querySelectorAll('.currency-format').forEach(function(input) {
                if (input.value) {
                    input.value = input.value.replace(/\./g, '');
                }
            });
        });
    }

    // Initialize on page load
    setTimeout(() => {
        calculatePercentages();
        validateDeskripsi(); // Initialize character count
    }, 100);
});