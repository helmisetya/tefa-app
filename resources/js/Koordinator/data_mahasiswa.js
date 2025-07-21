document.addEventListener('DOMContentLoaded', function() {
    autoCloseAlerts();
    tambahMahasiswa();
    setupFileValidation();
    setupFormValidation();
});

function setupFileValidation() {
    // File input elements
    const fileInputs = [
        'profile_img_mahasiswa',
        'cv_mahasiswa', 
        'ktp_mahasiswa',
        'ktm_mahasiswa'
    ];

    fileInputs.forEach(inputId => {
        const fileInput = document.getElementById(inputId);
        if (fileInput) {
            fileInput.addEventListener('change', function() {
            });
        }
    });
}

function validateFileUpload(fileInput) {
    const inputId = fileInput.id;
    
    // Reset error state
    fileInput.classList.remove('is-invalid');
    const errorElement = document.getElementById(inputId + '_error');
    if (errorElement) {
        errorElement.textContent = '';
    }
    
    // Check if file is selected
    if (!fileInput.files || fileInput.files.length === 0) {
        return true; // No file is fine since it's optional
    }
    
    const file = fileInput.files[0];
    console.log("File details:", {
        name: file.name,
        size: file.size,
        type: file.type,
        inputId: inputId
    });
    
    // Validate file size (max 2MB)
    const maxSize = 2 * 1024 * 1024; // 2MB in bytes
    if (file.size > maxSize) {
        console.error("File too large:", file.size);
        fileInput.classList.add('is-invalid');
        if (errorElement) {
            errorElement.textContent = 'Ukuran file maksimal 2MB';
        }
        return false;
    }
    
    // Validate file extension based on field type
    const fileName = file.name.toLowerCase();
    const extension = fileName.split('.').pop();
    let allowedExtensions = [];
    let errorMessage = '';
    
    switch (inputId) {
        case 'profile_img_mahasiswa':
            allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            errorMessage = 'Format file tidak didukung. Format yang diizinkan: JPG, JPEG, PNG, GIF';
            break;
        case 'cv_mahasiswa':
            allowedExtensions = ['pdf', 'doc', 'docx'];
            errorMessage = 'Format file tidak didukung. Format yang diizinkan: PDF, DOC, DOCX';
            break;
        case 'ktp_mahasiswa':
        case 'ktm_mahasiswa':
            allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
            errorMessage = 'Format file tidak didukung. Format yang diizinkan: PDF, JPG, JPEG, PNG';
            break;
    }
    
    console.log("File validation:", {
        extension: extension,
        allowedExtensions: allowedExtensions,
        isAllowed: allowedExtensions.includes(extension)
    });
    
    if (!allowedExtensions.includes(extension)) {
        fileInput.classList.add('is-invalid');
        if (errorElement) {
            errorElement.textContent = errorMessage;
        }
        return false;
    }
    
    return true;
}

function clearFilePreview(inputId) {
    const fileInput = document.getElementById(inputId);
    const previewContainerId = inputId.replace('_mahasiswa', '_preview_container');
    const previewContainer = document.getElementById(previewContainerId);
    
    if (fileInput) {
        fileInput.value = '';
    }
    
    if (previewContainer) {
        previewContainer.innerHTML = '';
    }
    
    console.log('File preview cleared for:', inputId);
}

function getFileIconHtml(extension) {
    const iconData = getFileIconData(extension);
    return `<i class="${iconData.icon}" style="color: ${iconData.color}; font-size: 1.5em;"></i>`;
}

