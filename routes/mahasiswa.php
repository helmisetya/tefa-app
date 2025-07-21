<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\MahasiswaMiddleware;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\Mahasiswa\DataProyekController;
use App\Http\Controllers\Mahasiswa\DataDokumenPenunjangMahasiswaController;
use App\Http\Controllers\Mahasiswa\DataTimelineMahasiswaController;
use App\Http\Controllers\Mahasiswa\DataProgresProyekMahasiswaController;
use App\Http\Controllers\Mahasiswa\DataMahasiswaController;
use App\Http\Controllers\Mahasiswa\DataBidangKeahlianController;
use App\Http\Controllers\Mahasiswa\DataMyProgresProyekMahasiswaController;

Route::middleware([MahasiswaMiddleware::class])->prefix('mahasiswa')->group(function () {
    Route::post('/set-active-project', [DataProyekController::class, 'setActiveProject'])->name('mahasiswa.setActiveProject');  
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [MahasiswaController::class, 'dashboard'])->name('mahasiswa.dashboard');
        Route::get('/proyek-data', [MahasiswaController::class, 'getProyekData'])->name('mahasiswa.getProyekData');
        Route::get('/mitra-data', [MahasiswaController::class, 'getMitraData'])->name('mahasiswa.getMitraData');
    });
    
    Route::prefix('data-proyek')->group(function () {
        Route::get('/', [DataProyekController::class, 'getDataProyek'])->name('mahasiswa.dataProyek');
        Route::get('/{id}', [DataProyekController::class, 'detailProyek'])->name('mahasiswa.detailProyek');
        Route::put('/{id}', [DataProyekController::class, 'updateDataProyek'])->name('mahasiswa.updateDataProyek');
    });

    //Dokumen Penunjang Proyek 
    Route::post('/proyek/dokumen-penunjang/', [DataDokumenPenunjangMahasiswaController::class, 'addDokumenPenunjang'])->name('mahasiswa.addDokumenPenunjang');
    Route::get('/proyek/{id}/dokumen-penunjang', [DataDokumenPenunjangMahasiswaController::class, 'getDokumenPenunjang'])->name('mahasiswa.getDokumenPenunjang');
    Route::delete('/proyek/dokumen-penunjang/{id}', [DataDokumenPenunjangMahasiswaController::class, 'deleteDokumenPenunjang'])->name('mahasiswa.deleteDokumenPenunjang');
    Route::get('/proyek/dokumen-penunjang/download/{id}', [DataDokumenPenunjangMahasiswaController::class, 'downloadDokumenPenunjang'])->name('mahasiswa.downloadDokumenPenunjang');

    // Data Timeline Proyek
    Route::get('/proyek/{id}/timeline', [DataTimelineMahasiswaController::class, 'getDataTimeline'])->name('mahasiswa.dataTimeline');
    Route::get('/proyek/timeline/{id}', [DataTimelineMahasiswaController::class, 'detailDataTimeline'])->name('mahasiswa.detailDataTimeline');


    // Data Progres Proyek
    Route::prefix('proyek')->group(function (){
        Route::get('/{id}/progres-proyek', [DataProgresProyekMahasiswaController::class, 'getProgresByProyek'])->name('mahasiswa.getProgresByProyek');
        Route::get('/{id}/team-members', [DataProgresProyekMahasiswaController::class, 'getTeamMembers'])->name('mahasiswa.getTeamMembers');
        Route::get('/progres-proyek/{id}/', [DataProgresProyekMahasiswaController::class, 'getProgresDetail'])->name('mahasiswa.getProgresDetail');
        Route::post('/progres-proyek/store', [DataProgresProyekMahasiswaController::class, 'storeProgresProyek'])->name('mahasiswa.storeProgres');
        Route::put('/progres-proyek/{id}/update', [DataProgresProyekMahasiswaController::class, 'updateProgresProyek'])->name('mahasiswa.updateProgres');
        Route::put('/progres-proyek/{id}/with-sub-progres', [DataProgresProyekMahasiswaController::class, 'updateWithSubProgres'])->name('mahasiswa.updateProgresWithSubProgres');
        Route::delete('/progres-proyek/delete/{id}', [DataProgresProyekMahasiswaController::class, 'deleteDataProgresProyek'])->name('mahasiswa.deleteDataProgres');
        Route::get('/progres-proyek/{id}/sub-progres', [DataProgresProyekMahasiswaController::class, 'getSubProgres'])->name('mahasiswa.getSubProgres');

        Route::get('/{id}/my-progres-proyek', [DataMyProgresProyekMahasiswaController::class, 'getMyProgresProyek'])->name('mahasiswa.getMyProgres');
        Route::get('/my-progres-proyek/{id}', [DataMyProgresProyekMahasiswaController::class, 'getMyProgresDetail'])->name('mahasiswa.getMyProgresDetail');
        Route::post('/my-progres-proyek/store', [DataMyProgresProyekMahasiswaController::class, 'storeMyProgres'])->name('mahasiswa.storeMyProgres');
        Route::put('/my-progres-proyek/{id}/update', [DataMyProgresProyekMahasiswaController::class, 'updateMyProgresProyek'])->name('mahasiswa.updateMyProgres');
        Route::put('/my-progres-proyek/{id}/with-sub-progres', [DataMyProgresProyekMahasiswaController::class, 'updateMyProgresWithSubProgres'])->name('mahasiswa.updateMyProgresWithSubProgres');
        Route::delete('/my-progres-proyek/delete/{id}', [DataMyProgresProyekMahasiswaController::class, 'deleteMyProgres'])->name('mahasiswa.deleteMyProgres');
        Route::get('/my-progres-proyek/{id}/sub-progres', [DataMyProgresProyekMahasiswaController::class, 'getMySubProgres'])->name('mahasiswa.getMySubProgres');
    });

    Route::prefix('profil')->group(function () {
        Route::get('/', [DataMahasiswaController::class, 'getProfil'])->name('mahasiswa.getProfilMahasiswa');
        Route::put('/update-profil-mahasiswa', [DataMahasiswaController::class, 'updateProfil'])->name('mahasiswa.updateProfilMahasiswa');
        Route::post('/check-email-nim-exists', [DataMahasiswaController::class, 'checkEmailNimExists'])->name('mahasiswa.checkEmailNimExists');
    });


    Route::prefix('bidang-keahlian')->group(function () {
        Route::get('/', [DataBidangKeahlianController::class, 'index'])->name('mahasiswa.portofolio');
        
        // Bidang Keahlian
        Route::put('/update', [DataBidangKeahlianController::class, 'updateBidangKeahlianMahasiswa'])->name('mahasiswa.updateBidangKeahlian');
        Route::get('/get', [DataBidangKeahlianController::class, 'getBidangKeahlianMahasiswa'])->name('mahasiswa.getBidangKeahlian');
        Route::get('/all', [DataBidangKeahlianController::class, 'getAllBidangKeahlian'])->name('mahasiswa.getAllBidangKeahlian');
        
        // Keahlian, Bahasa & Tools (Gabungan)
        Route::put('/keahlian-bahasa-tools', [DataBidangKeahlianController::class, 'updateKeahlianBahasaDanTools'])->name('mahasiswa.updateKeahlianBahasaTools');
        Route::get('/bahasa-pemrograman', [DataBidangKeahlianController::class, 'getBahasaPemrogramanMahasiswa'])->name('mahasiswa.getBahasaPemrograman');
        Route::get('/tools', [DataBidangKeahlianController::class, 'getToolsMahasiswa'])->name('mahasiswa.getTools');
        Route::get('/all-data', [DataBidangKeahlianController::class, 'getAllKeahlianBahasaTools'])->name('mahasiswa.getAllKeahlianBahasaTools');
    });

    Route::prefix('portofolio')->group(function () {
        Route::post('/store', [DataBidangKeahlianController::class, 'tambahPortofolioMahasiswa'])->name('mahasiswa.portofolio.tambah');
        Route::put('/update/{id}', [DataBidangKeahlianController::class, 'updatePortofolioMahasiswa'])->name('mahasiswa.portofolio.update');
        Route::delete('/delete/{id}', [DataBidangKeahlianController::class, 'deletePortofolioMahasiswa'])->name('mahasiswa.portofolio.delete');
        Route::get('/detail/{id}', [DataBidangKeahlianController::class, 'getPortofolioMahasiswaById'])->name('mahasiswa.portofolio.detail');
    });
});