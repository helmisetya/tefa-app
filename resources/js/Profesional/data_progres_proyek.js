// File: resources/js/profesional/data_progres_proyek.js
import swal from '../components';

document.addEventListener('DOMContentLoaded', function () {
    const proyekId = document.getElementById('proyek_id').value;
    initializeSelect2();
    
    // Set default values saat halaman dimuat
    $(document).ready(function() {
        $('#status_progres').val('To Do');
        $('#persentase_progres').val('0');
        $('#status_progres').trigger('change');

        // Sub progres handlers
        $('#btnTambahSubProgres').on('click', function() {
            showSubProgresForm();
        });

        $('#btnSimpanSubProgres').on('click', function() {
            saveSubProgres();
        });

        $('#btnBatalSubProgres').on('click', function() {
            hideSubProgresForm();
        });
        
        $('#persentase_sub_progres').on('input', function() {
            validateSubProgresPercentage();
        });
    });
    
    let progressList = [];
    let currentPageProgresProyek = 1;
    let perPageProgresProyek = 3;
    let proyekData = null;
    
    let subProgresList = [];
    let isEditingSubProgres = false;
    let editingSubProgresIndex = -1;
    
    loadDataProgresProyek(1);

    if (window.location.hash === '#data-progres-proyek-section') {
        setTimeout(function() {
            scrollToDataProgresProyekSection();
        }, 300); 
    }

    // =================== SUB PROGRES MANAGEMENT ===================
    
    function showSubProgresForm(subProgres = null) {
        $('#formSubProgresContainer').removeClass('d-none');
        $('#btnTambahSubProgres').prop('disabled', true);
        
        if (subProgres) {
            isEditingSubProgres = true;
            $('#nama_sub_progres').val(subProgres.nama_sub_progres);
            $('#persentase_sub_progres').val(subProgres.persentase_sub_progres);
            $('#deskripsi_sub_progres').val(subProgres.deskripsi_sub_progres || '');
        } else {
            isEditingSubProgres = false;
            editingSubProgresIndex = -1;
            clearSubProgresForm();
        }
        
        $('#nama_sub_progres').focus();
    }

    function hideSubProgresForm() {
        $('#formSubProgresContainer').addClass('d-none');
        $('#btnTambahSubProgres').prop('disabled', false);
        clearSubProgresForm();
        clearSubProgresErrors();
        isEditingSubProgres = false;
        editingSubProgresIndex = -1;
    }

    function clearSubProgresForm() {
        $('#nama_sub_progres').val('');
        $('#persentase_sub_progres').val('');
        $('#deskripsi_sub_progres').val('');
    }

    function clearSubProgresErrors() {
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
    }

    function validateSubProgresPercentage() {
        const currentPercentage = parseInt($('#persentase_sub_progres').val()) || 0;
        const currentTotal = calculateTotalPercentage();
        const maxAllowed = isEditingSubProgres ? 
            100 - currentTotal + parseInt(subProgresList[editingSubProgresIndex].persentase_sub_progres) : 
            100 - currentTotal;
        
        if (currentPercentage > maxAllowed) {
            $('#persentase_sub_progres').addClass('is-invalid');
            $('#persentase_sub_progres_error').text(`Maksimal ${maxAllowed}% (sisa dari total 100%)`);
            return false;
        } else {
            $('#persentase_sub_progres').removeClass('is-invalid');
            $('#persentase_sub_progres_error').text('');
            return true;
        }
    }

    function saveSubProgres() {
        clearSubProgresErrors();
        
        const nama = $('#nama_sub_progres').val().trim();
        const persentase = parseInt($('#persentase_sub_progres').val()) || 0;
        const deskripsi = $('#deskripsi_sub_progres').val().trim();
        
        let isValid = true;
        
        // Validasi nama
        if (!nama) {
            $('#nama_sub_progres').addClass('is-invalid');
            $('#nama_sub_progres_error').text('Nama sub progres harus diisi');
            isValid = false;
        }
        
        // Validasi persentase
        if (persentase < 0) {
            $('#persentase_sub_progres').addClass('is-invalid');
            $('#persentase_sub_progres_error').text('Persentase tidak boleh negatif');
            isValid = false;
        } else if (persentase > 100) {
            $('#persentase_sub_progres').addClass('is-invalid');
            $('#persentase_sub_progres_error').text('Persentase tidak boleh lebih dari 100%');
            isValid = false;
        } else if (!validateSubProgresPercentage()) {
            isValid = false;
        }
        
        if (!isValid) {
            return;
        }
        
        const subProgresData = {
            nama_sub_progres: nama,
            persentase_sub_progres: persentase,
            deskripsi_sub_progres: deskripsi,
            temp_id: isEditingSubProgres ? subProgresList[editingSubProgresIndex].temp_id : generateTempId()
        };
        
        if (isEditingSubProgres && editingSubProgresIndex >= 0) {
            subProgresList[editingSubProgresIndex] = {
                ...subProgresList[editingSubProgresIndex],
                ...subProgresData
            };
        } else {
            subProgresList.push(subProgresData);
        }
        
        updateSubProgresTable();
        updateTotalPercentage();
        hideSubProgresForm();
        
        // Auto-update status if needed
        handleSubProgresStatusUpdate();
    }

    function generateTempId() {
        return 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    function updateSubProgresTable() {
        const tbody = $('#subProgresTableBody');
        tbody.empty();
        
        if (subProgresList.length === 0) {
            tbody.append(`
                <tr id="emptySubProgresRow">
                    <td colspan="4" class="text-center text-muted">
                        Belum ada detail pekerjaan.
                    </td>
                </tr>
            `);
        } else {
            subProgresList.forEach((subProgres, index) => {
                const row = `
                    <tr data-index="${index}">
                        <td>${subProgres.nama_sub_progres}</td>
                        <td>${subProgres.persentase_sub_progres}%</td>
                        <td>${subProgres.deskripsi_sub_progres || '-'}</td>
                        <td>
                            <div class="d-flex justify-content-start align-items-center">
                                <button type="button" class="btn btn-edit-sub-progres" data-index="${index}">
                                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M13.586 3.586C14.367 2.805 15.633 2.805 16.414 3.586L16.414 3.586C17.195 4.367 17.195 5.633 16.414 6.414L15.621 7.207L12.793 4.379L13.586 3.586Z" fill="#3C21F7"/>
                                        <path d="M11.379 5.793L3 14.172V17H5.828L14.207 8.621L11.379 5.793Z" fill="#3C21F7"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn btn-delete-sub-progres" data-index="${index}">
                                    <svg width="20" height="20" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M21.5896 12.4848C21.5896 17.6563 17.459 21.8486 12.3636 21.8486C7.26829 21.8486 3.1377 17.6563 3.1377 12.4848C3.1377 7.31339 7.26829 3.12109 12.3636 3.12109C17.459 3.12109 21.5896 7.31339 21.5896 12.4848ZM7.56137 17.3588C7.17375 16.9654 7.17375 16.3276 7.56137 15.9342L10.9599 12.4848L7.56137 9.03551C7.17375 8.6421 7.17375 8.00426 7.56137 7.61085C7.94899 7.21744 8.57744 7.21744 8.96506 7.61085L12.3636 11.0602L15.7622 7.61085C16.1498 7.21744 16.7783 7.21744 17.1659 7.61085C17.5535 8.00426 17.5535 8.6421 17.1659 9.03551L13.7673 12.4848L17.1659 15.9342C17.5535 16.3276 17.5535 16.9654 17.1659 17.3588C16.7783 17.7522 16.1498 17.7522 15.7622 17.3588L12.3636 13.9095L8.96506 17.3588C8.57744 17.7522 7.94899 17.7522 7.56137 17.3588Z" fill="#E56F8C"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
            
            // Attach event handlers
            $('.btn-edit-sub-progres').on('click', function() {
                const index = parseInt($(this).data('index'));
                editSubProgres(index);
            });
            
            $('.btn-delete-sub-progres').on('click', function() {
                const index = parseInt($(this).data('index'));
                deleteSubProgres(index);
            });
        }
    }

    function editSubProgres(index) {
        if (index >= 0 && index < subProgresList.length) {
            editingSubProgresIndex = index;
            showSubProgresForm(subProgresList[index]);
        }
    }

    function deleteSubProgres(index) {
        if (index >= 0 && index < subProgresList.length) {
            const subProgres = subProgresList[index];
            
            if (confirm(`Apakah Anda yakin ingin menghapus sub progres "${subProgres.nama_sub_progres}"?`)) {
                subProgresList.splice(index, 1);
                updateSubProgresTable();
                updateTotalPercentage();
                handleSubProgresStatusUpdate();
            }
        }
    }

    function calculateTotalPercentage() {
        return subProgresList.reduce((total, subProgres) => {
            return total + parseInt(subProgres.persentase_sub_progres);
        }, 0);
    }

    function updateTotalPercentage() {
        const total = calculateTotalPercentage();
        $('#totalPersentaseSubProgres').text(total);
        
        // Update main percentage field based on sub progres
        const mainPercentageField = $('#edit_persentase_progres');
        const addPercentageField = $('#persentase_progres');
        
        if (subProgresList.length > 0) {
            // Disable main percentage fields and set auto value
            mainPercentageField.val(total).prop('disabled', true).addClass('bg-light text-muted');
            addPercentageField.prop('disabled', true).addClass('bg-light text-muted');
            
            // Show indicator
            if (!$('#persentase-auto-indicator').length) {
                const indicator = `<small class="mt-1" id="persentase-auto-indicator">Otomatis dihitung dari detail pekerjaan</small>`;
                mainPercentageField.closest('.input-group').after(indicator);
            }
        } else {
            // Enable main percentage fields for manual input
            mainPercentageField.prop('disabled', false).removeClass('bg-light text-muted');
            addPercentageField.prop('disabled', false).removeClass('bg-light text-muted');
            $('#persentase-auto-indicator').remove();
        }
        
        // Alert messages
        const alertContainer = $('#alertTotalPersentase');
        const alertText = $('#alertTotalPersentaseText');
        
        if (total > 100) {
            alertContainer.removeClass('d-none alert-warning alert-success').addClass('alert-danger');
            alertText.text(`Total persentase (${total}%) melebihi 100%. Kurangi persentase beberapa sub progres.`);
        } else if (total < 100 && subProgresList.length > 0) {
            alertContainer.removeClass('d-none alert-danger alert-success').addClass('alert-warning');
            alertText.text(`Total persentase (${total}%) belum mencapai 100%. Tambah sub progres atau tingkatkan persentase yang ada.`);
        } else if (total === 100) {
            alertContainer.removeClass('d-none alert-danger alert-warning').addClass('alert-success');
            alertText.text(`Total persentase mencapai 100%.`);
        } else {
            alertContainer.addClass('d-none');
        }
    }

    function handleSubProgresStatusUpdate() {
        const total = calculateTotalPercentage();
        const currentStatus = $('#edit_status_progres').val();
        
        // Auto-suggest status changes based on sub progres
        if (subProgresList.length > 0) {
            if (total === 0 && currentStatus !== 'To Do') {
                // Suggest To Do when no progress
                showStatusSuggestion('To Do', 'Semua sub progres 0%, disarankan status "To Do"');
            } else if (total > 0 && total < 100 && currentStatus !== 'In Progress') {
                // Suggest In Progress for partial completion
                showStatusSuggestion('In Progress', `Total progres ${total}%, disarankan status "In Progress"`);
            } else if (total === 100 && currentStatus !== 'Done') {
                // Suggest Done when complete
                showStatusSuggestion('Done', `Total progres 100%, disarankan status "Done"`);
            }
        }
    }

    function showStatusSuggestion(suggestedStatus, message) {
        // Remove existing suggestion
        $('.status-suggestion').remove();
        
        const suggestion = `
            <div class="alert alert-info status-suggestion mt-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span>💡 ${message}</span>
                    <button type="button" class="btn btn-sm btn-primary apply-status-suggestion" data-status="${suggestedStatus}">
                        Terapkan
                    </button>
                </div>
            </div>
        `;
        
        $('#edit_status_progres').closest('.mb-3').append(suggestion);
        
        $('.apply-status-suggestion').on('click', function() {
            const status = $(this).data('status');
            $('#edit_status_progres').val(status).trigger('change');
            $('.status-suggestion').remove();
        });
    }

    // =================== STATUS & PERCENTAGE MANAGEMENT ===================

    function scrollToDataProgresProyekSection() {
        const dataProgresProyekSection = $('#data-progres-proyek-section');
        if (dataProgresProyekSection.length) {
            $('html, body').animate({
                scrollTop: dataProgresProyekSection.offset().top - 80 
            }, 500);
        }
    }

    // Handle status change - Form Tambah
    $('#status_progres').on('change', function() {
        const selectedStatus = $(this).val();
        handleStatusChange(selectedStatus, '');
        autoSetPercentageBasedOnStatus(selectedStatus, '');
    });

    // Handle status change - Form Edit
    $('#edit_status_progres').on('change', function() {
        const selectedStatus = $(this).val();
        handleStatusChange(selectedStatus, 'edit_');
        autoSetPercentageBasedOnStatus(selectedStatus, 'edit_');
    });

    function autoSetPercentageBasedOnStatus(status, prefix) {
        const percentageField = $(`#${prefix}persentase_progres`);
        
        // Only auto-set if no sub progres (manual mode)
        if (subProgresList.length === 0) {
            percentageField.removeClass('is-invalid');
            $(`#${prefix}persentase_progres_error`).text('');
            
            switch(status) {
                case 'To Do':
                    percentageField.val('0');
                    break;
                case 'In Progress':
                    // Don't auto-set for In Progress - let user decide
                    if (percentageField.val() === '0' || percentageField.val() === '100') {
                        percentageField.val('0');
                    }
                    break;
                case 'Done':
                    percentageField.val('100');
                    break;
            }
        }
    }

    function handleStatusChange(status, prefix) {
        const tanggalMulaiSection = $(`#${prefix}tanggal_mulai_progres_section`);
        const tanggalSelesaiSection = $(`#${prefix}tanggal_selesai_progres_section`);
        const tanggalMulaiInput = $(`#${prefix}tanggal_mulai_progres`);
        const tanggalSelesaiInput = $(`#${prefix}tanggal_selesai_progres`);
        
        if (status === 'In Progress') {
            tanggalMulaiSection.removeClass('d-none');
            tanggalSelesaiSection.removeClass('d-none');
            tanggalMulaiInput.prop('required', true);
            tanggalSelesaiInput.prop('required', true);
            
            // Set date hints if project data is available
            if (proyekData) {
                const proyekMulaiField = proyekData.tanggal_mulai || proyekData.tanggal_mulai_progres;
                const proyekSelesaiField = proyekData.tanggal_selesai || proyekData.tanggal_selesai_progres;
                
                if (proyekMulaiField && proyekSelesaiField) {
                    $(`#${prefix}tanggal_mulai_progres_hint`).text(`Rentang: ${formatDate(proyekMulaiField)} - ${formatDate(proyekSelesaiField)}`);
                    $(`#${prefix}tanggal_selesai_progres_hint`).text(`Rentang: ${formatDate(proyekMulaiField)} - ${formatDate(proyekSelesaiField)}`);
                    
                    tanggalMulaiInput.attr('min', proyekMulaiField);
                    tanggalMulaiInput.attr('max', proyekSelesaiField);
                    tanggalSelesaiInput.attr('min', proyekMulaiField);
                    tanggalSelesaiInput.attr('max', proyekSelesaiField);
                }
            }
        } else {
            tanggalMulaiSection.addClass('d-none');
            tanggalSelesaiSection.addClass('d-none');
            tanggalMulaiInput.prop('required', false);
            tanggalSelesaiInput.prop('required', false);
            
            // Clear error messages when hiding fields
            $(`#${prefix}tanggal_mulai_progres_error`).text('');
            $(`#${prefix}tanggal_selesai_progres_error`).text('');
            $(`#${prefix}tanggal_mulai_progres`).removeClass('is-invalid');
            $(`#${prefix}tanggal_selesai_progres`).removeClass('is-invalid');
        }
    }

    function validateDates(tanggalMulai, tanggalSelesai, prefix = '') {
        const errors = {};
        
        if (!proyekData) {
            if (tanggalMulai) {
                errors[`${prefix}tanggal_mulai_progres`] = 'Data proyek belum dimuat. Silakan tutup dan buka kembali modal ini.';
            }
            if (tanggalSelesai) {
                errors[`${prefix}tanggal_selesai_progres`] = 'Data proyek belum dimuat. Silakan tutup dan buka kembali modal ini.';
            }
            return errors;
        }
        
        const proyekMulaiField = proyekData.tanggal_mulai || proyekData.tanggal_mulai_progres;
        const proyekSelesaiField = proyekData.tanggal_selesai || proyekData.tanggal_selesai_progres;
        
        if (!proyekMulaiField || !proyekSelesaiField) {
            if (tanggalMulai) {
                errors[`${prefix}tanggal_mulai_progres`] = 'Data tanggal proyek tidak lengkap.';
            }
            if (tanggalSelesai) {
                errors[`${prefix}tanggal_selesai_progres`] = 'Data tanggal proyek tidak lengkap.';
            }
            return errors;
        }
        
        const proyekMulai = new Date(proyekMulaiField);
        const proyekSelesai = new Date(proyekSelesaiField);
        
        if (tanggalMulai) {
            const mulai = new Date(tanggalMulai);
            
            if (mulai < proyekMulai) {
                errors[`${prefix}tanggal_mulai_progres`] = `Tanggal mulai tidak boleh sebelum ${formatDate(proyekMulaiField)}`;
            }
            if (mulai > proyekSelesai) {
                errors[`${prefix}tanggal_mulai_progres`] = `Tanggal mulai tidak boleh setelah ${formatDate(proyekSelesaiField)}`;
            }
        }
        
        if (tanggalSelesai) {
            const selesai = new Date(tanggalSelesai);
            
            if (selesai < proyekMulai) {
                errors[`${prefix}tanggal_selesai_progres`] = `Tanggal selesai tidak boleh sebelum ${formatDate(proyekMulaiField)}`;
            }
            if (selesai > proyekSelesai) {
                errors[`${prefix}tanggal_selesai_progres`] = `Tanggal selesai tidak boleh setelah ${formatDate(proyekSelesaiField)}`;
            }
        }
        
        if (tanggalMulai && tanggalSelesai) {
            const mulai = new Date(tanggalMulai);
            const selesai = new Date(tanggalSelesai);
            
            if (mulai > selesai) {
                errors[`${prefix}tanggal_selesai_progres`] = 'Tanggal selesai tidak boleh sebelum tanggal mulai';
            }
        }
        
        return errors;
    }

    function validateStatusPercentageConsistency(status, percentage, hasSubProgres = false) {
        const errors = {};
        const perc = parseInt(percentage);
        
        if (hasSubProgres) {
            // With sub progres, main percentage is auto-calculated
            return errors; // Let server handle this
        }
        
        switch(status) {
            case 'To Do':
                if (perc !== 0) {
                    errors.persentase = 'Status "To Do" harus memiliki persentase 0%';
                }
                break;
            case 'In Progress':
                if (perc < 0 || perc >= 100) {
                    errors.persentase = 'Status "In Progress" harus memiliki persentase antara 0-99%';
                }
                break;
            case 'Done':
                if (perc !== 100) {
                    errors.persentase = 'Status "Done" harus memiliki persentase 100%';
                }
                break;
        }
        
        return errors;
    }

    function formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID');
    }

    // =================== DATA LOADING ===================

    $(document).on('click', '.pagination-link', function(e) {
        e.preventDefault();
        currentPageProgresProyek = $(this).data('page');
        loadDataProgresProyek(currentPageProgresProyek);
        
        $('html, body').animate({
            scrollTop: $('#tableDataProgresProyek').offset().top - 100
        }, 500);
    });

    $('#searchProgresForm').on('submit', function(e) {
        e.preventDefault();
        const searchValue = $('#searchProgres').val();
        
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('search', searchValue);
        currentUrl.hash = 'data-progres-proyek-section'; 
        
        window.history.pushState({}, '', currentUrl.toString());
        
        currentPageProgresProyek = 1;
        loadDataProgresProyek(currentPageProgresProyek);
        scrollToDataProgresProyekSection();
    });

    function loadDataProgresProyek(page = 1) {
        const proyekId = $('input[name="proyek_id"]').val();
        const searchParam = $("#searchProgres").val() || '';
        
        $("#tableDataProgresProyek tbody").empty();
        
        $("#tableDataProgresProyek tbody").html(`
            <tr>
                <td colspan="8" class="text-center py-4">
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <p class="mt-2 text-muted small">Memuat data...</p>
                </td>
            </tr>
        `);
        
        $("#emptyDataProgresProyekMessage").addClass("d-none");
        $("#progresProyekPagination").html('');
        
        $.ajax({
            url: `/profesional/proyek/${proyekId}/progres-proyek`,
            type: 'GET',
            data: {
                search: searchParam,
                page: page, 
                per_page_progres_proyek: perPageProgresProyek
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $("#tableDataProgresProyek tbody").empty();
                if (typeof response === 'string' && response.indexOf('<!DOCTYPE html>') >= 0) {
                    console.error("Received HTML response instead of JSON");
                    showEmptyMessageProgresProyek(searchParam);
                    return;
                }
                
                if (response.success && response.data) {
                    if (response.proyek) {
                        proyekData = response.proyek;
                    }
                    
                    if (Array.isArray(response.data) && response.data.length > 0) {
                        if (response.pagination) {
                            updatePaginationProgresProyekInfo(
                                response.pagination.current_page,
                                response.pagination.per_page_progres_proyek,
                                response.pagination.total
                            );
                            
                            if (response.pagination.html) {
                                $("#progresProyekPagination").html(response.pagination.html);
                            }
                        }
                        renderProgresProyekTable(response.data);
                    } else {
                        showEmptyMessageProgresProyek(searchParam);
                        updatePaginationProgresProyekInfo(1, perPageProgresProyek, 0);
                    }
                } else {
                    showEmptyMessageProgresProyek(searchParam);
                    updatePaginationProgresProyekInfo(1, perPageProgresProyek, 0);
                }
            },
            error: function(xhr) {
                console.error("Error loading progresProyek:", xhr.responseText);
                
                $("#tableDataProgresProyek tbody").html(`
                    <tr>
                        <td colspan="8" class="text-center text-danger py-4">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-3">
                                <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M15 9L9 15" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 9L15 15" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <p>Terjadi kesalahan saat memuat data</p>
                            <p class="small text-muted">Silakan coba lagi nanti</p>
                        </td>
                    </tr>
                `);
                $("#progresProyekPagination").html('');
                updatePaginationProgresProyekInfo(1, perPageProgresProyek, 0);
            }
        });
    }

    // =================== EDIT FUNCTIONALITY ===================

    function showEditFormError(message) {
        console.log('Showing edit form error:', message); // Debug log
        
        // Method 1: Update existing alert
        const existingAlert = $('#edit_form_error');
        if (existingAlert.length) {
            existingAlert
                .removeClass('d-none alert-success alert-warning')
                .addClass('alert-danger')
                .html(`<i class="bi bi-exclamation-triangle"></i> ${message}`)
                .show(); // Force show dengan jQuery
        } else {
            console.warn('edit_form_error element not found, creating new one');
            // Method 2: Create new alert if element doesn't exist
            createEditFormError(message);
        }
        
        // Method 3: Also show with SweetAlert as fallback
        if (window.swal && typeof swal.infoMessage === 'function') {
            swal.infoMessage(message);
        }
        
        // Scroll to error for visibility
        const errorElement = $('#edit_form_error');
        if (errorElement.length && errorElement.is(':visible')) {
            errorElement[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function createEditFormError(message) {
        // Remove any existing dynamic error alerts
        $('.dynamic-error-alert').remove();
        
        // Create new error alert
        const errorHtml = `
            <div class="alert alert-danger dynamic-error-alert" role="alert" style="margin-bottom: 1rem;">
                <div class="d-flex">
                    <div class="flex-shrink-0">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <div class="flex-grow-1 ms-2">
                        <strong>Error:</strong> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-sm" onclick="$(this).closest('.alert').remove()"></button>
                </div>
            </div>
        `;
        
        // Insert at the top of modal body
        $('.modal-body', '#modalEditProgres').prepend(errorHtml);
    }

    function hideEditFormError() {
        $('#edit_form_error').addClass('d-none').empty();
        $('.dynamic-error-alert').remove();
    }

    function loadProgresProyekDetail(id) {
        console.log('Loading progres detail for ID:', id);
        
        // Clear previous errors
        hideEditFormError();
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        
        // Reset sub progres data
        subProgresList = [];
        updateSubProgresTable();
        updateTotalPercentage();
        
        // Reset modal state
        resetModalToEditState();
        
        // Disable form while loading
        $('#formEditProgres input, #formEditProgres select, #formEditProgres textarea').prop('disabled', true);
        
        $.ajax({
            url: `/profesional/proyek/progres-proyek/${id}`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Load progres response:', response);
                
                // Re-enable form
                $('#formEditProgres input, #formEditProgres select, #formEditProgres textarea').prop('disabled', false);
                
                if (response.success) {
                    // Hide loading message
                    hideEditFormError();
                    
                    const progres = response.data;
                    
                    // Set modal title untuk edit mode
                    $('#modalEditProgresLabel').text('Edit Data Progres');
                    
                    // Populate form
                    populateEditForm(progres);
                    
                    // Load team members and sub progres
                    loadTeamMembersForEdit(function() {
                        setEditFormAssignedValue(progres);
                    });
                    
                    loadSubProgresData(id);
                    
                    // Show save button
                    $('#btnUpdateProgres').show();
                    $('.btn-tutup').text('Batal');
                    
                    console.log('Form populated successfully for edit');
                } else {
                    showEditFormError(response.message || 'Gagal memuat data progres');
                    console.error('Server returned error:', response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading progress detail:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                // Re-enable form
                $('#formEditProgres input, #formEditProgres select, #formEditProgres textarea').prop('disabled', false);
                
                let errorMessage = 'Terjadi kesalahan saat memuat data';
                
                if (xhr.status === 404) {
                    errorMessage = 'Data progres tidak ditemukan';
                } else if (xhr.status === 500) {
                    errorMessage = 'Terjadi kesalahan server. Silakan coba lagi.';
                } else if (xhr.status === 0) {
                    errorMessage = 'Koneksi bermasalah. Periksa jaringan internet Anda.';
                }
                
                showEditFormError(errorMessage);
            }
        });
    }

    function resetModalToEditState() {
        // Reset modal title
        $('#modalEditProgresLabel').text('Edit Data Progres');
        
        // Remove read-only styling
        $('#formEditProgres input, #formEditProgres textarea')
            .removeClass('form-control-plaintext bg-light')
            .prop('readonly', false);
        $('#formEditProgres select')
            .removeClass('bg-light')
            .prop('disabled', false);
        
        // Show sub progres management buttons
        $('#btnTambahSubProgres').prop('disabled', false).show();
        
        // Remove read-only badge
        $('#readonly-badge').remove();
        
        // Show save button
        $('#btnUpdateProgres').show();
        $('.btn-tutup').text('Batal');
    }

    function setEditFormAssignedValue(progres) {
        if (progres.assigned_type && progres.assigned_to) {
            switch(progres.assigned_type) {
                case 'leader':
                    $('#edit_leader_assign_id').val(progres.assigned_to).trigger('change');
                    break;
                case 'dosen':
                    $('#edit_dosen_assign_id').val(progres.assigned_to).trigger('change');
                    break;
                case 'profesional':
                    $('#edit_profesional_assign_id').val(progres.assigned_to).trigger('change');
                    break;
                case 'mahasiswa':
                    $('#edit_mahasiswa_assign_id').val(progres.assigned_to).trigger('change');
                    break;
            }
        }
    }

    function loadSubProgresData(progresId) {
        $.ajax({
            url: `/profesional/proyek/progres-proyek/${progresId}/sub-progres`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    subProgresList = response.data.map(item => ({
                        ...item,
                        temp_id: item.sub_progres_proyek_id
                    }));
                    updateSubProgresTable();
                    updateTotalPercentage();
                }
            },
            error: function(xhr) {
                console.error('Error loading sub progres:', xhr.responseText);
            }
        });
    }

    // =================== FORM SUBMISSIONS ===================

    // Form Edit Submit
    $('#formEditProgres').on('submit', function(e) {
        e.preventDefault();
        const form = this;
        
        if ($(form).data('submitting')) {
            return;
        }
        
        $(form).data('submitting', true);
        
        // Clear previous errors
        hideEditFormError();
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('.status-suggestion').remove();
        
        // Get form values
        const status = $('#edit_status_progres').val();
        const percentage = parseInt($('#edit_persentase_progres').val() || 0);
        const tanggalMulai = $('#edit_tanggal_mulai_progres').val();
        const tanggalSelesai = $('#edit_tanggal_selesai_progres').val();
        
        let isValid = true;
        
        // Client-side validation
        if (subProgresList.length === 0) {
            // Manual mode validation
            const consistencyErrors = validateStatusPercentageConsistency(status, percentage, false);
            if (consistencyErrors.persentase) {
                $('#edit_persentase_progres').addClass('is-invalid');
                $('#edit_persentase_progres_error').text(consistencyErrors.persentase);
                isValid = false;
            }
        } else {
            // Sub progres mode validation
            const totalSubProgres = calculateTotalPercentage();
            if (status === 'Done' && totalSubProgres !== 100) {
                showEditFormError(`Tidak dapat mengubah status ke 'Done'. Total pengerjaan progres adalah ${totalSubProgres}%. Pastikan semua sub progres sudah selesai.`);
                isValid = false;
            } else if (status === 'To Do' && totalSubProgres > 0) {
                showEditFormError(`Tidak dapat mengubah status ke 'To Do' karena masih ada sub progres. Hapus semua sub progres terlebih dahulu.`);
                isValid = false;
            } else if (totalSubProgres > 100) {
                showEditFormError(`Total sub progres (${totalSubProgres}%) melebihi 100%. Kurangi persentase beberapa sub progres.`);
                isValid = false;
            }
        }
        
        // Date validation for In Progress
        if (status === 'In Progress') {
            const dateErrors = validateDates(tanggalMulai, tanggalSelesai, 'edit_');
            if (Object.keys(dateErrors).length > 0) {
                for (const field in dateErrors) {
                    $(`#${field}_error`).text(dateErrors[field]);
                    $(`#${field.replace('_error', '')}`).addClass('is-invalid');
                }
                isValid = false;
            }
        }
        
        if (!isValid) {
            $(form).data('submitting', false);
            const firstErrorField = $('.is-invalid').first();
            if (firstErrorField.length) {
                firstErrorField.focus();
            }
            return;
        }
        
        // Prepare form data
        const progresId = $('#edit_progres_id').val();
        const formData = new FormData(this);
        formData.append('sub_progres_data', JSON.stringify(subProgresList));
        
        // Determine which endpoint to use
        const hasSubProgres = subProgresList.length > 0;
        const updateUrl = hasSubProgres ? 
            `/profesional/proyek/progres-proyek/${progresId}/with-sub-progres` : 
            `/profesional/proyek/progres-proyek/${progresId}/update`;
        
        // Set loading state
        const submitBtn = $('#btnUpdateProgres');
        const originalBtnText = submitBtn.html();
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...');
        submitBtn.prop('disabled', true);
        
        $.ajax({
            url: updateUrl,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Update response:', response);
                
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);

                if (response.success) {
                    hideEditFormError();
                    $('#modalEditProgres').modal('hide');
                    swal.successMessage('Data progres proyek berhasil diperbarui')
                    .then(() => {
                        loadDataProgresProyek(currentPageProgresProyek);
                    });
                    $(form).data('submitting', false);
                } else {
                    showEditFormError(response.message || 'Gagal memperbarui data');
                    $(form).data('submitting', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('Update error:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);
                
                const response = xhr.responseJSON;
                
                if (response && response.errors) {
                    // Show validation errors
                    let errorMessages = [];
                    for (const field in response.errors) {
                        const errorField = `#edit_${field}_error`;
                        $(errorField).text(response.errors[field][0]);
                        $(`#edit_${field}`).addClass('is-invalid');
                        errorMessages.push(`${field}: ${response.errors[field][0]}`);
                    }
                } else {
                    let errorMessage = 'Terjadi kesalahan saat memperbarui data';
                    
                    if (xhr.status === 422) {
                        errorMessage = 'Data yang dimasukkan tidak valid. Periksa kembali form.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'Data progres tidak ditemukan.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Terjadi kesalahan server. Silakan coba lagi.';
                    }
                    
                    showEditFormError(errorMessage);
                }
                
                $(form).data('submitting', false);
            }
        });
    });

    // ADD PROGRESS TO LIST
    $('#btnTambahkanKeDaftarProgres').on('click', function() {
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('#form_progres_error').addClass('d-none').text('');
        
        const namaProgres = $('#nama_progres').val().trim();
        const statusProgres = $('#status_progres').val();
        const persentaseProgres = $('#persentase_progres').val();
        const deskripsiProgres = $('#deskripsi_progres').val();
        const assignedType = $('#assigned_type').val();
        const assignedTo = $('#assigned_to').val();
        const tanggalMulai = $('#tanggal_mulai_progres').val();
        const tanggalSelesai = $('#tanggal_selesai_progres').val();
        
        let isValid = true;
        
        // Basic validation
        if (!namaProgres) {
            $('#nama_progres').addClass('is-invalid');
            $('#nama_progres_error').text('Nama progres harus diisi');
            isValid = false;
        }
        
        if (!statusProgres) {
            $('#status_progres').addClass('is-invalid');
            $('#status_progres_error').text('Status progres harus dipilih');
            isValid = false;
        }
        
        if (!assignedType || !assignedTo) {
            $('#assigned_type').addClass('is-invalid');
            $('#assigned_type_error').text('Pilih tipe dan nama penanggung jawab');
            isValid = false;
        }

        // Percentage validation
        const perc = parseInt(persentaseProgres);
        if (isNaN(perc) || perc < 0 || perc > 100) {
            $('#persentase_progres').addClass('is-invalid');
            $('#persentase_progres_error').text('Persentase harus antara 0-100');
            isValid = false;
        }
        
        // Status-percentage consistency
        const consistencyErrors = validateStatusPercentageConsistency(statusProgres, perc, false);
        if (consistencyErrors.persentase) {
            $('#persentase_progres').addClass('is-invalid');
            $('#persentase_progres_error').text(consistencyErrors.persentase);
            isValid = false;
        }
        
        // Date validation for In Progress
        if (statusProgres === 'In Progress') {
            if (!tanggalMulai) {
                $('#tanggal_mulai_progres').addClass('is-invalid');
                $('#tanggal_mulai_progres_error').text('Tanggal mulai harus diisi untuk status In Progress');
                isValid = false;
            }
            
            if (!tanggalSelesai) {
                $('#tanggal_selesai_progres').addClass('is-invalid');
                $('#tanggal_selesai_progres_error').text('Tanggal selesai harus diisi untuk status In Progress');
                isValid = false;
            }
            
            if (proyekData && tanggalMulai && tanggalSelesai) {
                const dateErrors = validateDates(tanggalMulai, tanggalSelesai, '');
                if (Object.keys(dateErrors).length > 0) {
                    for (const field in dateErrors) {
                        $(`#${field}_error`).text(dateErrors[field]);
                        $(`#${field}`).addClass('is-invalid');
                    }
                    isValid = false;
                }
            }
        }
        
        if (!isValid) {
            const firstErrorField = $('.is-invalid').first();
            if (firstErrorField.length) {
                firstErrorField.focus();
            }
            return;
        }
        
        // Get assigned name
        let assignedName = 'Tidak ditugaskan';
        if (assignedType === 'leader') {
            assignedName = $('#leader_assign_id option:selected').text().trim();
        } else if (assignedType === 'dosen') {
            assignedName = $('#dosen_assign_id option:selected').text().trim();
        } else if (assignedType === 'profesional') {
            assignedName = $('#profesional_assign_id option:selected').text().trim();
        } else if (assignedType === 'mahasiswa') {
            assignedName = $('#mahasiswa_assign_id option:selected').text().trim();
        }
        
        // Create progress item
        const progressItem = {
            nama_progres: namaProgres,
            status_progres: statusProgres,
            persentase_progres: persentaseProgres,
            deskripsi_progres: deskripsiProgres,
            assigned_type: assignedType,
            assigned_to: assignedTo,
            assigned_name: assignedName,
            tanggal_mulai_progres: tanggalMulai,
            tanggal_selesai_progres: tanggalSelesai
        };
        
        // Add to list
        progressList.push(progressItem);
        $('#progresJsonData').val(JSON.stringify(progressList));
        $('#isSingleProgres').val('0');
        
        updateProgressTable();
        resetFormProgresCompletely();
    });

    // FORM SUBMIT
    $('#formTambahDataProgres').on('submit', function(e) {
        e.preventDefault();
        
        const self = this;
        
        if ($(self).data('submitting')) {
            return;
        }
        
        $(self).data('submitting', true);
        
        $('.invalid-feedback').text('');
        $('#form_progres_error').addClass('d-none').text('');
        
        const formData = new FormData(this);
        
        if ($('#isSingleProgres').val() === '0' && progressList.length === 0) {
            $('#form_progres_error').removeClass('d-none').text('Belum ada progres yang ditambahkan ke daftar.');
            $(self).data('submitting', false);
            return;
        }
        
        const submitBtn = $('#btnSimpanProgres');
        const originalBtnText = submitBtn.html();
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...');
        submitBtn.prop('disabled', true);
        
        $.ajax({
            url: '/profesional/proyek/progres-proyek/store',
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);

                if (response.success) {
                    $('#modalTambahProgresFromProf').modal('hide');
                    swal.successMessage(response.message || 'Data progres berhasil disimpan').then(() => {
                        resetProgresProyekForm();
                        progressList = [];
                        $("#progresJsonData").val('[]');
                        $("#isSingleProgres").val("1");
                        
                        setTimeout(function() {
                            currentPageProgresProyek = 1;
                            loadDataProgresProyek(currentPageProgresProyek);
                        }, 300);
                    });
                    
                    $(self).data('submitting', false);
                } else {
                    $("#form_progres_error").removeClass('d-none').text(response.message || 'Terjadi kesalahan');
                    $(self).data('submitting', false);
                }
            },
            error: function(xhr) {
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);
                
                const response = xhr.responseJSON;
                
                if (response && response.errors) {
                    for (const field in response.errors) {
                        const errorField = `#${field}_error`;
                        $(errorField).text(response.errors[field][0]);
                        $(`#${field}`).addClass('is-invalid');
                    }
                    swal.errorMessage('Mohon periksa kembali data yang dimasukkan.');
                } else {
                    swal.errorMessage('Terjadi kesalahan saat menyimpan data.');
                }
                
                $(self).data('submitting', false);
            }
        });
    });

    // =================== UTILITY FUNCTIONS ===================

    function updateProgressTable() {
        const tableBody = $('#daftarProgres');
        tableBody.empty();
        
        if (progressList.length === 0) {
            tableBody.append(`
                <tr id="emptyRowProgres">
                    <td colspan="7" class="text-center">Belum ada progres yang ditambahkan ke daftar</td>
                </tr>
            `);
        } else {
            progressList.forEach((item, index) => {
                const tanggalMulai = item.tanggal_mulai_progres ? formatDate(item.tanggal_mulai_progres) : '-';
                const tanggalSelesai = item.tanggal_selesai_progres ? formatDate(item.tanggal_selesai_progres) : '-';
                
                tableBody.append(`
                    <tr>
                        <td>${item.nama_progres}</td>
                        <td>${item.status_progres}</td>
                        <td>${item.persentase_progres}%</td>
                        <td>${tanggalMulai}</td>
                        <td>${tanggalSelesai}</td>
                        <td>${item.assigned_name}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger remove-progres" data-index="${index}">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>
                `);
            });
        }
        
        $('.remove-progres').on('click', function() {
            const index = $(this).data('index');
            progressList.splice(index, 1);
            $('#progresJsonData').val(JSON.stringify(progressList));
            
            if (progressList.length === 0) {
                $('#isSingleProgres').val('1');
            }
            
            updateProgressTable();
        });
    }

    function updatePaginationProgresProyekInfo(currentPage, perPage, total) {
        const from = total > 0 ? (currentPage - 1) * perPage + 1 : 0;
        const to = Math.min(currentPage * perPage, total);
        
        $("#progresProyekPaginationInfo").html(`Showing ${from} to ${to} of ${total} entries`);
    }

    function showEmptyMessageProgresProyek(searchParam) {
        $("#tableDataProgresProyek tbody").empty();
        $("#emptyDataProgresProyekMessage").removeClass("d-none");
        
        if (searchParam) {
            $("#emptyDataProgresProyekMessage div").html(`
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-3">
                    <circle cx="11" cy="11" r="8" stroke="#8E8E8E" stroke-width="1.5"/>
                    <path d="M16.5 16.5L21 21" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M11 7V11" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M11 15H11.01" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
                <p class="text-muted mb-1">Tidak ada data progres proyek ditemukan dengan kata kunci: <strong>"${searchParam}"</strong></p>
            `);
        } else {
            $("#emptyDataProgresProyekMessage div").html(`
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-3">
                    <path d="M8 2V5" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M16 2V5" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M3.5 9.08984H20.5" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M19.21 15.7698L15.67 19.3098C15.53 19.4498 15.4 19.7098 15.37 19.8998L15.18 21.2498C15.11 21.7398 15.45 22.0798 15.94 22.0098L17.29 21.8198C17.48 21.7898 17.75 21.6598 17.88 21.5198L21.42 17.9798C22.03 17.3698 22.32 16.6598 21.42 15.7598C20.53 14.8698 19.82 15.1598 19.21 15.7698Z" stroke="#8E8E8E" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M18.7002 16.2798C19.0002 17.3598 19.8402 18.1998 20.9202 18.4998" stroke="#8E8E8E" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 22H8C4.5 22 3 20 3 17V8.5C3 5.5 4.5 3.5 8 3.5H16C19.5 3.5 21 5.5 21 8.5V12" stroke="#8E8E8E" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M11.9955 13.7002H12.0045" stroke="#8E8E8E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8.29431 13.7002H8.30329" stroke="#8E8E8E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8.29431 16.7002H8.30329" stroke="#8E8E8E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <p class="text-muted">Belum ada data progres proyek</p>
            `);
        }
    }

    function renderProgresProyekTable(data) {
        const tableBody = $("#tableDataProgresProyek tbody");
        tableBody.empty();
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            const searchParam = $("#searchProgres").val() || '';
            showEmptyMessageProgresProyek(searchParam);
            return;
        }
        
        $("#emptyDataProgresProyekMessage").addClass("d-none");
        
        let tableHtml = '';
        
        data.forEach((progresProyek, index) => {
            const progresProyekId = progresProyek.progres_proyek_id;
            
            if (!progresProyekId) {
                console.warn("Missing progresProyek ID for item at index", index, progresProyek);
                return;
            }
            
            const namaProgresProyek = progresProyek.nama_progres || 'Unnamed';
            const statusProgresProyek = progresProyek.status_progres || 'Unknown';
            const assignedTo = progresProyek.assigned_name || 'Not Assigned';
            
            const tanggalMulai = progresProyek.tanggal_mulai_progres ? formatDate(progresProyek.tanggal_mulai_progres) : '-';
            const tanggalSelesai = progresProyek.tanggal_selesai_progres ? formatDate(progresProyek.tanggal_selesai_progres) : '-';
            const updatedAt = progresProyek.updated_at ? formatDate(progresProyek.updated_at) : formatDate(progresProyek.created_at);
            
            let statusHtml = '';
            if (statusProgresProyek === 'Done') {
                statusHtml = `<span class="badge bg-success">${statusProgresProyek}</span>`;
            } else if (statusProgresProyek === 'In Progress') {
                statusHtml = `<span class="badge bg-primary">${statusProgresProyek}</span>`;
                if (progresProyek.is_overdue) {
                    statusHtml += ` <span class="badge bg-danger ms-1">Overdue</span>`;
                }
            } else if (statusProgresProyek === 'To Do') {
                statusHtml = `<span class="badge bg-secondary">${statusProgresProyek}</span>`;
            }
            
            // ===== 🔄 UPDATED ACTION BUTTONS LOGIC =====
            let actionButtonsHtml = '';
            
            if (progresProyek.user_role === 'leader') {
                // LEADER: Pensil untuk edit + Hapus (dengan kondisi)
                if (progresProyek.can_edit) {
                    actionButtonsHtml += `
                        <button type="button" class="btn btn-action-detail-progres" data-id="${progresProyekId}" data-bs-toggle="modal" data-bs-target="#modalEditProgres" title="Edit Progres">
                            <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M13.586 3.586C14.367 2.805 15.633 2.805 16.414 3.586L16.414 3.586C17.195 4.367 17.195 5.633 16.414 6.414L15.621 7.207L12.793 4.379L13.586 3.586Z" fill="#3C21F7"/>
                                <path d="M11.379 5.793L3 14.172V17H5.828L14.207 8.621L11.379 5.793Z" fill="#3C21F7"/>
                            </svg>
                        </button>
                    `;
                }
                
                if (progresProyek.can_delete) {
                    actionButtonsHtml += `
                        <button type="button" class="btn btn-action-delete btn-delete-progres-proyek" data-id="${progresProyekId}" title="Hapus Progres">
                            <svg width="20" height="20" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M21.5896 12.4848C21.5896 17.6563 17.459 21.8486 12.3636 21.8486C7.26829 21.8486 3.1377 17.6563 3.1377 12.4848C3.1377 7.31339 7.26829 3.12109 12.3636 3.12109C17.459 3.12109 21.5896 7.31339 21.5896 12.4848ZM7.56137 17.3588C7.17375 16.9654 7.17375 16.3276 7.56137 15.9342L10.9599 12.4848L7.56137 9.03551C7.17375 8.6421 7.17375 8.00426 7.56137 7.61085C7.94899 7.21744 8.57744 7.21744 8.96506 7.61085L12.3636 11.0602L15.7622 7.61085C16.1498 7.21744 16.7783 7.21744 17.1659 7.61085C17.5535 8.00426 17.5535 8.6421 17.1659 9.03551L13.7673 12.4848L17.1659 15.9342C17.5535 16.3276 17.5535 16.9654 17.1659 17.3588C16.7783 17.7522 16.1498 17.7522 15.7622 17.3588L12.3636 13.9095L8.96506 17.3588C8.57744 17.7522 7.94899 17.7522 7.56137 17.3588Z" fill="#E56F8C"/>
                            </svg>
                        </button>
                    `;
                } else if (progresProyek.delete_restriction_reason === 'assigned_to_leader') {
                    // Show disabled delete button with tooltip untuk leader yang ditugaskan
                    actionButtonsHtml += `
                        <button type="button" class="btn btn-action-delete" disabled title="Tidak dapat menghapus progres yang ditugaskan kepada Anda" style="opacity: 0.3; cursor: not-allowed;">
                            <svg width="20" height="20" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M21.5896 12.4848C21.5896 17.6563 17.459 21.8486 12.3636 21.8486C7.26829 21.8486 3.1377 17.6563 3.1377 12.4848C3.1377 7.31339 7.26829 3.12109 12.3636 3.12109C17.459 3.12109 21.5896 7.31339 21.5896 12.4848ZM7.56137 17.3588C7.17375 16.9654 7.17375 16.3276 7.56137 15.9342L10.9599 12.4848L7.56137 9.03551C7.17375 8.6421 7.17375 8.00426 7.56137 7.61085C7.94899 7.21744 8.57744 7.21744 8.96506 7.61085L12.3636 11.0602L15.7622 7.61085C16.1498 7.21744 16.7783 7.21744 17.1659 7.61085C17.5535 8.00426 17.5535 8.6421 17.1659 9.03551L13.7673 12.4848L17.1659 15.9342C17.5535 16.3276 17.5535 16.9654 17.1659 17.3588C16.7783 17.7522 16.1498 17.7522 15.7622 17.3588L12.3636 13.9095L8.96506 17.3588C8.57744 17.7522 7.94899 17.7522 7.56137 17.3588Z" fill="#9CA3AF"/>
                            </svg>
                        </button>
                    `;
                }
            } else {
                // MEMBER: Hanya icon mata untuk view
                if (progresProyek.can_view_detail) {
                    actionButtonsHtml += `
                        <button type="button" class="btn btn-action-view-progres" data-id="${progresProyekId}" data-bs-toggle="modal" data-bs-target="#modalEditProgres" title="Lihat Detail Progres">
                            <svg width="15" height="15" viewBox="0 0 26 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M21.0571 10.9056C21.4729 11.3872 21.6808 11.628 21.6808 12C21.6808 12.372 21.4729 12.6128 21.0571 13.0944C19.5628 14.8252 16.307 18 12.5313 18C8.7555 18 5.49977 14.8252 4.00541 13.0944C3.58961 12.6128 3.38171 12.372 3.38171 12C3.38171 11.628 3.58961 11.3872 4.00541 10.9056C5.49977 9.17485 8.7555 6 12.5313 6C16.307 6 19.5628 9.17485 21.0571 10.9056Z" fill="#3C21F7"/>
                                <path d="M15.6641 12C15.6641 13.6569 14.2615 15 12.5313 15C10.801 15 9.39844 13.6569 9.39844 12C9.39844 10.3431 10.801 9 12.5313 9C14.2615 9 15.6641 10.3431 15.6641 12Z" fill="white"/>
                            </svg>
                        </button>
                    `;
                }
                // Tidak ada tombol hapus untuk member
            }
            
            tableHtml += `
                <tr data-id="${progresProyekId}">
                    <td>${namaProgresProyek}</td>
                    <td>${statusHtml}</td>
                    <td>${progresProyek.persentase_progres}%</td>
                    <td>${assignedTo}</td>
                    <td>${tanggalMulai}</td>
                    <td>${tanggalSelesai}</td>
                    <td>${updatedAt}</td>
                    <td>
                        <div class="d-flex gap-2">
                            ${actionButtonsHtml}
                        </div>
                    </td>
                </tr>
            `;
        });
        
        tableBody.html(tableHtml);
        attachEventHandlers();
    }

    function attachEventHandlers() {
        // Delete button handler (hanya untuk leader)
        $('.btn-delete-progres-proyek').on('click', function() {
            const id = $(this).data('id');
            confirmDeleteProgresProyek(id);
        });

        // Edit button handler (untuk leader)
        $('.btn-action-detail-progres').off('click').on('click', function() {
            const id = $(this).data('id');
            loadProgresProyekDetail(id);
        });
        
        // ===== ✨ NEW: View button handler (untuk member) =====
        $('.btn-action-view-progres').off('click').on('click', function() {
            const id = $(this).data('id');
            loadProgresProyekDetailForView(id); // Load dalam mode read-only
        });
    }

    function attachEventHandlers() {
        // Delete button handler (hanya untuk leader)
        $('.btn-delete-progres-proyek').on('click', function() {
            const id = $(this).data('id');
            confirmDeleteProgresProyek(id);
        });

        // Edit button handler (untuk leader)
        $('.btn-action-detail-progres').off('click').on('click', function() {
            const id = $(this).data('id');
            loadProgresProyekDetail(id);
        });
        
        // ===== ✨ NEW: View button handler (untuk member) =====
        $('.btn-action-view-progres').off('click').on('click', function() {
            const id = $(this).data('id');
            loadProgresProyekDetailForView(id); // Load dalam mode read-only
        });
    }


    function loadProgresProyekDetailForView(id) {
        console.log('Loading progres detail for view mode, ID:', id);
        
        // Clear previous errors
        hideEditFormError();
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        
        // Reset sub progres data
        subProgresList = [];
        updateSubProgresTable();
        updateTotalPercentage();
        
        // Show loading state
        setModalToLoadingState();
        
        $.ajax({
            url: `/profesional/proyek/progres-proyek/${id}`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Load progres response for view:', response);
                
                if (response.success) {
                    const progres = response.data;
                    
                    // Update modal title untuk view mode
                    $('#modalEditProgresLabel').text('Detail Progres Proyek');
                    
                    // Populate form
                    populateEditForm(progres);
                    
                    // Set form to read-only mode
                    setFormToReadOnlyMode();
                    
                    // Load team members for display (but disable selects)
                    loadTeamMembersForEdit(function() {
                        setEditFormAssignedValue(progres);
                        // Disable all assignment selects
                        $('#edit_leader_assign_id, #edit_dosen_assign_id, #edit_profesional_assign_id, #edit_mahasiswa_assign_id')
                            .prop('disabled', true);
                    });
                    
                    // Load sub progres in read-only mode
                    loadSubProgresDataForView(id);
                    
                    // Hide save button dan show close button only
                    $('#btnUpdateProgres').hide();
                    $('.btn-tutup').text('Tutup');
                    
                    console.log('Form set to view mode successfully');
                } else {
                    showEditFormError(response.message || 'Gagal memuat data progres');
                    console.error('Server returned error:', response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading progress detail for view:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                let errorMessage = 'Terjadi kesalahan saat memuat data';
                
                if (xhr.status === 404) {
                    errorMessage = 'Data progres tidak ditemukan';
                } else if (xhr.status === 500) {
                    errorMessage = 'Terjadi kesalahan server. Silakan coba lagi.';
                } else if (xhr.status === 0) {
                    errorMessage = 'Koneksi bermasalah. Periksa jaringan internet Anda.';
                }
                
                showEditFormError(errorMessage);
            }
        });
    }

    function populateEditForm(progres) {
        // Remove loading state
        $('#modal-loading').remove();
        
        // Set form values
        $('#edit_progres_id').val(progres.progres_proyek_id);
        $('#edit_nama_progres').val(progres.nama_progres);
        $('#edit_status_progres').val(progres.status_progres);
        $('#edit_persentase_progres').val(progres.persentase_progres);
        $('#edit_deskripsi_progres').val(progres.deskripsi_progres);
        $('#edit_tanggal_mulai_progres').val(progres.tanggal_mulai_progres);
        $('#edit_tanggal_selesai_progres').val(progres.tanggal_selesai_progres);
        
        // Set assignment data
        $('#edit_assigned_to').val(progres.assigned_to || '');
        $('#edit_assigned_type_hidden').val(progres.assigned_type || '');
        $('#edit_assigned_type').val(progres.assigned_type || '').trigger('change');
        $('#edit_status_progres').trigger('change');
    }

    function setModalToLoadingState() {
        
        // Disable form
        $('#formEditProgres input, #formEditProgres select, #formEditProgres textarea').prop('disabled', true);
    }

    function setFormToReadOnlyMode() {
        // Make all form elements read-only
        $('#formEditProgres input').prop('readonly', true);
        $('#formEditProgres select').prop('disabled', true);
        $('#formEditProgres textarea').prop('readonly', true);
        
        // Add read-only styling
        $('#formEditProgres input, #formEditProgres textarea').addClass('form-control-plaintext bg-light');
        $('#formEditProgres select').addClass('bg-light');
        
        // Disable sub progres management buttons
        $('#btnTambahSubProgres').prop('disabled', true).hide();
        
        // Add read-only badge
        // if (!$('#readonly-badge').length) {
        //     $('.modal-header').append(`
        //         <span id="readonly-badge" class="badge bg-info ms-2">
        //             <i class="bi bi-eye"></i> Mode Lihat
        //         </span>
        //     `);
        // }
    }

    function loadSubProgresDataForView(progresId) {
        $.ajax({
            url: `/profesional/proyek/progres-proyek/${progresId}/sub-progres`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    subProgresList = response.data.map(item => ({
                        ...item,
                        temp_id: item.sub_progres_proyek_id
                    }));
                    updateSubProgresTableForView(); // Use view version
                    updateTotalPercentage();
                }
            },
            error: function(xhr) {
                console.error('Error loading sub progres for view:', xhr.responseText);
            }
        });
    }

    // function updateSubProgresTableForView() {
    //     const tbody = $('#subProgresTableBody');
    //     tbody.empty();
        
    //     if (subProgresList.length === 0) {
    //         tbody.append(`
    //             <tr id="emptySubProgresRow">
    //                 <td colspan="3" class="text-center text-muted">
    //                     Belum ada detail pekerjaan.
    //                 </td>
    //             </tr>
    //         `);
    //     } else {
    //         subProgresList.forEach((subProgres, index) => {
    //             const row = `
    //                 <tr data-index="${index}">
    //                     <td>${subProgres.nama_sub_progres}</td>
    //                     <td>${subProgres.persentase_sub_progres}%</td>
    //                     <td>${subProgres.deskripsi_sub_progres || '-'}</td>
    //                     <td>
    //                         <div class="d-flex justify-content-start align-items-center">
    //                             <svg width="15" height="15" viewBox="0 0 26 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    //                                 <path d="M21.0571 10.9056C21.4729 11.3872 21.6808 11.628 21.6808 12C21.6808 12.372 21.4729 12.6128 21.0571 13.0944C19.5628 14.8252 16.307 18 12.5313 18C8.7555 18 5.49977 14.8252 4.00541 13.0944C3.58961 12.6128 3.38171 12.372 3.38171 12C3.38171 11.628 3.58961 11.3872 4.00541 10.9056C5.49977 9.17485 8.7555 6 12.5313 6C16.307 6 19.5628 9.17485 21.0571 10.9056Z" fill="#3C21F7"/>
    //                                 <path d="M15.6641 12C15.6641 13.6569 14.2615 15 12.5313 15C10.801 15 9.39844 13.6569 9.39844 12C9.39844 10.3431 10.801 9 12.5313 9C14.2615 9 15.6641 10.3431 15.6641 12Z" fill="white"/>
    //                             </svg>
    //                         </div>
    //                     </td>
    //                 </tr>
    //             `;
    //             tbody.append(row);
    //         });
    //     }
    // }

    function updateSubProgresTableForView() {
        const tbody = $('#subProgresTableBody');
        tbody.empty();
        
        if (subProgresList.length === 0) {
            tbody.append(`
                <tr id="emptySubProgresRow">
                    <td colspan="4" class="text-center text-muted">
                        Belum ada detail pekerjaan.
                    </td>
                </tr>
            `);
        } else {
            subProgresList.forEach((subProgres, index) => {
                const row = `
                    <tr data-index="${index}">
                        <td>${subProgres.nama_sub_progres}</td>
                        <td>${subProgres.persentase_sub_progres}%</td>
                        <td>${subProgres.deskripsi_sub_progres || '-'}</td>
                        <td>
                            <div class="d-flex justify-content-start align-items-center">
                                <button type="button" class="btn btn-edit-sub-progres" data-index="${index}">
                                    <svg width="15" height="15" viewBox="0 0 26 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M21.0571 10.9056C21.4729 11.3872 21.6808 11.628 21.6808 12C21.6808 12.372 21.4729 12.6128 21.0571 13.0944C19.5628 14.8252 16.307 18 12.5313 18C8.7555 18 5.49977 14.8252 4.00541 13.0944C3.58961 12.6128 3.38171 12.372 3.38171 12C3.38171 11.628 3.58961 11.3872 4.00541 10.9056C5.49977 9.17485 8.7555 6 12.5313 6C16.307 6 19.5628 9.17485 21.0571 10.9056Z" fill="#3C21F7"/>
                                        <path d="M15.6641 12C15.6641 13.6569 14.2615 15 12.5313 15C10.801 15 9.39844 13.6569 9.39844 12C9.39844 10.3431 10.801 9 12.5313 9C14.2615 9 15.6641 10.3431 15.6641 12Z" fill="white"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
            
            // Attach event handlers
            $('.btn-edit-sub-progres').on('click', function() {
                const index = parseInt($(this).data('index'));
                editSubProgres(index);
            });
            
        }
    }


    function confirmDeleteProgresProyek(progresProyekId) {
        swal.confirmationDelete('Apakah Anda yakin ingin menghapus progres ini beserta sub progresnya?').then((result) => {
            if (result.isConfirmed) {
                deleteProgresProyek(progresProyekId);
            }
        });
    }
    
    function deleteProgresProyek(progresProyekId) {
        $.ajax({
            url: `/profesional/proyek/progres-proyek/delete/${progresProyekId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    swal.successMessage(response.message);
                    loadDataProgresProyek(currentPageProgresProyek);
                } else {
                    swal.errorMessage(response.message || 'Gagal menghapus progres proyek');
                }
            },
            error: function(xhr) {
                console.error("Error deleting progres proyek:", xhr.responseText);
                swal.errorMessage('Terjadi kesalahan saat menghapus progres proyek');
            }
        });
    }

    // =================== TEAM MEMBERS & ASSIGNMENT ===================

    function initializeSelect2() {
        if (typeof $.fn.select2 !== 'undefined') {
            try {
                $('.select2-assign-leader').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalTambahProgresFromProf'),
                    placeholder: 'Pilih Project Leader',
                    width: '100%'
                });
                
                $('.select2-assign-dosen').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalTambahProgresFromProf'),
                    placeholder: 'Pilih Dosen',
                    width: '100%'
                });
                
                $('.select2-assign-profesional').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalTambahProgresFromProf'),
                    placeholder: 'Pilih Profesional',
                    width: '100%'
                });
                
                $('.select2-assign-mahasiswa').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalTambahProgresFromProf'),
                    placeholder: 'Pilih Mahasiswa',
                    width: '100%'
                });
            } catch (e) {
                console.error('Error initializing Select2:', e);
            }
        }
    }

    $('#modalTambahProgresFromProf').on('shown.bs.modal', function () {
        setDefaultFormValues();
        loadTeamMembers(proyekId);
    });

    function setDefaultFormValues() {
        $('#status_progres').val('To Do').trigger('change');
        $('#persentase_progres').val('0');
        
        $('#nama_progres').val('');
        $('#deskripsi_progres').val('');
        $('#assigned_type').val('').trigger('change');
        $('#assigned_to').val('');
        $('#assigned_type_hidden').val('');
        $('#tanggal_mulai_progres').val('');
        $('#tanggal_selesai_progres').val('');
        
        $('#leader_section, #dosen_section, #profesional_section, #mahasiswa_section').addClass('d-none');
        
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('#form_progres_error').addClass('d-none');
    }

    $('#assigned_type').on('change', function() {
        $('#leader_section, #dosen_section, #profesional_section, #mahasiswa_section').addClass('d-none');
        
        const selectedType = $(this).val();
        
        if (selectedType === 'leader') {
            $('#leader_section').removeClass('d-none');
        } else if (selectedType === 'dosen') {
            $('#dosen_section').removeClass('d-none');
        } else if (selectedType === 'profesional') {
            $('#profesional_section').removeClass('d-none');
        } else if (selectedType === 'mahasiswa') {
            $('#mahasiswa_section').removeClass('d-none');
        }

        $('#assigned_to').val('');
        $('#assigned_type_hidden').val(selectedType);
    });

    // Assignment change handlers
    $('#leader_assign_id').on('change', function() {
        $('#assigned_to').val($(this).val());
    });

    $('#dosen_assign_id').on('change', function() {
        $('#assigned_to').val($(this).val());
    });

    $('#profesional_assign_id').on('change', function() {
        $('#assigned_to').val($(this).val());
    });

    $('#mahasiswa_assign_id').on('change', function() {
        $('#assigned_to').val($(this).val());
    });

    // Edit assignment handlers
    $('#edit_assigned_type').on('change', function() {
        $('#edit_leader_section, #edit_dosen_section, #edit_profesional_section, #edit_mahasiswa_section').addClass('d-none');
        
        const selectedType = $(this).val();
        
        if (selectedType === 'leader') {
            $('#edit_leader_section').removeClass('d-none');
        } else if (selectedType === 'dosen') {
            $('#edit_dosen_section').removeClass('d-none');
        } else if (selectedType === 'profesional') {
            $('#edit_profesional_section').removeClass('d-none');
        } else if (selectedType === 'mahasiswa') {
            $('#edit_mahasiswa_section').removeClass('d-none');
        }
        
        $('#edit_assigned_to').val('');
        $('#edit_assigned_type_hidden').val(selectedType);
    });

    $('#edit_leader_assign_id').on('change', function() {
        $('#edit_assigned_to').val($(this).val());
    });

    $('#edit_dosen_assign_id').on('change', function() {
        $('#edit_assigned_to').val($(this).val());
    });

    $('#edit_profesional_assign_id').on('change', function() {
        $('#edit_assigned_to').val($(this).val());
    });

    $('#edit_mahasiswa_assign_id').on('change', function() {
        $('#edit_assigned_to').val($(this).val());
    });

    function loadTeamMembersForEdit(callback) {
        const proyekId = $('#proyek_id').val();
        
        if (!proyekId) {
            console.error('Project ID not found');
            return;
        }
        
        $('#edit_leader_assign_id, #edit_dosen_assign_id, #edit_profesional_assign_id, #edit_mahasiswa_assign_id').html('<option value="">Loading...</option>');
        
        $.ajax({
            url: `/profesional/proyek/${proyekId}/team-members`,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    
                    if (!proyekData && response.proyek) {
                        proyekData = response.proyek;
                    }
                    
                    // Reset selects
                    $('#edit_leader_assign_id').empty().append('<option value="">Pilih Project Leader</option>');
                    $('#edit_dosen_assign_id').empty().append('<option value="">Pilih Dosen</option>');
                    $('#edit_profesional_assign_id').empty().append('<option value="">Pilih Profesional</option>');
                    $('#edit_mahasiswa_assign_id').empty().append('<option value="">Pilih Mahasiswa</option>');
                    
                    // Populate options
                    if (data.leader) {
                        $('#edit_leader_assign_id').append(`<option value="${data.leader.project_leader_id}">${data.leader.nama}</option>`);
                    }
                    
                    if (data.dosen && data.dosen.length > 0) {
                        data.dosen.forEach(dosen => {
                            $('#edit_dosen_assign_id').append(`<option value="${dosen.project_member_dosen_id}">${dosen.nama_dosen}</option>`);
                        });
                    } else {
                        $('#edit_dosen_assign_id').append('<option value="" disabled>Tidak ada dosen</option>');
                    }
                    
                    if (data.profesional && data.profesional.length > 0) {
                        data.profesional.forEach(profesional => {
                            $('#edit_profesional_assign_id').append(`<option value="${profesional.project_member_profesional_id}">${profesional.nama_profesional}</option>`);
                        });
                    } else {
                        $('#edit_profesional_assign_id').append('<option value="" disabled>Tidak ada profesional</option>');
                    }
                    
                    if (data.mahasiswa && data.mahasiswa.length > 0) {
                        data.mahasiswa.forEach(mahasiswa => {
                            $('#edit_mahasiswa_assign_id').append(`<option value="${mahasiswa.project_member_mahasiswa_id}">${mahasiswa.nama_mahasiswa}</option>`);
                        });
                    } else {
                        $('#edit_mahasiswa_assign_id').append('<option value="" disabled>Tidak ada mahasiswa</option>');
                    }
                    
                    initializeEditSelect2();
                    
                    if (typeof callback === 'function') {
                        callback();
                    }
                } else {
                    console.error('Failed to get team data for edit form:', response.message);
                    $('#edit_leader_assign_id, #edit_dosen_assign_id, #edit_profesional_assign_id, #edit_mahasiswa_assign_id').html('<option value="">Error loading data</option>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching team members for edit form:', error);
                $('#edit_leader_assign_id, #edit_dosen_assign_id, #edit_profesional_assign_id, #edit_mahasiswa_assign_id').html('<option value="">Error loading data</option>');
            }
        });
    }

    function initializeEditSelect2() {
        if (typeof $.fn.select2 !== 'undefined') {
            try {
                $('.select2-edit-leader').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalEditProgres'),
                    placeholder: 'Pilih Project Leader',
                    width: '100%'
                });
                
                $('.select2-edit-dosen').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalEditProgres'),
                    placeholder: 'Pilih Dosen',
                    width: '100%'
                });
                
                $('.select2-edit-profesional').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalEditProgres'),
                    placeholder: 'Pilih Profesional',
                    width: '100%'
                });
                
                $('.select2-edit-mahasiswa').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalEditProgres'),
                    placeholder: 'Pilih Mahasiswa',
                    width: '100%'
                });
            } catch (e) {
                console.error('Error initializing Edit form Select2:', e);
            }
        }
    }

    function loadTeamMembers(proyekId) {
        if (!proyekId) {
            console.error('Project ID not found');
            return;
        }

        $('#leader_assign_id, #dosen_assign_id, #profesional_assign_id, #mahasiswa_assign_id').html('<option value="">Loading...</option>');
        
        $.ajax({
            url: `/profesional/proyek/${proyekId}/team-members`,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    
                    if (response.proyek) {
                        proyekData = response.proyek;
                    }
                    
                    // Reset selects
                    $('#leader_assign_id').empty().append('<option value="">Pilih Project Leader</option>');
                    $('#dosen_assign_id').empty().append('<option value="">Pilih Dosen</option>');
                    $('#profesional_assign_id').empty().append('<option value="">Pilih Profesional</option>');
                    $('#mahasiswa_assign_id').empty().append('<option value="">Pilih Mahasiswa</option>');
                    
                    // Populate options
                    if (data.leader) {
                        $('#leader_assign_id').append(`<option value="${data.leader.project_leader_id}">${data.leader.nama}</option>`);
                    }
                    
                    if (data.dosen && data.dosen.length > 0) {
                        data.dosen.forEach(dosen => {
                            $('#dosen_assign_id').append(`<option value="${dosen.project_member_dosen_id}">${dosen.nama_dosen}</option>`);
                        });
                    } else {
                        $('#dosen_assign_id').append('<option value="" disabled>Tidak ada dosen</option>');
                    }
                    
                    if (data.profesional && data.profesional.length > 0) {
                        data.profesional.forEach(profesional => {
                            $('#profesional_assign_id').append(`<option value="${profesional.project_member_profesional_id}">${profesional.nama_profesional}</option>`);
                        });
                    } else {
                        $('#profesional_assign_id').append('<option value="" disabled>Tidak ada profesional</option>');
                    }
                    
                    if (data.mahasiswa && data.mahasiswa.length > 0) {
                        data.mahasiswa.forEach(mahasiswa => {
                            $('#mahasiswa_assign_id').append(`<option value="${mahasiswa.project_member_mahasiswa_id}">${mahasiswa.nama_mahasiswa}</option>`);
                        });
                    } else {
                        $('#mahasiswa_assign_id').append('<option value="" disabled>Tidak ada mahasiswa</option>');
                    }
                    
                    // Reinitialize Select2
                    try {
                        if (typeof $.fn.select2 !== 'undefined') {
                            $('.select2-assign-leader, .select2-assign-dosen, .select2-assign-profesional, .select2-assign-mahasiswa').select2('destroy');
                        }
                    } catch (e) {
                        console.log('Note: Could not destroy Select2 instances:', e);
                    }

                    setTimeout(function() {
                        initializeSelect2();
                    }, 100); 
                } else {
                    console.error('Failed to get team data:', response.message);
                    $('#leader_assign_id, #dosen_assign_id, #profesional_assign_id, #mahasiswa_assign_id').html('<option value="">Error loading data</option>');
                }
            },
            error: function(error) {
                console.error('Error fetching team members:', error);
                $('#leader_assign_id, #dosen_assign_id, #profesional_assign_id, #mahasiswa_assign_id').html('<option value="">Error loading data</option>');
            }
        });
    }

    // =================== FORM RESET & CLEANUP ===================

    function resetProgresProyekForm() {
        $("#nama_progres").val('');
        $("#status_progres").val('To Do').trigger('change');
        $("#persentase_progres").val('0');
        $("#assigned_type").val('').trigger('change');
        $("#deskripsi_progres").val('');
        resetFormErrors();
    }

    function resetFormErrors() {
        $(".is-invalid").removeClass("is-invalid");
        $(".invalid-feedback").empty(); 
        $("#form_progres_error").addClass('d-none').empty(); 
    }

    function resetFormProgresCompletely() {
        $('#nama_progres').val('');
        $('#status_progres').val('To Do').trigger('change');
        $('#persentase_progres').val('0');
        $('#deskripsi_progres').val('');
        $('#assigned_type').val('').trigger('change');
        $('#assigned_to').val('');
        $('#assigned_type_hidden').val('');
        $('#tanggal_mulai_progres').val('');
        $('#tanggal_selesai_progres').val('');
        
        $('#leader_section, #dosen_section, #profesional_section, #mahasiswa_section').addClass('d-none');
        $('#tanggal_mulai_progres_section, #tanggal_selesai_progres_section').addClass('d-none');
        
        // Reset Select2
        try {
            if (typeof $.fn.select2 !== 'undefined') {
                $('#leader_assign_id, #dosen_assign_id, #profesional_assign_id, #mahasiswa_assign_id').each(function() {
                    $(this).val(null).trigger('change');
                    $(this).prop('selectedIndex', 0);
                });
            }
        } catch (e) {
            console.log('Could not reset Select2:', e);
            $('#leader_assign_id, #dosen_assign_id, #profesional_assign_id, #mahasiswa_assign_id').val('');
        }
        
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('#form_progres_error').addClass('d-none');
    }

    // Modal cleanup
    $('#modalEditProgres').on('hidden.bs.modal', function() {
        hideEditFormError();
        $('#formEditProgres')[0].reset();
        $('.invalid-feedback').text('');
        $('#edit_form_error').addClass('d-none').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('.status-suggestion').remove();
        
        // Reset modal to edit state (remove read-only styling)
        resetModalToEditState();
        
        // Reset sub progres
        subProgresList = [];
        updateSubProgresTable();
        updateTotalPercentage();
        hideSubProgresForm();
        
        // Hide sections
        $('#edit_leader_section, #edit_dosen_section, #edit_profesional_section, #edit_mahasiswa_section').addClass('d-none');
        $('#edit_tanggal_mulai_progres_section, #edit_tanggal_selesai_progres_section').addClass('d-none');
        
        // Reset Select2
        if (typeof $.fn.select2 !== 'undefined') {
            try {
                $('#edit_leader_assign_id, #edit_dosen_assign_id, #edit_profesional_assign_id, #edit_mahasiswa_assign_id')
                    .val(null).trigger('change');
            } catch (e) {
                console.log('Note: Could not reset Select2 instances in edit form:', e);
            }
        }
        
        // Remove any loading states
        $('#modal-loading').remove();
        
        // Remove read-only badge
        $('#readonly-badge').remove();
        
        // Reset form enabled state
        $('#formEditProgres input, #formEditProgres select, #formEditProgres textarea').prop('disabled', false);
        
        console.log('Modal cleanup completed');
    });


    $('#modalTambahProgresFromProf').on('hidden.bs.modal', function () {
        $('#formTambahDataProgres')[0].reset();
        $('#status_progres').val('To Do').trigger('change');
        $('#persentase_progres').val('0');
        
        resetFormProgresCompletely();
        progressList = [];
        $('#progresJsonData').val('[]');
        $('#isSingleProgres').val('1');
        updateProgressTable();
    });


});