function getFileIconData(extension) {
    switch (extension) {
        case 'pdf':
            return { icon: 'bi bi-file-earmark-pdf', color: '#dc3545' };
        case 'doc':
        case 'docx':
            return { icon: 'bi bi-file-earmark-word', color: '#2b579a' };
        case 'jpg':
        case 'jpeg':
        case 'png':
        case 'gif':
            return { icon: 'bi bi-file-earmark-image', color: '#6f42c1' };
        default:
            return { icon: 'bi bi-file-earmark', color: '#6c757d' };
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function setupFormValidation() {
    const form = document.getElementById('formEditMahasiswa');
    if (!form) return;

    // Store original values for validation
    storeOriginalValues(form);

    // Setup real-time validation
    setupRealTimeValidation(form);

    async function validateFormAsync() {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        
        // Fix: Check if element exists before accessing classList
        const formErrorElement = document.getElementById('form_mahasiswa_error');
        if (formErrorElement) {
            formErrorElement.classList.add('d-none');
        }
        
        const mahasiswaIdElement = document.getElementById('mahasiswa_id');
        const nimElement = document.getElementById('nim_mahasiswa');
        const emailElement = document.getElementById('email_mahasiswa');
        
        // Check if required elements exist
        if (!mahasiswaIdElement || !nimElement || !emailElement) {
            console.error('Required form elements not found');
            return false;
        }
        
        const mahasiswaId = mahasiswaIdElement.value;
        const originalNim = nimElement.getAttribute('data-original-value');
        const originalEmail = emailElement.getAttribute('data-original-value');
        
        // Validate required fields
        const namaInput = document.getElementById('nama_mahasiswa');
        if (namaInput && !validateNama(namaInput)) {
            isValid = false;
        }
        
        if (!(await validateNim(nimElement, mahasiswaId, originalNim))) {
            isValid = false;
        }
        
        if (!(await validateEmail(emailElement, mahasiswaId, originalEmail))) {
            isValid = false;
        }
        
        const statusInput = document.getElementById('status_akun_mahasiswa');
        if (statusInput && !statusInput.value) {
            statusInput.classList.add('is-invalid');
            const errorElement = document.getElementById('status_akun_mahasiswa_error');
            if (errorElement) {
                errorElement.textContent = 'Status akun harus dipilih';
            }
            isValid = false;
        }
        
        // Validate file uploads
        const fileInputs = ['profile_img_mahasiswa', 'cv_mahasiswa', 'ktp_mahasiswa', 'ktm_mahasiswa'];
        fileInputs.forEach(inputId => {
            const fileInput = document.getElementById(inputId);
            if (fileInput && fileInput.files.length > 0) {
                if (!validateFileUpload(fileInput)) {
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }

    // Handle form submission
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Show loading state
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...';
        
        try {
            // Validate form
            const isValid = await validateFormAsync();
            
            if (isValid) {
                // Submit form if validation passes
                form.submit();
            } else {
                // Restore button state if validation fails
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                
                // Focus on first invalid field
                setTimeout(() => {
                    const firstInvalid = form.querySelector('.is-invalid');
                    if (firstInvalid) {
                        firstInvalid.focus();
                    }
                }, 100);
            }
        } catch (error) {
            console.error('Form validation error:', error);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            
            const errorContainer = document.getElementById('form_mahasiswa_error');
            if (errorContainer) {
                errorContainer.textContent = 'Terjadi kesalahan saat validasi. Silakan coba lagi.';
                errorContainer.classList.remove('d-none');
            }
        }
    });
}

function storeOriginalValues(form) {
    const inputs = form.querySelectorAll('input:not([type="file"]), select, textarea');
    inputs.forEach(input => {
        input.setAttribute('data-original-value', input.value);
    });
}

function setupRealTimeValidation(form) {
    const mahasiswaIdElement = document.getElementById('mahasiswa_id');
    const nimElement = document.getElementById('nim_mahasiswa');
    const emailElement = document.getElementById('email_mahasiswa');
    
    if (!mahasiswaIdElement || !nimElement || !emailElement) {
        console.warn('Some required elements not found for real-time validation');
        return;
    }
    
    const mahasiswaId = mahasiswaIdElement.value;
    const originalNim = nimElement.getAttribute('data-original-value');
    const originalEmail = emailElement.getAttribute('data-original-value');
    
    // Validate name on blur
    const namaInput = document.getElementById('nama_mahasiswa');
    if (namaInput) {
        namaInput.addEventListener('blur', function() {
            validateNama(this);
        });
    }

    // Validate NIM on blur
    if (nimElement) {
        nimElement.addEventListener('blur', async function() {
            await validateNim(this, mahasiswaId, originalNim);
        });
    }

    // Validate email on blur
    if (emailElement) {
        emailElement.addEventListener('blur', async function() {
            await validateEmail(this, mahasiswaId, originalEmail);
        });
    }

    // Clear validation errors on input
    form.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            const errorElement = document.getElementById(this.id + '_error');
            if (errorElement) {
                errorElement.textContent = '';
            }
        });
    });
}

function validateNama(namaInput) {
    if (!namaInput || !namaInput.value.trim()) {
        if (namaInput) {
            namaInput.classList.add('is-invalid');
            const errorElement = document.getElementById('nama_mahasiswa_error');
            if (errorElement) {
                errorElement.textContent = 'Nama mahasiswa wajib diisi';
            }
        }
        return false;
    } else {
        namaInput.classList.remove('is-invalid');
        const errorElement = document.getElementById('nama_mahasiswa_error');
        if (errorElement) {
            errorElement.textContent = '';
        }
        return true;
    }
}

function validateNimFormat(nimInput) {
    if (!nimInput) return false;
    
    const nimValue = nimInput.value.trim();
    
    if (!nimValue) {
        nimInput.classList.add('is-invalid');
        const errorElement = document.getElementById('nim_mahasiswa_error') || document.getElementById('nim_error');
        if (errorElement) {
            errorElement.textContent = 'NIM wajib diisi';
        }
        return false;
    }
    
    if (!/^\d{10}$/.test(nimValue)) {
        nimInput.classList.add('is-invalid');
        const errorElement = document.getElementById('nim_mahasiswa_error') || document.getElementById('nim_error');
        if (errorElement) {
            errorElement.textContent = 'NIM harus berupa angka dan tepat 10 digit';
        }
        return false;
    }
    
    nimInput.classList.remove('is-invalid');
    const errorElement = document.getElementById('nim_mahasiswa_error') || document.getElementById('nim_error');
    if (errorElement) {
        errorElement.textContent = '';
    }
    return true;
}

function validateEmailFormat(emailInput) {
    if (!emailInput) return false;
    
    const emailValue = emailInput.value.trim();
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (!emailValue) {
        emailInput.classList.add('is-invalid');
        const errorElement = document.getElementById('email_mahasiswa_error') || document.getElementById('email_error');
        if (errorElement) {
            errorElement.textContent = 'Email wajib diisi';
        }
        return false;
    }
    
    if (!emailRegex.test(emailValue)) {
        emailInput.classList.add('is-invalid');
        const errorElement = document.getElementById('email_mahasiswa_error') || document.getElementById('email_error');
        if (errorElement) {
            errorElement.textContent = 'Format email tidak valid';
        }
        return false;
    }
    
    emailInput.classList.remove('is-invalid');
    const errorElement = document.getElementById('email_mahasiswa_error') || document.getElementById('email_error');
    if (errorElement) {
        errorElement.textContent = '';
    }
    return true;
}

