<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfesionalController;
use App\Http\Middleware\ProfesionalMiddleware;
use App\Http\Controllers\Profesional\DataProyekController;
use App\Http\Controllers\Koordinator\DataAnggotaProyek;
use App\Http\Controllers\Koordinator\DataAnggotaProyekController;
use App\Http\Controllers\Profesional\DataDokumenPenunjangProfesionalController;
use App\Http\Controllers\Profesional\DataTimelineProfesionalController;
use App\Http\Controllers\Profesional\DataProgresProyekProfesionalController;
use App\Http\Controllers\Profesional\DataKeluarKeuanganProyekProfesionalController;
use App\Http\Controllers\Profesional\DataProfesionalController;
use App\Http\Controllers\Profesional\DataLuaranProfesionalController;
use App\Http\Controllers\Profesional\DataMyProgresProyekProfesionalController;

Route::middleware([ProfesionalMiddleware::class])->prefix('profesional')->group(function () {
    Route::post('/set-active-project', [DataProyekController::class, 'setActiveProject'])->name('profesional.setActiveProject');
    Route::get('/no-access', [DataKeluarKeuanganProyekProfesionalController::class, 'noKeuanganAccess'])->name('profesional.noKeuanganAccess');
    
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [ProfesionalController::class, 'dashboard'])->name('profesional.dashboard');
        Route::get('/proyek-data', [ProfesionalController::class, 'getProyekData'])->name('profesional.getProyekData');
        Route::get('/mitra-data', [ProfesionalController::class, 'getMitraData'])->name('profesional.getMitraData');
    });
    
    Route::prefix('data-proyek')->group(function () {
        Route::get('/', [DataProyekController::class, 'getDataProyek'])->name('profesional.dataProyek');
        Route::get('/{id}', [DataProyekController::class, 'detailProyek'])->name('profesional.detailProyek');
        Route::put('/{id}', [DataProyekController::class, 'updateDataProyek'])->name('profesional.updateDataProyek');
    });

    Route::put('/proyek/{id}/project-leader', [DataAnggotaProyekController::class, 'updateProjectLeader'])->name('profesional.updateProjectLeader');
    Route::post('/proyek/{id}/project-member-dosen', [DataAnggotaProyekController::class, 'tambahAnggotaDosen'])->name('profesional.tambahAnggotaDosen');
    Route::delete('/proyek/{proyekId}/hapus-anggota-dosen/{memberId}', [DataAnggotaProyekController::class, 'hapusAnggotaDosen'])->name('profesional.hapusAnggotaDosen');
    Route::post('/proyek/{id}/project-member-mahasiswa', [DataAnggotaProyekController::class, 'tambahAnggotaMahasiswa'])->name('profesional.tambahAnggotaMahasiswa');
    Route::delete('/proyek/{proyekId}/hapus-anggota-mahasiswa/{memberId}', [DataAnggotaProyekController::class, 'hapusAnggotaMahasiswa'])->name('profesional.hapusAnggotaMahasiswa');
    Route::post('/proyek/{id}/project-member-profesional', [DataAnggotaProyekController::class, 'tambahAnggotaProfesional'])->name('profesional.tambahAnggotaProfesional');
    Route::delete('/proyek/{proyekId}/hapus-anggota-profesional/{memberId}', [DataAnggotaProyekController::class, 'hapusAnggotaProfesional'])->name('profesional.hapusAnggotaProfesional');

    //Dokumen Penunjang Proyek 
    Route::post('/proyek/dokumen-penunjang/', [DataDokumenPenunjangProfesionalController::class, 'addDokumenPenunjang'])->name('profesional.addDokumenPenunjang');
    Route::get('/proyek/{id}/dokumen-penunjang', [DataDokumenPenunjangProfesionalController::class, 'getDokumenPenunjang'])->name('profesional.getDokumenPenunjang');
    Route::delete('/proyek/dokumen-penunjang/{id}', [DataDokumenPenunjangProfesionalController::class, 'deleteDokumenPenunjang'])->name('profesional.deleteDokumenPenunjang');
    Route::get('/proyek/dokumen-penunjang/download/{id}', [DataDokumenPenunjangProfesionalController::class, 'downloadDokumenPenunjang'])->name('profesional.downloadDokumenPenunjang');

    // Data Timeline Proyek
    Route::get('/proyek/{id}/timeline', [DataTimelineProfesionalController::class, 'getDataTimeline'])->name('profesional.dataTimeline');
    Route::post('/proyek/timeline', [DataTimelineProfesionalController::class, 'addDataTimeline'])->name('profesional.tambahDataTimeline');
    Route::get('/proyek/timeline/{id}', [DataTimelineProfesionalController::class, 'detailDataTimeline'])->name('profesional.detailDataTimeline');
    Route::put('/proyek/timeline/{id}', [DataTimelineProfesionalController::class, 'updateDataTimeline'])->name('profesional.updateDataTimeline');
    Route::delete('/proyek/timeline/{id}', [DataTimelineProfesionalController::class, 'deleteDataTimeline'])->name('profesional.deleteDataTimeline');

    //Data Progres Proyek
    Route::prefix('proyek')->group(function (){
        Route::get('/{id}/progres-proyek', [DataProgresProyekProfesionalController::class, 'getProgresByProyek'])->name('profesional.getProgresByProyek');
        Route::get('/{id}/team-members', [DataProgresProyekProfesionalController::class, 'getTeamMembers'])->name('profesional.getTeamMembers');
        Route::get('/progres-proyek/{id}/', [DataProgresProyekProfesionalController::class, 'getProgresDetail'])->name('profesional.getProgresDetail');
        Route::post('/progres-proyek/store', [DataProgresProyekProfesionalController::class, 'storeProgresProyek'])->name('profesional.storeProgres');
        Route::put('/progres-proyek/{id}/update', [DataProgresProyekProfesionalController::class, 'updateProgresProyek'])->name('profesional.updateProgres');
        Route::put('/progres-proyek/{id}/with-sub-progres', [DataProgresProyekProfesionalController::class, 'updateWithSubProgres'])->name('profesional.updateProgresWithSubProgres');
        Route::delete('/progres-proyek/delete/{id}', [DataProgresProyekProfesionalController::class, 'deleteDataProgresProyek'])->name('profesional.deleteDataProgres');
        Route::get('/progres-proyek/{id}/sub-progres', [DataProgresProyekProfesionalController::class, 'getSubProgres'])->name('profesional.getSubProgres');

        Route::get('/{id}/my-progres-proyek', [DataMyProgresProyekProfesionalController::class, 'getMyProgresProyek'])->name('profesional.getMyProgres');
        Route::get('/my-progres-proyek/{id}', [DataMyProgresProyekProfesionalController::class, 'getMyProgresDetail'])->name('profesional.getMyProgresDetail');
        Route::post('/my-progres-proyek/store', [DataMyProgresProyekProfesionalController::class, 'storeMyProgres'])->name('profesional.storeMyProgres');
        Route::put('/my-progres-proyek/{id}/update', [DataMyProgresProyekProfesionalController::class, 'updateMyProgresProyek'])->name('profesional.updateMyProgres');
        Route::put('/my-progres-proyek/{id}/with-sub-progres', [DataMyProgresProyekProfesionalController::class, 'updateMyProgresWithSubProgres'])->name('profesional.updateMyProgresWithSubProgres');
        Route::delete('/my-progres-proyek/delete/{id}', [DataMyProgresProyekProfesionalController::class, 'deleteMyProgres'])->name('profesional.deleteMyProgres');
        Route::get('/my-progres-proyek/{id}/sub-progres', [DataMyProgresProyekProfesionalController::class, 'getMySubProgres'])->name('profesional.getMySubProgres');
    });

    // Data Luaran Proyek 
    Route::get('/proyek/{id}/luaran', [DataLuaranProfesionalController::class, 'getDataLuaranDokumentasi'])->name('profesional.getDataLuaranDokumentasi');
    Route::post('/proyek/luaran', [DataLuaranProfesionalController::class, 'saveLuaranProyek'])->name('profesional.updateDataLuaran');
    Route::post('/proyek/dokumentasi', [DataLuaranProfesionalController::class, 'uploadDokumentasi'])->name('profesional.addDokumentasi');
    Route::delete('/proyek/dokumentasi/{id}', [DataLuaranProfesionalController::class, 'deleteDokumentasi'])->name('profesional.deleteDokumentasi');

    Route::prefix('data-keluar-keuangan-proyek')->group(function () {
        Route::get('/', [DataKeluarKeuanganProyekProfesionalController::class, 'getDataProyek'])->name('profesional.dataKeluarKeuanganProyek');
        Route::get('/get-kategori-pengeluaran', [DataKeluarKeuanganProyekProfesionalController::class, 'getKategoriPengeluaranForFilter'])->name('profesional.getKategoriPengeluaran');
        Route::get('/{proyekId}', [DataKeluarKeuanganProyekProfesionalController::class, 'getDataKeluarKeuanganProyek'])->name('profesional.detailDataKeluarKeuanganProyek');
        Route::get('/{proyekId}/transaksi', [DataKeluarKeuanganProyekProfesionalController::class, 'getDataTransaksiProyek'])->name('profesional.getDataTransaksiProyek');
        Route::get('/{proyekId}/transaksi/{transaksiId}/detail', [DataKeluarKeuanganProyekProfesionalController::class, 'getTransaksiDetailForEdit'])->name('transaksi.detail');
        Route::post('/tambah-transaksi', [DataKeluarKeuanganProyekProfesionalController::class, 'tambahTransaksiPengeluaran'])->name('tambah-transaksi');
        Route::post('/store-with-files', [DataKeluarKeuanganProyekProfesionalController::class, 'storeWithFiles'])->name('store-with-files');
        Route::put('/update-transaksi/{transaksiId}', [DataKeluarKeuanganProyekProfesionalController::class, 'updateTransaksiPengeluaran'])->name('update-transaksi');
        Route::delete('/hapus-transaksi/{transaksiId}', [DataKeluarKeuanganProyekProfesionalController::class, 'hapusTransaksi'])->name('hapus-transaksi');
        Route::get('/download/{fileName}', [DataKeluarKeuanganProyekProfesionalController::class, 'downloadBuktiTransaksi'])->name('download-bukti')->where('fileName', '.*');
        Route::get('/sub-jenis-transaksi', [DataKeluarKeuanganProyekProfesionalController::class, 'getSubJenisTransaksi'])->name('sub-jenis-transaksi');
        Route::get('/{proyekId}/summary', [DataKeluarKeuanganProyekProfesionalController::class, 'getSummary']);
    });

    Route::prefix('profil')->group(function () {
        Route::get('/', [DataProfesionalController::class, 'getProfil'])->name('profesional.getProfilProfesional');
        Route::put('/update-profil-profesional', [DataProfesionalController::class, 'updateProfil'])->name('profesional.updateProfilProfesional');
        Route::post('/check-email-nidn-exists', [DataProfesionalController::class, 'checkEmailNidnExists'])->name('profesional.checkEmailNidnExists');
    });

});