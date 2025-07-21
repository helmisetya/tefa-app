// File: resources/js/profesional/my_progres_proyek.js
import swal from '../components';

document.addEventListener('DOMContentLoaded', function () {
    const proyekId = document.getElementById('my_proyek_id').value;
    
    // Set default values saat halaman dimuat
    $(document).ready(function() {
        $('#my_status_progres').val('To Do');
        $('#my_persentase_progres').val('0');
        $('#my_status_progres').trigger('change');

        // Sub progres handlers for edit modal
        $('#btnTambahMySubProgres').on('click', function() {
            showMySubProgresForm();
        });

        $('#btnSimpanMySubProgres').on('click', function() {
            saveMySubProgres();
        });

        $('#btnBatalMySubProgres').on('click', function() {
            hideMySubProgresForm();
        });
        
        $('#my_persentase_sub_progres').on('input', function() {
            validateMySubProgresPercentage();
        });
    });
    
    let myProgressList = [];
    let currentPageMyProgres = 1;
    let perPageMyProgres = 5;
    let proyekData = null;
    
    let mySubProgresList = [];
    let isEditingMySubProgres = false;
    let editingMySubProgresIndex = -1;
    
    loadMyProgresProyek(1);

    if (window.location.hash === '#my-progres-proyek-section') {
        setTimeout(function() {
            scrollToMyProgresSection();
        }, 300); 
    }

    // =================== SUB PROGRES MANAGEMENT FOR EDIT ===================
    
    function showMySubProgresForm(subProgres = null) {
        $('#formMySubProgresContainer').removeClass('d-none');
        $('#btnTambahMySubProgres').prop('disabled', true);
        
        if (subProgres) {
            isEditingMySubProgres = true;
            $('#my_nama_sub_progres').val(subProgres.nama_sub_progres);
            $('#my_persentase_sub_progres').val(subProgres.persentase_sub_progres);
            $('#my_deskripsi_sub_progres').val(subProgres.deskripsi_sub_progres || '');
        } else {
            isEditingMySubProgres = false;
            editingMySubProgresIndex = -1;
            clearMySubProgresForm();
        }
        
        $('#my_nama_sub_progres').focus();
    }

    function hideMySubProgresForm() {
        $('#formMySubProgresContainer').addClass('d-none');
        $('#btnTambahMySubProgres').prop('disabled', false);
        clearMySubProgresForm();
        clearMySubProgresErrors();
        isEditingMySubProgres = false;
        editingMySubProgresIndex = -1;
    }

    function clearMySubProgresForm() {
        $('#my_nama_sub_progres').val('');
        $('#my_persentase_sub_progres').val('');
        $('#my_deskripsi_sub_progres').val('');
    }

    function clearMySubProgresErrors() {
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
    }

    function validateMySubProgresPercentage() {
        const currentPercentage = parseInt($('#my_persentase_sub_progres').val()) || 0;
        const currentTotal = calculateMyTotalPercentage();
        const maxAllowed = isEditingMySubProgres ? 
            100 - currentTotal + parseInt(mySubProgresList[editingMySubProgresIndex].persentase_sub_progres) : 
            100 - currentTotal;
        
        if (currentPercentage > maxAllowed) {
            $('#my_persentase_sub_progres').addClass('is-invalid');
            $('#my_persentase_sub_progres_error').text(`Maksimal ${maxAllowed}% (sisa dari total 100%)`);
            return false;
        } else {
            $('#my_persentase_sub_progres').removeClass('is-invalid');
            $('#my_persentase_sub_progres_error').text('');
            return true;
        }
    }

    function saveMySubProgres() {
        clearMySubProgresErrors();
        
        const nama = $('#my_nama_sub_progres').val().trim();
        const persentase = parseInt($('#my_persentase_sub_progres').val()) || 0;
        const deskripsi = $('#my_deskripsi_sub_progres').val().trim();
        
        let isValid = true;
        
        // Validasi nama
        if (!nama) {
            $('#my_nama_sub_progres').addClass('is-invalid');
            $('#my_nama_sub_progres_error').text('Nama sub progres harus diisi');
            isValid = false;
        }
        
        // Validasi persentase
        if (persentase < 0) {
            $('#my_persentase_sub_progres').addClass('is-invalid');
            $('#my_persentase_sub_progres_error').text('Persentase tidak boleh negatif');
            isValid = false;
        } else if (persentase > 100) {
            $('#my_persentase_sub_progres').addClass('is-invalid');
            $('#my_persentase_sub_progres_error').text('Persentase tidak boleh lebih dari 100%');
            isValid = false;
        } else if (!validateMySubProgresPercentage()) {
            isValid = false;
        }
        
        if (!isValid) {
            return;
        }
        
        const subProgresData = {
            nama_sub_progres: nama,
            persentase_sub_progres: persentase,
            deskripsi_sub_progres: deskripsi,
            temp_id: isEditingMySubProgres ? mySubProgresList[editingMySubProgresIndex].temp_id : generateTempId()
        };
        
        if (isEditingMySubProgres && editingMySubProgresIndex >= 0) {
            mySubProgresList[editingMySubProgresIndex] = {
                ...mySubProgresList[editingMySubProgresIndex],
                ...subProgresData
            };
        } else {
            mySubProgresList.push(subProgresData);
        }
        
        updateMySubProgresTable();
        updateMyTotalPercentage();
        hideMySubProgresForm();
        
        // Auto-update status if needed
        handleMySubProgresStatusUpdate();
    }

    function generateTempId() {
        return 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    function updateMySubProgresTable() {
        const tbody = $('#mySubProgresTableBody');
        tbody.empty();
        
        if (mySubProgresList.length === 0) {
            tbody.append(`
                <tr id="emptyMySubProgresRow">
                    <td colspan="4" class="text-center text-muted">
                        Belum ada detail pekerjaan.
                    </td>
                </tr>
            `);
        } else {
            mySubProgresList.forEach((subProgres, index) => {
                const row = `
                    <tr data-index="${index}">
                        <td>${subProgres.nama_sub_progres}</td>
                        <td>${subProgres.persentase_sub_progres}%</td>
                        <td>${subProgres.deskripsi_sub_progres || '-'}</td>
                        <td>
                            <div class="d-flex justify-content-start align-items-center">
                                <button type="button" class="btn btn-edit-my-sub-progres" data-index="${index}">
                                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M13.586 3.586C14.367 2.805 15.633 2.805 16.414 3.586L16.414 3.586C17.195 4.367 17.195 5.633 16.414 6.414L15.621 7.207L12.793 4.379L13.586 3.586Z" fill="#3C21F7"/>
                                        <path d="M11.379 5.793L3 14.172V17H5.828L14.207 8.621L11.379 5.793Z" fill="#3C21F7"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn btn-delete-my-sub-progres" data-index="${index}">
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
            $('.btn-edit-my-sub-progres').on('click', function() {
                const index = parseInt($(this).data('index'));
                editMySubProgres(index);
            });
            
            $('.btn-delete-my-sub-progres').on('click', function() {
                const index = parseInt($(this).data('index'));
                deleteMySubProgres(index);
            });
        }
    }

    function editMySubProgres(index) {
        if (index >= 0 && index < mySubProgresList.length) {
            editingMySubProgresIndex = index;
            showMySubProgresForm(mySubProgresList[index]);
        }
    }

    function deleteMySubProgres(index) {
        if (index >= 0 && index < mySubProgresList.length) {
            const subProgres = mySubProgresList[index];
            
            if (confirm(`Apakah Anda yakin ingin menghapus sub progres "${subProgres.nama_sub_progres}"?`)) {
                // Store info before deletion
                const willBeEmpty = mySubProgresList.length === 1;
                const currentStatus = $('#my_edit_status_progres').val();
                
                console.log(`Deleting sub progres. Will be empty: ${willBeEmpty}, Current status: ${currentStatus}`);
                
                // Remove from array
                mySubProgresList.splice(index, 1);
                
                // Update table and percentage
                updateMySubProgresTable();
                updateMyTotalPercentage();
                
                // Handle status updates after deletion
                handleMySubProgresStatusUpdate();
                
                // Special handling when all sub progres are deleted
                if (willBeEmpty) {
                    console.log('All sub progres deleted, handling status suggestions...');
                    
                    // Auto-suggest status change if current status doesn't make sense
                    if (currentStatus === 'Done') {
                        showMyStatusSuggestion('In Progress', 'Semua detail pekerjaan telah dihapus. Disarankan mengubah status dari "Done".');
                    } else if (currentStatus === 'In Progress') {
                        const currentPercentage = parseInt($('#my_edit_persentase_progres').val()) || 0;
                        if (currentPercentage === 0) {
                            showMyStatusSuggestion('To Do', 'Tidak ada detail pekerjaan dan persentase 0%. Disarankan status "To Do".');
                        }
                    }
                }
            }
        }
    }

    function calculateMyTotalPercentage() {
        return mySubProgresList.reduce((total, subProgres) => {
            return total + parseInt(subProgres.persentase_sub_progres);
        }, 0);
    }

    function updateMyTotalPercentage() {
        const total = calculateMyTotalPercentage();
        $('#myTotalPersentaseSubProgres').text(total);
        
        // Update main percentage field based on sub progres (READ-ONLY for my progres)
        const editPercentageField = $('#my_edit_persentase_progres');
        
        if (mySubProgresList.length > 0) {
            // Set auto value and make it read-only
            editPercentageField.val(total).prop('readonly', true).addClass('bg-light text-muted');
        } else {
            // FIXED: Reset percentage when no sub progres exists
            const currentStatus = $('#my_edit_status_progres').val();
            
            // Reset percentage based on status when no sub progres
            let resetValue = 0;
            switch(currentStatus) {
                case 'To Do':
                    resetValue = 0;
                    break;
                case 'In Progress':
                    // Keep current value or reset to 0 if it was 100
                    const currentValue = parseInt(editPercentageField.val()) || 0;
                    resetValue = currentValue === 100 ? 0 : currentValue;
                    break;
                case 'Done':
                    resetValue = 100;
                    break;
                default:
                    resetValue = 0;
            }
            
            editPercentageField.val(resetValue).prop('readonly', true).addClass('bg-light text-muted');
            $('#my-persentase-auto-indicator').remove();
            
            console.log(`Reset percentage to ${resetValue}% after removing all sub progres (status: ${currentStatus})`);
        }
        
        // Alert messages
        const alertContainer = $('#myAlertTotalPersentase');
        const alertText = $('#myAlertTotalPersentaseText');
        
        if (total > 100) {
            alertContainer.removeClass('d-none alert-warning alert-success').addClass('alert-danger');
            alertText.text(`Total persentase (${total}%) melebihi 100%. Kurangi persentase beberapa sub progres.`);
        } else if (total < 100 && mySubProgresList.length > 0) {
            alertContainer.removeClass('d-none alert-danger alert-success').addClass('alert-warning');
            alertText.text(`Total persentase (${total}%) belum mencapai 100%. Tambah sub progres atau tingkatkan persentase yang ada.`);
        } else if (total === 100) {
            alertContainer.removeClass('d-none alert-danger alert-warning').addClass('alert-success');
            alertText.text(`Total persentase mencapai 100%.`);
        } else {
            alertContainer.addClass('d-none');
        }
    }


    function handleMySubProgresStatusUpdate() {
        const total = calculateMyTotalPercentage();
        const currentStatus = $('#my_edit_status_progres').val();
        
        // Auto-suggest status changes based on sub progres
        if (mySubProgresList.length > 0) {
            if (total === 0 && currentStatus !== 'To Do') {
                showMyStatusSuggestion('To Do', 'Semua sub progres 0%, disarankan status "To Do"');
            } else if (total > 0 && total < 100 && currentStatus !== 'In Progress') {
                showMyStatusSuggestion('In Progress', `Total progres ${total}%, disarankan status "In Progress"`);
            } else if (total === 100 && currentStatus !== 'Done') {
                showMyStatusSuggestion('Done', `Total progres 100%, disarankan status "Done"`);
            }
        } else {
            // No sub progres - suggest based on current percentage and status
            const currentPercentage = parseInt($('#my_edit_persentase_progres').val()) || 0;
            
            if (currentPercentage === 0 && currentStatus !== 'To Do') {
                showMyStatusSuggestion('To Do', 'Tidak ada detail pekerjaan dan persentase 0%. Disarankan status "To Do".');
            } else if (currentPercentage === 100 && currentStatus !== 'Done') {
                showMyStatusSuggestion('Done', 'Persentase 100%. Disarankan status "Done".');
            } else if (currentPercentage > 0 && currentPercentage < 100 && currentStatus !== 'In Progress') {
                showMyStatusSuggestion('In Progress', `Persentase ${currentPercentage}%. Disarankan status "In Progress".`);
            }
        }
    }

    function showMyStatusSuggestion(suggestedStatus, message) {
        // Remove existing suggestion
        $('.my-status-suggestion').remove();
        
        const suggestion = `
            <div class="alert alert-info my-status-suggestion mt-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span>💡 ${message}</span>
                    <button type="button" class="btn btn-sm btn-primary apply-my-status-suggestion" data-status="${suggestedStatus}">
                        Terapkan
                    </button>
                </div>
            </div>
        `;
        
        $('#my_edit_status_progres').closest('.mb-3').append(suggestion);
        
        $('.apply-my-status-suggestion').on('click', function() {
            const status = $(this).data('status');
            $('#my_edit_status_progres').val(status).trigger('change');
            $('.my-status-suggestion').remove();
        });
    }

    // =================== STATUS & DATE MANAGEMENT ===================

    function scrollToMyProgresSection() {
        const myProgresSection = $('#my-progres-proyek-section');
        if (myProgresSection.length) {
            $('html, body').animate({
                scrollTop: myProgresSection.offset().top - 80 
            }, 500);
        }
    }

    // Handle status change - Form Tambah
    $('#my_status_progres').on('change', function() {
        const selectedStatus = $(this).val();
        handleMyStatusChange(selectedStatus, 'my_');
        autoSetMyPercentageBasedOnStatus(selectedStatus, 'my_');
    });

    // Handle status change - Form Edit
    $('#my_edit_status_progres').on('change', function() {
        const selectedStatus = $(this).val();
        handleMyStatusChange(selectedStatus, 'my_edit_');
    });

    function autoSetMyPercentageBasedOnStatus(status, prefix) {
        const percentageField = $(`#${prefix}persentase_progres`);
        
        // For "My Progres", percentage is always read-only and auto-calculated
        percentageField.prop('readonly', true).addClass('bg-light text-muted');
        percentageField.removeClass('is-invalid');
        $(`#${prefix}persentase_progres_error`).text('');
        
        // Only auto-set if there are no sub progres
        if (mySubProgresList.length === 0) {
            switch(status) {
                case 'To Do':
                    percentageField.val('0');
                    console.log('Auto-set percentage to 0% for To Do status (no sub progres)');
                    break;
                case 'In Progress':
                    // Keep current value or set to 0 if no sub progres
                    if (percentageField.val() === '100') {
                        percentageField.val('0');
                        console.log('Auto-set percentage to 0% for In Progress status (was 100%, no sub progres)');
                    }
                    break;
                case 'Done':
                    percentageField.val('100');
                    console.log('Auto-set percentage to 100% for Done status (no sub progres)');
                    break;
            }
        } else {
            console.log('Percentage controlled by sub progres, not auto-setting based on status');
        }
    }

    function handleMyStatusChange(status, prefix) {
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

    function validateMyDates(tanggalMulai, tanggalSelesai, prefix = '') {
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

    function formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID');
    }

    // =================== DATA LOADING ===================

    $(document).on('click', '.my-pagination-link', function(e) {
        e.preventDefault();
        currentPageMyProgres = $(this).data('page');
        loadMyProgresProyek(currentPageMyProgres);
        
        $('html, body').animate({
            scrollTop: $('#tableMyProgresProyek').offset().top - 100
        }, 500);
    });

    $('#searchMyProgresForm').on('submit', function(e) {
        e.preventDefault();
        const searchValue = $('#searchMyProgres').val();
        
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('search_my', searchValue);
        currentUrl.hash = 'my-progres-proyek-section'; 
        
        window.history.pushState({}, '', currentUrl.toString());
        
        currentPageMyProgres = 1;
        loadMyProgresProyek(currentPageMyProgres);
        scrollToMyProgresSection();
    });

    function loadMyProgresProyek(page = 1) {
        const proyekId = $('input[name="proyek_id"]').val() || $('#my_proyek_id').val();
        const searchParam = $("#searchMyProgres").val() || '';
        
        $("#tableMyProgresProyek tbody").empty();
        
        $("#tableMyProgresProyek tbody").html(`
            <tr>
                <td colspan="8" class="text-center py-4">
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <p class="mt-2 text-muted small">Memuat data progres saya...</p>
                </td>
            </tr>
        `);
        
        $("#emptyMyProgresMessage").addClass("d-none");
        $("#myProgresPagination").html('');
        
        $.ajax({
            url: `/profesional/proyek/${proyekId}/my-progres-proyek`,
            type: 'GET',
            data: {
                search: searchParam,
                page: page, 
                per_page_my_progres: perPageMyProgres
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $("#tableMyProgresProyek tbody").empty();
                if (typeof response === 'string' && response.indexOf('<!DOCTYPE html>') >= 0) {
                    console.error("Received HTML response instead of JSON");
                    showMyEmptyMessage(searchParam);
                    return;
                }
                
                if (response.success && response.data) {
                    if (response.proyek) {
                        proyekData = response.proyek;
                    }
                    
                    if (Array.isArray(response.data) && response.data.length > 0) {
                        if (response.pagination) {
                            updateMyPaginationInfo(
                                response.pagination.current_page,
                                response.pagination.per_page_my_progres,
                                response.pagination.total
                            );
                            
                            if (response.pagination.html) {
                                $("#myProgresPagination").html(response.pagination.html);
                            }
                        }
                        renderMyProgresTable(response.data);
                    } else {
                        showMyEmptyMessage(searchParam);
                        updateMyPaginationInfo(1, perPageMyProgres, 0);
                    }
                } else {
                    showMyEmptyMessage(searchParam);
                    updateMyPaginationInfo(1, perPageMyProgres, 0);
                }
            },
            error: function(xhr) {
                console.error("Error loading my progres:", xhr.responseText);
                
                $("#tableMyProgresProyek tbody").html(`
                    <tr>
                        <td colspan="8" class="text-center text-danger py-4">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-3">
                                <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M15 9L9 15" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 9L15 15" stroke="#FF5757" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <p>Terjadi kesalahan saat memuat data progres saya</p>
                            <p class="small text-muted">Silakan coba lagi nanti</p>
                        </td>
                    </tr>
                `);
                $("#myProgresPagination").html('');
                updateMyPaginationInfo(1, perPageMyProgres, 0);
            }
        });
    }

    // =================== EDIT FUNCTIONALITY ===================

    function showMyEditFormError(message) {
        console.log('Showing my edit form error:', message);
        
        const existingAlert = $('#my_edit_form_error');
        if (existingAlert.length) {
            existingAlert
                .removeClass('d-none alert-success alert-warning')
                .addClass('alert-danger')
                .html(`<i class="bi bi-exclamation-triangle"></i> ${message}`)
                .show();
        } else {
            createMyEditFormError(message);
        }
        
        if (window.swal && typeof swal.infoMessage === 'function') {
            swal.infoMessage(message);
        }
        
        const errorElement = $('#my_edit_form_error');
        if (errorElement.length && errorElement.is(':visible')) {
            errorElement[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function createMyEditFormError(message) {
        $('.my-dynamic-error-alert').remove();
        
        const errorHtml = `
            <div class="alert alert-danger my-dynamic-error-alert" role="alert" style="margin-bottom: 1rem;">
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
        
        $('.modal-body', '#modalEditMyProgres').prepend(errorHtml);
    }

    function hideMyEditFormError() {
        $('#my_edit_form_error').addClass('d-none').empty();
        $('.my-dynamic-error-alert').remove();
    }

    function loadMyProgresDetail(id) {
        console.log('Loading my progres detail for ID:', id);
        
        hideMyEditFormError();
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        
        mySubProgresList = [];
        updateMySubProgresTable();
        updateMyTotalPercentage();
        
        $('#formEditMyProgres input, #formEditMyProgres select, #formEditMyProgres textarea').prop('disabled', true);
        
        $.ajax({
            url: `/profesional/proyek/my-progres-proyek/${id}`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Load my progres response:', response);
                
                $('#formEditMyProgres input, #formEditMyProgres select, #formEditMyProgres textarea').prop('disabled', false);
                
                if (response.success) {
                    hideMyEditFormError();
                    
                    const progres = response.data;
                    
                    $('#modalEditMyProgresLabel').text('Edit Progres Saya');
                    
                    populateMyEditForm(progres);
                    loadMySubProgresData(id);
                    
                    $('#btnUpdateMyProgres').show();
                    $('.btn-tutup-my').text('Batal');
                    
                    console.log('My progres form populated successfully for edit');
                } else {
                    showMyEditFormError(response.message || 'Gagal memuat data progres');
                    console.error('Server returned error:', response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading my progress detail:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                $('#formEditMyProgres input, #formEditMyProgres select, #formEditMyProgres textarea').prop('disabled', false);
                
                let errorMessage = 'Terjadi kesalahan saat memuat data';
                
                if (xhr.status === 404) {
                    errorMessage = 'Data progres tidak ditemukan';
                } else if (xhr.status === 500) {
                    errorMessage = 'Terjadi kesalahan server. Silakan coba lagi.';
                } else if (xhr.status === 0) {
                    errorMessage = 'Koneksi bermasalah. Periksa jaringan internet Anda.';
                }
                
                showMyEditFormError(errorMessage);
            }
        });
    }

    function populateMyEditForm(progres) {
        // Set form values - limited fields for "My Progres"
        $('#my_edit_progres_id').val(progres.progres_proyek_id);
        
        // READ-ONLY fields
        $('#my_edit_nama_progres').val(progres.nama_progres).prop('readonly', true).addClass('bg-light');
        $('#my_edit_persentase_progres').val(progres.persentase_progres).prop('readonly', true).addClass('bg-light');
        $('#my_edit_assignment_display').val(progres.assigned_name).prop('readonly', true).addClass('bg-light');
        
        // EDITABLE fields
        $('#my_edit_status_progres').val(progres.status_progres);
        $('#my_edit_deskripsi_progres').val(progres.deskripsi_progres);
        $('#my_edit_tanggal_mulai_progres').val(progres.tanggal_mulai_progres);
        $('#my_edit_tanggal_selesai_progres').val(progres.tanggal_selesai_progres);
        
        $('#my_edit_status_progres').trigger('change');
    }

    function loadMySubProgresData(progresId) {
        $.ajax({
            url: `/profesional/proyek/my-progres-proyek/${progresId}/sub-progres`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    mySubProgresList = response.data.map(item => ({
                        ...item,
                        temp_id: item.sub_progres_proyek_id
                    }));
                    updateMySubProgresTable();
                    updateMyTotalPercentage();
                }
            },
            error: function(xhr) {
                console.error('Error loading my sub progres:', xhr.responseText);
            }
        });
    }

    // =================== FORM SUBMISSIONS ===================

    // Form Edit Submit
    $('#formEditMyProgres').on('submit', function(e) {
        e.preventDefault();
        const form = this;
        
        if ($(form).data('submitting')) {
            return;
        }
        
        $(form).data('submitting', true);
        
        hideMyEditFormError();
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('.my-status-suggestion').remove();
        
        const status = $('#my_edit_status_progres').val();
        const tanggalMulai = $('#my_edit_tanggal_mulai_progres').val();
        const tanggalSelesai = $('#my_edit_tanggal_selesai_progres').val();
        
        let isValid = true;
        
        // Client-side validation for sub progres
        if (mySubProgresList.length > 0) {
            const totalSubProgres = calculateMyTotalPercentage();
            if (status === 'Done' && totalSubProgres !== 100) {
                showMyEditFormError(`Tidak dapat mengubah status ke 'Done'. Total pengerjaan progres adalah ${totalSubProgres}%. Pastikan semua sub progres sudah selesai.`);
                isValid = false;
            } else if (status === 'To Do' && totalSubProgres > 0) {
                showMyEditFormError(`Tidak dapat mengubah status ke 'To Do' karena masih ada sub progres. Hapus semua sub progres terlebih dahulu.`);
                isValid = false;
            } else if (totalSubProgres > 100) {
                showMyEditFormError(`Total sub progres (${totalSubProgres}%) melebihi 100%. Kurangi persentase beberapa sub progres.`);
                isValid = false;
            }
        }
        
        // Date validation for In Progress
        if (status === 'In Progress') {
            const dateErrors = validateMyDates(tanggalMulai, tanggalSelesai, 'my_edit_');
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
        
        const progresId = $('#my_edit_progres_id').val();
        const formData = new FormData(this);
        formData.append('sub_progres_data', JSON.stringify(mySubProgresList));
        
        const hasSubProgres = mySubProgresList.length > 0;
        const updateUrl = hasSubProgres ? 
            `/profesional/proyek/my-progres-proyek/${progresId}/with-sub-progres` : 
            `/profesional/proyek/my-progres-proyek/${progresId}/update`;
        
        const submitBtn = $('#btnUpdateMyProgres');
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
                console.log('Update my progres response:', response);
                
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);

                if (response.success) {
                    hideMyEditFormError();
                    $('#modalEditMyProgres').modal('hide');
                    
                    // Show success message
                    swal.successMessage('Data progres saya berhasil diperbarui')
                    .then(() => {
                        // ENHANCED: Refresh table immediately after success
                        loadMyProgresProyek(currentPageMyProgres);
                        console.log('Table refreshed after successful update');
                    });
                    
                    $(form).data('submitting', false);
                } else {
                    showMyEditFormError(response.message || 'Gagal memperbarui data');
                    $(form).data('submitting', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('Update my progres error:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);
                
                const response = xhr.responseJSON;
                
                if (response && response.errors) {
                    let errorMessages = [];
                    for (const field in response.errors) {
                        const errorField = `#my_edit_${field}_error`;
                        $(errorField).text(response.errors[field][0]);
                        $(`#my_edit_${field}`).addClass('is-invalid');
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
                    
                    showMyEditFormError(errorMessage);
                }
                
                $(form).data('submitting', false);
            }
        });
    });

    // ADD MY PROGRESS TO LIST
    $('#btnTambahkanKeDaftarMyProgres').on('click', function() {
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('#my_form_progres_error').addClass('d-none').text('');
        
        const namaProgres = $('#my_nama_progres').val().trim();
        const statusProgres = $('#my_status_progres').val();
        const persentaseProgres = $('#my_persentase_progres').val();
        const deskripsiProgres = $('#my_deskripsi_progres').val();
        const tanggalMulai = $('#my_tanggal_mulai_progres').val();
        const tanggalSelesai = $('#my_tanggal_selesai_progres').val();
        
        let isValid = true;
        
        // Basic validation
        if (!namaProgres) {
            $('#my_nama_progres').addClass('is-invalid');
            $('#my_nama_progres_error').text('Nama progres harus diisi');
            isValid = false;
        }
        
        if (!statusProgres) {
            $('#my_status_progres').addClass('is-invalid');
            $('#my_status_progres_error').text('Status progres harus dipilih');
            isValid = false;
        }

        // Date validation for In Progress
        if (statusProgres === 'In Progress') {
            if (!tanggalMulai) {
                $('#my_tanggal_mulai_progres').addClass('is-invalid');
                $('#my_tanggal_mulai_progres_error').text('Tanggal mulai harus diisi untuk status In Progress');
                isValid = false;
            }
            
            if (!tanggalSelesai) {
                $('#my_tanggal_selesai_progres').addClass('is-invalid');
                $('#my_tanggal_selesai_progres_error').text('Tanggal selesai harus diisi untuk status In Progress');
                isValid = false;
            }
            
            if (proyekData && tanggalMulai && tanggalSelesai) {
                const dateErrors = validateMyDates(tanggalMulai, tanggalSelesai, 'my_');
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
        
        // Get assigned name (always current dosen for "My Progres")
        const assignedName = $('#my_assignment_display').val();
        
        // Create progress item
        const progressItem = {
            nama_progres: namaProgres,
            status_progres: statusProgres,
            persentase_progres: persentaseProgres,
            deskripsi_progres: deskripsiProgres,
            assigned_name: assignedName,
            tanggal_mulai_progres: tanggalMulai,
            tanggal_selesai_progres: tanggalSelesai
        };
        
        // Add to list
        myProgressList.push(progressItem);
        $('#myProgresJsonData').val(JSON.stringify(myProgressList));
        $('#myIsSingleProgres').val('0');
        
        updateMyProgressTable();
        resetMyFormProgresCompletely();
    });

    // FORM SUBMIT
    $('#formTambahMyProgres').on('submit', function(e) {
        e.preventDefault();
        
        const self = this;
        
        if ($(self).data('submitting')) {
            return;
        }
        
        $(self).data('submitting', true);
        
        $('.invalid-feedback').text('');
        $('#my_form_progres_error').addClass('d-none').text('');
        
        const formData = new FormData(this);
        
        if ($('#myIsSingleProgres').val() === '0' && myProgressList.length === 0) {
            $('#my_form_progres_error').removeClass('d-none').text('Belum ada progres yang ditambahkan ke daftar.');
            $(self).data('submitting', false);
            return;
        }
        
        const submitBtn = $('#btnSimpanMyProgres');
        const originalBtnText = submitBtn.html();
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...');
        submitBtn.prop('disabled', true);
        
        $.ajax({
            url: '/profesional/proyek/my-progres-proyek/store',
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
                    $('#modalTambahProgresdFromProfSelf').modal('hide');
                    swal.successMessage(response.message || 'Data progres saya berhasil disimpan').then(() => {
                        resetMyProgresForm();
                        myProgressList = [];
                        $("#myProgresJsonData").val('[]');
                        $("#myIsSingleProgres").val("1");
                        
                        setTimeout(function() {
                            currentPageMyProgres = 1;
                            loadMyProgresProyek(currentPageMyProgres);
                        }, 300);
                    });
                    
                    $(self).data('submitting', false);
                } else {
                    $("#my_form_progres_error").removeClass('d-none').text(response.message || 'Terjadi kesalahan');
                    $(self).data('submitting', false);
                }
            },
            error: function(xhr) {
                submitBtn.html(originalBtnText);
                submitBtn.prop('disabled', false);
                
                const response = xhr.responseJSON;
                
                if (response && response.errors) {
                    for (const field in response.errors) {
                        const errorField = `#my_${field}_error`;
                        $(errorField).text(response.errors[field][0]);
                        $(`#my_${field}`).addClass('is-invalid');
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

    function updateMyProgressTable() {
        const tableBody = $('#daftarMyProgres');
        tableBody.empty();
        
        if (myProgressList.length === 0) {
            tableBody.append(`
                <tr id="emptyRowMyProgres">
                    <td colspan="7" class="text-center">Belum ada progres yang ditambahkan ke daftar</td>
                </tr>
            `);
        } else {
            myProgressList.forEach((item, index) => {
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
                            <button type="button" class="btn btn-sm btn-danger remove-my-progres" data-index="${index}">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>
                `);
            });
        }
        
        $('.remove-my-progres').on('click', function() {
            const index = $(this).data('index');
            myProgressList.splice(index, 1);
            $('#myProgresJsonData').val(JSON.stringify(myProgressList));
            
            if (myProgressList.length === 0) {
                $('#myIsSingleProgres').val('1');
            }
            
            updateMyProgressTable();
        });
    }

    function updateMyPaginationInfo(currentPage, perPage, total) {
        const from = total > 0 ? (currentPage - 1) * perPage + 1 : 0;
        const to = Math.min(currentPage * perPage, total);
        
        $("#myProgresProyekPaginationInfo").html(`Showing ${from} to ${to} of ${total} entries`);
    }

    function showMyEmptyMessage(searchParam) {
        $("#tableMyProgresProyek tbody").empty();
        $("#emptyMyProgresMessage").removeClass("d-none");
        
        if (searchParam) {
            $("#emptyMyProgresMessage div").html(`
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-3">
                    <circle cx="11" cy="11" r="8" stroke="#8E8E8E" stroke-width="1.5"/>
                    <path d="M16.5 16.5L21 21" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M11 7V11" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M11 15H11.01" stroke="#8E8E8E" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
                <p class="text-muted mb-1">Tidak ada progres saya ditemukan dengan kata kunci: <strong>"${searchParam}"</strong></p>
            `);
        } else {
            $("#emptyMyProgresMessage div").html(`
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
                <p class="text-muted">Belum ada progres yang ditugaskan kepada Anda</p>
                <p class="text-muted small">Klik "Tambah Data" untuk membuat progres baru</p>
            `);
        }
    }

    function renderMyProgresTable(data) {
        const tableBody = $("#tableMyProgresProyek tbody");
        tableBody.empty();
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            const searchParam = $("#searchMyProgres").val() || '';
            showMyEmptyMessage(searchParam);
            return;
        }
        
        $("#emptyMyProgresMessage").addClass("d-none");
        
        let tableHtml = '';
        
        data.forEach((progres, index) => {
            const progresId = progres.progres_proyek_id;
            
            if (!progresId) {
                console.warn("Missing progres ID for item at index", index, progres);
                return;
            }
            
            const namaProgres = progres.nama_progres || 'Unnamed';
            const statusProgres = progres.status_progres || 'Unknown';
            const assignedTo = progres.assigned_name || 'Not Assigned';
            
            const tanggalMulai = progres.tanggal_mulai_progres ? formatDate(progres.tanggal_mulai_progres) : '-';
            const tanggalSelesai = progres.tanggal_selesai_progres ? formatDate(progres.tanggal_selesai_progres) : '-';
            const updatedAt = progres.updated_at ? formatDate(progres.updated_at) : formatDate(progres.created_at);
            
            let statusHtml = '';
            if (statusProgres === 'Done') {
                statusHtml = `<span class="badge bg-success">${statusProgres}</span>`;
            } else if (statusProgres === 'In Progress') {
                statusHtml = `<span class="badge bg-primary">${statusProgres}</span>`;
                if (progres.is_overdue) {
                    statusHtml += ` <span class="badge bg-danger ms-1">Overdue</span>`;
                }
            } else if (statusProgres === 'To Do') {
                statusHtml = `<span class="badge bg-secondary">${statusProgres}</span>`;
            }
            
            // Action buttons for "My Progres" - always edit and delete
            let actionButtonsHtml = `
                <button type="button" class="btn btn-action-edit-my-progres" data-id="${progresId}" data-bs-toggle="modal" data-bs-target="#modalEditMyProgres" title="Edit Progres Saya">
                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M13.586 3.586C14.367 2.805 15.633 2.805 16.414 3.586L16.414 3.586C17.195 4.367 17.195 5.633 16.414 6.414L15.621 7.207L12.793 4.379L13.586 3.586Z" fill="#3C21F7"/>
                        <path d="M11.379 5.793L3 14.172V17H5.828L14.207 8.621L11.379 5.793Z" fill="#3C21F7"/>
                    </svg>
                </button>
                <button type="button" class="btn btn-action-delete" disabled title="Tidak dapat menghapus progres yang ditugaskan kepada Anda" style="opacity: 0.3; cursor: not-allowed;">
                    <svg width="20" height="20" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M21.5896 12.4848C21.5896 17.6563 17.459 21.8486 12.3636 21.8486C7.26829 21.8486 3.1377 17.6563 3.1377 12.4848C3.1377 7.31339 7.26829 3.12109 12.3636 3.12109C17.459 3.12109 21.5896 7.31339 21.5896 12.4848ZM7.56137 17.3588C7.17375 16.9654 7.17375 16.3276 7.56137 15.9342L10.9599 12.4848L7.56137 9.03551C7.17375 8.6421 7.17375 8.00426 7.56137 7.61085C7.94899 7.21744 8.57744 7.21744 8.96506 7.61085L12.3636 11.0602L15.7622 7.61085C16.1498 7.21744 16.7783 7.21744 17.1659 7.61085C17.5535 8.00426 17.5535 8.6421 17.1659 9.03551L13.7673 12.4848L17.1659 15.9342C17.5535 16.3276 17.5535 16.9654 17.1659 17.3588C16.7783 17.7522 16.1498 17.7522 15.7622 17.3588L12.3636 13.9095L8.96506 17.3588C8.57744 17.7522 7.94899 17.7522 7.56137 17.3588Z" fill="#9CA3AF"/>
                    </svg>
                </button>
            `;
            
            tableHtml += `
                <tr data-id="${progresId}">
                    <td>${namaProgres}</td>
                    <td>${statusHtml}</td>
                    <td>${progres.persentase_progres}%</td>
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
        attachMyEventHandlers();
    }

    function attachMyEventHandlers() {
        // Delete button handler
        $('.btn-delete-my-progres').on('click', function() {
            const id = $(this).data('id');
            confirmDeleteMyProgres(id);
        });

        // Edit button handler
        $('.btn-action-edit-my-progres').off('click').on('click', function() {
            const id = $(this).data('id');
            loadMyProgresDetail(id);
        });
    }

    function confirmDeleteMyProgres(progresId) {
        swal.confirmationDelete('Apakah Anda yakin ingin menghapus progres ini beserta sub progresnya?').then((result) => {
            if (result.isConfirmed) {
                deleteMyProgres(progresId);
            }
        });
    }
    
    function deleteMyProgres(progresId) {
        $.ajax({
            url: `/profesional/proyek/my-progres-proyek/delete/${progresId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    swal.successMessage(response.message).then(() => {
                        // Refresh table after delete
                        loadMyProgresProyek(currentPageMyProgres);
                    });
                } else {
                    swal.errorMessage(response.message || 'Gagal menghapus progres');
                }
            },
            error: function(xhr) {
                console.error("Error deleting my progres:", xhr.responseText);
                swal.errorMessage('Terjadi kesalahan saat menghapus progres');
            }
        });
    }

    // =================== FORM RESET & CLEANUP ===================

    function resetMyProgresForm() {
        $("#my_nama_progres").val('');
        $("#my_status_progres").val('To Do').trigger('change');
        $("#my_persentase_progres").val('0');
        $("#my_deskripsi_progres").val('');
        resetMyFormErrors();
    }

    function resetMyFormErrors() {
        $(".is-invalid").removeClass("is-invalid");
        $(".invalid-feedback").empty(); 
        $("#my_form_progres_error").addClass('d-none').empty(); 
    }

    function resetMyFormProgresCompletely() {
        $('#my_nama_progres').val('');
        $('#my_status_progres').val('To Do').trigger('change');
        $('#my_persentase_progres').val('0');
        $('#my_deskripsi_progres').val('');
        $('#my_tanggal_mulai_progres').val('');
        $('#my_tanggal_selesai_progres').val('');
        
        $('#my_tanggal_mulai_progres_section, #my_tanggal_selesai_progres_section').addClass('d-none');
        
        $('.invalid-feedback').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('#my_form_progres_error').addClass('d-none');
    }

    // Modal cleanup
    $('#modalEditMyProgres').on('hidden.bs.modal', function() {
        console.log('My progres modal is closing...');
        
        // Hide error messages
        hideMyEditFormError();
        
        // Reset form
        $('#formEditMyProgres')[0].reset();
        
        // Clear validation errors
        $('.invalid-feedback').text('');
        $('#my_edit_form_error').addClass('d-none').text('');
        $('.is-invalid').removeClass('is-invalid');
        $('.my-status-suggestion').remove();
        
        // Reset sub progres
        mySubProgresList = [];
        updateMySubProgresTable();
        updateMyTotalPercentage();
        hideMySubProgresForm();
        
        // Hide date sections
        $('#my_edit_tanggal_mulai_progres_section, #my_edit_tanggal_selesai_progres_section').addClass('d-none');
        
        // Remove any loading states
        $('#my-modal-loading').remove();
        
        // Reset form enabled state
        $('#formEditMyProgres input, #formEditMyProgres select, #formEditMyProgres textarea').prop('disabled', false);

        // FIXED: Refresh table with current data instead of emptying it
        setTimeout(function() {
            loadMyProgresProyek(currentPageMyProgres);
            console.log('Table refreshed after modal close');
        }, 300);
        
        console.log('My progres modal cleanup completed');
    });

    $('#modalTambahProgresdFromProfSelf').on('hidden.bs.modal', function () {
        $('#formTambahMyProgres')[0].reset();
        $('#my_status_progres').val('To Do').trigger('change');
        $('#my_persentase_progres').val('0');
        
        resetMyFormProgresCompletely();
        myProgressList = [];
        $('#myProgresJsonData').val('[]');
        $('#myIsSingleProgres').val('1');
        updateMyProgressTable();
    });

});