function resetFormFieldsToOriginal() {
    const form = document.getElementById('formEditMahasiswa');
    if (!form) return;
    
    const formInputs = form.querySelectorAll('input:not([type="file"]), select, textarea');
    
    formInputs.forEach(input => {
        // Get the original value stored in data attribute
        const originalValue = input.getAttribute('data-original-value');
        if (originalValue !== undefined) {
            // Reset to original value
            input.value = originalValue;
        }
    });
    
    // Clear file inputs
    const fileInputs = form.querySelectorAll('input[type="file"]');
    fileInputs.forEach(fileInput => {
        fileInput.value = '';
    });
    
    // Clear password fields
    const passwordFields = form.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => {
        field.value = '';
    });
}

function autoCloseAlerts() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 3000); 
    });
}

// Validate email format
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Validate NIM format (10 digits)
function isValidNim(nim) {
    return /^\d{10}$/.test(nim);
}

// Check if email exists in database
function checkEmailExistsAsync(email) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('email_mahasiswa', email);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        
        fetch('/koordinator/check-email-nim-exists', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            resolve(data.emailExists);
        })
        .catch(error => {
            reject(error);
        });
    });
}

// Check if NIM exists in database
function checkNimExistsAsync(nim) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('nim_mahasiswa', nim);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        
        fetch('/koordinator/check-email-nim-exists', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            resolve(data.nimExists);
        })
        .catch(error => {
            reject(error);
        });
    });
}

// Clear empty date fields to prevent database errors
function clearEmptyDateFields(form) {
    const dateFields = form.querySelectorAll('input[type="date"]');
    dateFields.forEach(field => {
        if (field.value === '') {
            const originalName = field.getAttribute('name');
            field.setAttribute('data-original-name', originalName);
            field.removeAttribute('name');
        }
    });
    return true;
}

// Validate NIM with database check
async function validateNim(nimInput, mahasiswaId, originalNim) {
    if (!nimInput) return false;
    
    const nimValue = nimInput.value.trim();
    
    // Skip validation if the value is unchanged
    if (nimValue === originalNim) {
        nimInput.classList.remove('is-invalid');
        const errorElement = nimInput.nextElementSibling;
        if (errorElement && errorElement.classList.contains('invalid-feedback')) {
            errorElement.textContent = '';
        }
        return true;
    }
    
    // Check NIM format first
    if (!validateNimFormat(nimInput)) {
        return false;
    }
    
    try {
        const formData = new FormData();
        formData.append('nim_mahasiswa', nimValue);
        formData.append('mahasiswa_id', mahasiswaId); 
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        
        // Add loading indicator
        nimInput.classList.add('is-loading');
        
        const response = await fetch('/koordinator/check-email-nim-exists', {
            method: 'POST',
            body: formData
        });
        
        // Remove loading indicator
        nimInput.classList.remove('is-loading');
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        const data = await response.json();
        
        if (data.nimExists) {
            nimInput.classList.add('is-invalid');
            const errorElement = nimInput.nextElementSibling;
            if (errorElement && errorElement.classList.contains('invalid-feedback')) {
                errorElement.textContent = 'NIM sudah terdaftar dalam sistem.';
            } else {
                const errorDiv = document.createElement('div');
                errorDiv.classList.add('invalid-feedback');
                errorDiv.textContent = 'NIM sudah terdaftar dalam sistem.';
                nimInput.parentNode.appendChild(errorDiv);
            }
            return false;
        } else {
            nimInput.classList.remove('is-invalid');
            const errorElement = nimInput.nextElementSibling;
            if (errorElement && errorElement.classList.contains('invalid-feedback')) {
                errorElement.textContent = '';
            }
            return true;
        }
    } catch (error) {
        console.error('Error validating NIM:', error);
        
        // Remove loading indicator if there was an error
        nimInput.classList.remove('is-loading');
        
        // Show error message
        nimInput.classList.add('is-invalid');
        const errorElement = nimInput.nextElementSibling;
        if (errorElement && errorElement.classList.contains('invalid-feedback')) {
            errorElement.textContent = 'Gagal memeriksa NIM. Silakan coba lagi.';
        } else {
            const errorDiv = document.createElement('div');
            errorDiv.classList.add('invalid-feedback');
            errorDiv.textContent = 'Gagal memeriksa NIM. Silakan coba lagi.';
            nimInput.parentNode.appendChild(errorDiv);
        }
        return false;
    }
}

// Validate email with database check
async function validateEmail(emailInput, mahasiswaId, originalEmail) {
    if (!emailInput) return false;
    
    const emailValue = emailInput.value.trim();
    
    // Skip validation if the value is unchanged
    if (emailValue === originalEmail) {
        emailInput.classList.remove('is-invalid');
        const errorElement = emailInput.nextElementSibling;
        if (errorElement && errorElement.classList.contains('invalid-feedback')) {
            errorElement.textContent = '';
        }
        return true;
    }
    
    // Check email format first
    if (!validateEmailFormat(emailInput)) {
        return false;
    }
    
    try {
        const formData = new FormData();
        formData.append('email_mahasiswa', emailValue);
        formData.append('mahasiswa_id', mahasiswaId); 
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        
        // Add loading indicator
        emailInput.classList.add('is-loading');
        
        const response = await fetch('/koordinator/check-email-nim-exists', {
            method: 'POST',
            body: formData
        });
        
        // Remove loading indicator
        emailInput.classList.remove('is-loading');
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        const data = await response.json();
        
        if (data.emailExists) {
            emailInput.classList.add('is-invalid');
            const errorElement = emailInput.nextElementSibling;
            if (errorElement && errorElement.classList.contains('invalid-feedback')) {
                errorElement.textContent = 'Email sudah terdaftar dalam sistem.';
            } else {
                const errorDiv = document.createElement('div');
                errorDiv.classList.add('invalid-feedback');
                errorDiv.textContent = 'Email sudah terdaftar dalam sistem.';
                emailInput.parentNode.appendChild(errorDiv);
            }
            return false;
        } else {
            emailInput.classList.remove('is-invalid');
            const errorElement = emailInput.nextElementSibling;
            if (errorElement && errorElement.classList.contains('invalid-feedback')) {
                errorElement.textContent = '';
            }
            return true;
        }
    } catch (error) {
        console.error('Error validating email:', error);
        
        // Remove loading indicator if there was an error
        emailInput.classList.remove('is-loading');
        
        // Show error message
        emailInput.classList.add('is-invalid');
        const errorElement = emailInput.nextElementSibling;
        if (errorElement && errorElement.classList.contains('invalid-feedback')) {
            errorElement.textContent = 'Gagal memeriksa email. Silakan coba lagi.';
        } else {
            const errorDiv = document.createElement('div');
            errorDiv.classList.add('invalid-feedback');
            errorDiv.textContent = 'Gagal memeriksa email. Silakan coba lagi.';
            emailInput.parentNode.appendChild(errorDiv);
        }
        return false;
    }
}

function tambahMahasiswa() {
    let mahasiswaList = [];

    // DOM Elements
    const btnTambahkanKeDaftarMahasiswa = document.getElementById('btnTambahkanKeDaftarMahasiswa'); 
    const daftarMahasiswa = document.getElementById('daftarMahasiswa');
    const mahasiswaJsonData = document.getElementById('mahasiswaJsonData');
    const isSingle = document.getElementById('isSingle');
    const emptyRow = document.getElementById('emptyRow');
    const formTambahMahasiswa = document.getElementById('formTambahMahasiswa');
    const modalTambahMahasiswa = document.getElementById('modalTambahMahasiswa');
    const formError = document.getElementById('form_error'); // Fixed: use correct ID

    // Input fields
    const namaMahasiswa = document.getElementById('nama_mahasiswa');
    const nimMahasiswa = document.getElementById('nim_mahasiswa');
    const statusMahasiswa = document.getElementById('status_akun_mahasiswa');
    const emailMahasiswa = document.getElementById('email_mahasiswa');
    const passwordMahasiswa = document.getElementById('password_mahasiswa');
    const tanggalLahirMahasiswa = document.getElementById('tanggal_lahir_mahasiswa');
    const jenisKelaminMahasiswa = document.getElementById('jenis_kelamin_mahasiswa');
    const teleponMahasiswa = document.getElementById('telepon_mahasiswa');
    const profileImgMahasiswa = document.getElementById('profile_img_mahasiswa');
    const kelasMahasiswa = document.getElementById('kelas_mahasiswa');
    const angkatanMahasiswa = document.getElementById('angkatan_mahasiswa');
    const programStudiMahasiswa = document.getElementById('program_studi_mahasiswa');

    // Error message elements 
    const namaError = document.getElementById('nama_mahasiswa_error');
    const nimError = document.getElementById('nim_mahasiswa_error');
    const statusError = document.getElementById('status_mahasiswa_akun_error');
    const emailError = document.getElementById('email_mahasiswa_error');
    const passwordError = document.getElementById('password_mahasiswa_error');
    const tanggalLahirError = document.getElementById('tanggal_lahir_mahasiswa_error');
    const jenisKelaminError = document.getElementById('jenis_kelamin_mahasiswa_error');
    const teleponError = document.getElementById('telepon_mahasiswa_error');
    const profileImgError = document.getElementById('profile_img_mahasiswa_error');
    const kelasError = document.getElementById('kelas_mahasiswa_error');
    const angkatanError = document.getElementById('angkatan_mahasiswa_error');
    const programStudiError = document.getElementById('program_studi_mahasiswa_error');

    // Setup password toggle visibility if available
    setupPasswordToggle();

    // Field validations on blur
    setupFieldValidations();

    // Reset modal on close
    if (modalTambahMahasiswa) {
        modalTambahMahasiswa.addEventListener('hidden.bs.modal', resetModal);
    }

    // Button event listeners
    if (btnTambahkanKeDaftarMahasiswa) {
        btnTambahkanKeDaftarMahasiswa.addEventListener('click', handleAddToDaftarClick);
    }

    // Form submission
    if (formTambahMahasiswa) {
        formTambahMahasiswa.addEventListener('submit', handleFormSubmit);
    }

    // Password toggle setup
    function setupPasswordToggle() {
        const togglePassword = document.getElementById('togglePassword');
        if (togglePassword && passwordMahasiswa) {
            togglePassword.addEventListener('click', function() {
                const type = passwordMahasiswa.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordMahasiswa.setAttribute('type', type);
                
                const eyeIcon = document.getElementById('eye-icon');
                if (eyeIcon) {
                    if (type === 'text') {
                        eyeIcon.classList.remove('bi-eye');
                        eyeIcon.classList.add('bi-eye-slash');
                    } else {
                        eyeIcon.classList.remove('bi-eye-slash');
                        eyeIcon.classList.add('bi-eye');
                    }
                }
            });
        }
    }

    // Set up field validations on blur
    function setupFieldValidations() {
        if (namaMahasiswa) {
            namaMahasiswa.addEventListener('blur', function() {
                validateNama(namaMahasiswa);
            });
        }

        if (nimMahasiswa) {
            nimMahasiswa.addEventListener('blur', function() {
                validateNimFormat(nimMahasiswa);
            });
        }
        
        if (emailMahasiswa) {
            emailMahasiswa.addEventListener('blur', function() {
                validateEmailFormat(emailMahasiswa);
            });
        }
    }

    function addMahasiswaToList() {
        // Generate a unique index for this mahasiswa
        const index = mahasiswaList.length;
        
        // Create the mahasiswa object
        const mahasiswa = {
            nama_mahasiswa: namaMahasiswa.value.trim(),
            nim_mahasiswa: nimMahasiswa.value.trim(),
            status_akun_mahasiswa: statusMahasiswa.value,
            email_mahasiswa: emailMahasiswa.value.trim(),
            password_mahasiswa: passwordMahasiswa.value || nimMahasiswa.value.trim(), 
            tanggal_lahir_mahasiswa: tanggalLahirMahasiswa.value,
            jenis_kelamin_mahasiswa: jenisKelaminMahasiswa.value || null,
            telepon_mahasiswa: teleponMahasiswa.value.trim(),
            has_profile_img: profileImgMahasiswa.files.length > 0,
            profile_img_name: profileImgMahasiswa.files.length > 0 ? profileImgMahasiswa.files[0].name : '',
            kelas_mahasiswa: kelasMahasiswa.value.trim(),
            angkatan_mahasiswa: angkatanMahasiswa.value.trim(),
            program_studi_mahasiswa: programStudiMahasiswa.value.trim()
        };
        
        // Add to the list
        mahasiswaList.push(mahasiswa);
        
        // PERBAIKAN: Update JSON data dan is_single di sini juga
        if (mahasiswaJsonData) {
            mahasiswaJsonData.value = JSON.stringify(mahasiswaList);
        }
        
        // Handle the image file if exists
        if (profileImgMahasiswa.files.length > 0) {
            // Create a clone of the file input with a unique name for this mahasiswa
            const fileClone = document.createElement('input');
            fileClone.type = 'file';
            fileClone.name = `profile_img_mahasiswa_${index}`;
            fileClone.classList.add('d-none'); // Hide it
            fileClone.setAttribute('data-mahasiswa-index', index);
            
            // Create a DataTransfer object to set the files
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(profileImgMahasiswa.files[0]);
            fileClone.files = dataTransfer.files;
            
            // Add to the form
            formTambahMahasiswa.appendChild(fileClone);
        }
        
        // Update the table
        updateMahasiswaTable();
        console.log(`Added mahasiswa: ${mahasiswa.nama_mahasiswa} with index ${index}`);
        console.log('Current mahasiswaList:', mahasiswaList);
    }

    // PERBAIKAN: Update the mahasiswa table display dengan kolom yang lebih lengkap
    function updateMahasiswaTable() {
        if (emptyRow) {
            emptyRow.remove();
        }
        
        daftarMahasiswa.innerHTML = '';
        
        mahasiswaList.forEach((mahasiswa, index) => {
            const row = document.createElement('tr');
            
            // Display the photo info if available
            const photoInfo = mahasiswa.has_profile_img 
                ? `<i class="bi bi-image text-success"></i> ${mahasiswa.profile_img_name}`
                : 'No image';
                
            row.innerHTML = `
                <td>${mahasiswa.nama_mahasiswa}</td>
                <td>${mahasiswa.nim_mahasiswa}</td>
                <td>${mahasiswa.email_mahasiswa}</td>
                <td>${photoInfo}</td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" data-index="${index}" title="Hapus dari daftar">
                        Hapus
                    </button>
                </td>
            `;
            
            const deleteBtn = row.querySelector('button[data-index]');
            if (deleteBtn) {
                deleteBtn.addEventListener('click', function() {
                    const idx = parseInt(this.getAttribute('data-index'));
                    
                    // Also remove the file input if it exists
                    const fileInput = formTambahMahasiswa.querySelector(`input[name="profile_img_mahasiswa_${idx}"]`);
                    if (fileInput) {
                        fileInput.remove();
                    }
                    
                    // Remove from the list
                    mahasiswaList.splice(idx, 1);
                    
                    // PERBAIKAN: Update JSON data setelah hapus
                    if (mahasiswaJsonData) {
                        mahasiswaJsonData.value = JSON.stringify(mahasiswaList);
                    }
                    
                    // Reindex remaining file inputs
                    const fileInputs = formTambahMahasiswa.querySelectorAll('input[data-mahasiswa-index]');
                    fileInputs.forEach(input => {
                        const inputIndex = parseInt(input.getAttribute('data-mahasiswa-index'));
                        if (inputIndex > idx) {
                            input.name = `profile_img_mahasiswa_${inputIndex - 1}`;
                            input.setAttribute('data-mahasiswa-index', inputIndex - 1);
                        }
                    });
                    
                    updateMahasiswaTable();
                    
                    // PERBAIKAN: Reset is_single jika list kosong
                    if (mahasiswaList.length === 0) {
                        if (isSingle) {
                            isSingle.value = '1';
                        }
                        
                        daftarMahasiswa.innerHTML = `
                            <tr id="emptyRow">
                                <td colspan="8" class="text-center">Belum ada mahasiswa yang ditambahkan ke daftar</td>
                            </tr>
                        `;
                    }
                });
            }
            
            daftarMahasiswa.appendChild(row);
        });
        
        // Update counter info
        updateMahasiswaCounter();
    }

    async function validateFormForSingleSubmission() {
        let isValid = true;
        resetErrorMessages();
        
        // Validate required fields
        const requiredFields = [
            { input: namaMahasiswa, error: namaError, message: 'Nama mahasiswa wajib diisi' },
            { input: nimMahasiswa, error: nimError, message: 'NIM wajib diisi' },
            { input: emailMahasiswa, error: emailError, message: 'Email wajib diisi' },
            { input: programStudiMahasiswa, error: programStudiError, message: 'Program studi wajib dipilih' },
            { input: kelasMahasiswa, error: kelasError, message: 'Kelas wajib diisi' },
            { input: angkatanMahasiswa, error: angkatanError, message: 'Tahun masuk wajib diisi' }
        ];
        
        // Check required fields
        requiredFields.forEach(field => {
            if (field.input && !field.input.value.trim()) {
                field.input.classList.add('is-invalid');
                if (field.error) {
                    field.error.textContent = field.message;
                }
                isValid = false;
            }
        });
        
        // Validate format
        if (nimMahasiswa && nimMahasiswa.value.trim() && !validateNimFormat(nimMahasiswa)) {
            isValid = false;
        }
        
        if (emailMahasiswa && emailMahasiswa.value.trim() && !validateEmailFormat(emailMahasiswa)) {
            isValid = false;
        }
        
        // Validate angkatan format (4 digits)
        if (angkatanMahasiswa && angkatanMahasiswa.value.trim()) {
            const angkatanValue = angkatanMahasiswa.value.trim();
            if (!/^\d{4}$/.test(angkatanValue)) {
                angkatanMahasiswa.classList.add('is-invalid');
                if (angkatanError) {
                    angkatanError.textContent = 'Tahun masuk harus berupa 4 digit angka';
                }
                isValid = false;
            }
        }
        
        // Check database duplicates only if format validation passes
        if (isValid) {
            const currentNim = nimMahasiswa.value.trim();
            const currentEmail = emailMahasiswa.value.trim();
            
            try {
                // Check NIM in database
                const nimExistsInDb = await checkNimExistsAsync(currentNim);
                if (nimExistsInDb) {
                    nimMahasiswa.classList.add('is-invalid');
                    if (nimError) {
                        nimError.textContent = 'NIM sudah terdaftar dalam sistem.';
                    }
                    isValid = false;
                }
                
                // Check email in database
                const emailExistsInDb = await checkEmailExistsAsync(currentEmail);
                if (emailExistsInDb) {
                    emailMahasiswa.classList.add('is-invalid');
                    if (emailError) {
                        emailError.textContent = 'Email sudah terdaftar dalam sistem.';
                    }
                    isValid = false;
                }
            } catch (error) {
                console.error('Error checking database:', error);
                if (formError) {
                    formError.textContent = 'Gagal memeriksa data. Silakan coba lagi.';
                    formError.classList.remove('d-none');
                }
                isValid = false;
            }
        }
        
        // Show general error if validation fails
        if (!isValid) {
            if (formError) {
                formError.textContent = "Mohon lengkapi semua field yang wajib diisi dengan benar.";
                formError.classList.remove('d-none');
            }
            
            // Focus on first invalid input
            const firstInvalid = formTambahMahasiswa.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
        
        return isValid;
    }

    // TAMBAHAN: Function untuk update counter
    function updateMahasiswaCounter() {
        const counterElement = document.getElementById('mahasiswa-counter');
        if (counterElement && mahasiswaList.length > 0) {
            counterElement.textContent = `${mahasiswaList.length} mahasiswa dalam daftar`;
            counterElement.classList.remove('d-none');
        } else if (counterElement) {
            counterElement.classList.add('d-none');
        }
    }

    // PERBAIKAN: Reset modal function yang lebih lengkap
    function resetModal() {
        clearForm();
        resetErrorMessages();
        mahasiswaList = [];
        
        if (mahasiswaJsonData) mahasiswaJsonData.value = '[]';
        if (isSingle) isSingle.value = '1';
        
        // Remove all hidden file inputs
        const fileInputs = formTambahMahasiswa.querySelectorAll('input[data-mahasiswa-index]');
        fileInputs.forEach(input => input.remove());
        
        if (daftarMahasiswa) {
            daftarMahasiswa.innerHTML = `
                <tr id="emptyRow">
                    <td colspan="8" class="text-center">Belum ada mahasiswa yang ditambahkan ke daftar</td>
                </tr>
            `;
        }
        
        // Reset counter
        updateMahasiswaCounter();
        
        console.log('Modal mahasiswa telah direset');
    }

    // Clear the form
    function clearForm() {
        if (namaMahasiswa) namaMahasiswa.value = '';
        if (nimMahasiswa) nimMahasiswa.value = '';
        if (statusMahasiswa) statusMahasiswa.value = 'Active';
        if (emailMahasiswa) emailMahasiswa.value = '';
        if (passwordMahasiswa) passwordMahasiswa.value = '';
        if (tanggalLahirMahasiswa) tanggalLahirMahasiswa.value = '';
        if (jenisKelaminMahasiswa) jenisKelaminMahasiswa.value = '';
        if (teleponMahasiswa) teleponMahasiswa.value = '';
        if (profileImgMahasiswa) profileImgMahasiswa.value = '';
        if (kelasMahasiswa) kelasMahasiswa.value = '';
        if (angkatanMahasiswa) angkatanMahasiswa.value = '';
        if (programStudiMahasiswa) programStudiMahasiswa.value = '';
        
        resetErrorMessages();
    }

    // Reset error messages
    function resetErrorMessages() {
        if (formError) {
            formError.classList.add('d-none');
            formError.textContent = '';
        }
        
        if (formTambahMahasiswa) {
            const invalidInputs = formTambahMahasiswa.querySelectorAll('.is-invalid');
            invalidInputs.forEach(input => {
                input.classList.remove('is-invalid');
            });
        }
        
        // Clear individual error messages
        if (namaError) namaError.textContent = '';
        if (nimError) nimError.textContent = '';
        if (statusError) statusError.textContent = '';
        if (emailError) emailError.textContent = '';
        if (passwordError) passwordError.textContent = '';
        if (tanggalLahirError) tanggalLahirError.textContent = '';
        if (jenisKelaminError) jenisKelaminError.textContent = '';
        if (teleponError) teleponError.textContent = '';
        if (profileImgError) profileImgError.textContent = '';
        if (kelasError) kelasError.textContent = '';
        if (angkatanError) angkatanError.textContent = '';
        if (programStudiError) programStudiError.textContent = '';
    }

    // Validate form for adding new mahasiswa - FIXED VERSION
    async function validateFormForAdd() {
        let isValid = true;
        
        // Clear previous errors
        resetErrorMessages();
        
        // Validate required fields - PERBAIKAN: Tambah validasi yang hilang
        const requiredValidations = [
            { input: namaMahasiswa, error: namaError, message: 'Nama mahasiswa wajib diisi' },
            { input: nimMahasiswa, error: nimError, message: 'NIM wajib diisi' },
            { input: emailMahasiswa, error: emailError, message: 'Email wajib diisi' },
            { input: programStudiMahasiswa, error: programStudiError, message: 'Program studi wajib dipilih' },
            { input: kelasMahasiswa, error: kelasError, message: 'Kelas wajib diisi' },
            { input: angkatanMahasiswa, error: angkatanError, message: 'Tahun masuk wajib diisi' }
        ];
        
        // Check all required fields
        requiredValidations.forEach(validation => {
            if (validation.input && !validation.input.value.trim()) {
                validation.input.classList.add('is-invalid');
                if (validation.error) {
                    validation.error.textContent = validation.message;
                }
                isValid = false;
            }
        });
        
        // Validate formats only if basic validation passes
        if (isValid) {
            if (!validateNimFormat(nimMahasiswa)) {
                isValid = false;
            }
            
            if (!validateEmailFormat(emailMahasiswa)) {
                isValid = false;
            }
            
            // Validate angkatan format (4 digits)
            if (angkatanMahasiswa && angkatanMahasiswa.value.trim()) {
                const angkatanValue = angkatanMahasiswa.value.trim();
                if (!/^\d{4}$/.test(angkatanValue)) {
                    angkatanMahasiswa.classList.add('is-invalid');
                    if (angkatanError) {
                        angkatanError.textContent = 'Tahun masuk harus berupa 4 digit angka';
                    }
                    isValid = false;
                }
            }
        }
        
        // Check for duplicates in existing list and database
        if (isValid) {
            const currentNim = nimMahasiswa.value.trim();
            const currentEmail = emailMahasiswa.value.trim();
            
            // Check if NIM already exists in current list
            const nimExists = mahasiswaList.some(m => m.nim_mahasiswa === currentNim);
            if (nimExists) {
                nimMahasiswa.classList.add('is-invalid');
                if (nimError) {
                    nimError.textContent = 'NIM sudah ada dalam daftar yang akan ditambahkan.';
                }
                isValid = false;
            }
            
            // Check if email already exists in current list
            const emailExists = mahasiswaList.some(m => m.email_mahasiswa === currentEmail);
            if (emailExists) {
                emailMahasiswa.classList.add('is-invalid');
                if (emailError) {
                    emailError.textContent = 'Email sudah ada dalam daftar yang akan ditambahkan.';
                }
                isValid = false;
            }
            
            // Check database only if no duplicates in list
            if (isValid) {
                try {
                    // Check NIM in database
                    const nimExistsInDb = await checkNimExistsAsync(currentNim);
                    if (nimExistsInDb) {
                        nimMahasiswa.classList.add('is-invalid');
                        if (nimError) {
                            nimError.textContent = 'NIM sudah terdaftar dalam sistem.';
                        }
                        isValid = false;
                    }
                    
                    // Check email in database
                    if (isValid) {
                        const emailExistsInDb = await checkEmailExistsAsync(currentEmail);
                        if (emailExistsInDb) {
                            emailMahasiswa.classList.add('is-invalid');
                            if (emailError) {
                                emailError.textContent = 'Email sudah terdaftar dalam sistem.';
                            }
                            isValid = false;
                        }
                    }
                } catch (error) {
                    console.error('Error checking database:', error);
                    if (formError) {
                        formError.textContent = 'Gagal memeriksa data. Silakan coba lagi.';
                        formError.classList.remove('d-none');
                    }
                    isValid = false;
                }
            }
        }
        
        // Validate file uploads
        if (isValid && profileImgMahasiswa && profileImgMahasiswa.files.length > 0) {
            if (!validateFileUpload(profileImgMahasiswa)) {
                isValid = false;
            }
        }
        
        return isValid;
    }

    // Handle "Add to List" button click
    async function handleAddToDaftarClick() {
        resetErrorMessages();
        
        btnTambahkanKeDaftarMahasiswa.disabled = true;
        btnTambahkanKeDaftarMahasiswa.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memeriksa...';
        
        try {
            const isValid = await validateFormForAdd();
            
            btnTambahkanKeDaftarMahasiswa.disabled = false;
            btnTambahkanKeDaftarMahasiswa.innerHTML = 'Tambahkan ke Daftar';
            
            if (!isValid) {
                return;
            }
            
            addMahasiswaToList();
            clearForm();
            
            // PERBAIKAN: Pastikan is_single berubah menjadi "0" 
            if (isSingle) {
                isSingle.value = "0";
                console.log('is_single changed to:', isSingle.value); // Debug log
            }
            
            // PERBAIKAN: Update mahasiswa JSON data 
            if (mahasiswaJsonData) {
                mahasiswaJsonData.value = JSON.stringify(mahasiswaList);
                console.log('Updated mahasiswa data:', mahasiswaJsonData.value); // Debug log
            }
            
        } catch (error) {
            console.error('Validation error:', error);
            btnTambahkanKeDaftarMahasiswa.disabled = false;
            btnTambahkanKeDaftarMahasiswa.innerHTML = 'Tambahkan ke Daftar';
            
            if (formError) {
                formError.textContent = "Terjadi kesalahan saat validasi. Silakan coba lagi.";
                formError.classList.remove('d-none');
            }
        }
    }

    // Handle form submission
    async function handleFormSubmit(e) {
        e.preventDefault();
        
        console.log('Form submit triggered');
        console.log('is_single value:', isSingle ? isSingle.value : 'undefined');
        console.log('mahasiswaList length:', mahasiswaList.length);
        console.log('mahasiswaList data:', mahasiswaList);
        
        // PERBAIKAN: Logika yang lebih jelas
        if (mahasiswaList.length > 0) {
            // Ada data dalam list - gunakan multiple submission
            if (isSingle) {
                isSingle.value = "0"; // Pastikan menggunakan multiple mode
            }
            
            // Update JSON data sebelum submit
            if (mahasiswaJsonData) {
                mahasiswaJsonData.value = JSON.stringify(mahasiswaList);
            }
            
            console.log('Submitting multiple mahasiswa data');
            submitForm();
            
        } else if (isSingle && isSingle.value === "1") {
            // Tidak ada data dalam list, cek apakah form utama terisi untuk single submission
            const isFormValid = await validateFormForSingleSubmission();
            
            if (isFormValid) {
                // Form utama terisi dan valid - gunakan single submission
                console.log('Submitting single mahasiswa data');
                submitForm();
            } else {
                // Form tidak valid, error sudah ditampilkan oleh validateFormForSingleSubmission
                return;
            }
        } else {
            // Tidak ada data sama sekali
            if (formError) {
                formError.textContent = "Belum ada mahasiswa yang ditambahkan ke daftar.";
                formError.classList.remove('d-none');
            }
        }
    }

    function submitForm() {
        // Show loading state
        const submitBtn = formTambahMahasiswa.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...';
        }
        
        // Submit the form
        formTambahMahasiswa.submit();
    }

    // Fungsi untuk menangani error validasi dari server
    function handleValidationErrors(errors) {
        // Tampilkan error untuk setiap field
        for (const field in errors) {
            const input = document.getElementById(field);
            if (input) {
                input.classList.add('is-invalid');
                
                // Tampilkan pesan error di bawah field
                const errorElement = input.nextElementSibling;
                if (errorElement && errorElement.classList.contains('invalid-feedback')) {
                    errorElement.textContent = errors[field][0];
                } else {
                    const errorDiv = document.createElement('div');
                    errorDiv.classList.add('invalid-feedback');
                    errorDiv.textContent = errors[field][0];
                    input.parentNode.appendChild(errorDiv);
                }
            }
        }
        
        // Tampilkan pesan error umum
        if (formError) {
            formError.textContent = "Terdapat kesalahan pada form. Mohon periksa kembali data yang dimasukkan.";
            formError.classList.remove('d-none');
        }
        
        // Scroll ke error pertama
        const firstInvalid = formTambahMahasiswa.querySelector('.is-invalid');
        if (firstInvalid) {
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalid.focus();
        }
    }
}