<?php

use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\InstitutionController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\SnapshotController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MethodologyController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicScannerController;
use App\Http\Controllers\PublicSurveyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\WebsiteDetailController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('beranda');

// Rute Publik Survei Usability (tanpa login, anonim)
Route::get('/survei/{token}', [PublicSurveyController::class, 'show'])->name('survei.publik.show');
Route::post('/survei/{token}', [PublicSurveyController::class, 'store'])->name('survei.publik.store');

// Rute Publik Pindai URL Otomatis (Google PageSpeed Insights v5)
Route::get('/cek', [PublicScannerController::class, 'index'])->name('cek.index');
Route::post('/cek/scan', [PublicScannerController::class, 'scan'])
    ->middleware('throttle:5,10')
    ->name('cek.scan');
Route::get('/cek/{uuid}', [PublicScannerController::class, 'show'])
    ->whereUuid('uuid')
    ->name('cek.show');

// Rute Login (peneliti & pengelola)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/prioritas', [PriorityController::class, 'index'])->name('prioritas.index');
    Route::get('/simulasi', [SimulationController::class, 'index'])->name('simulasi.index');
    Route::get('/situs/{website}', [WebsiteDetailController::class, 'show'])->name('situs.show');
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor/pdf', [ReportController::class, 'exportPdf'])->name('laporan.pdf');
    Route::get('/laporan/ekspor/xlsx', [ReportController::class, 'exportXlsx'])->name('laporan.xlsx');
    Route::get('/laporan/ekspor/csv', [ReportController::class, 'exportCsv'])->name('laporan.csv');
    Route::get('/metodologi', [MethodologyController::class, 'index'])->name('metodologi.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rute Khusus Peneliti
Route::middleware(['auth', 'active', 'role:peneliti'])->group(function () {
    // Kelola Pengguna
    Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
    Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('pengguna.create');
    Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
    Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('pengguna.edit');
    Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('pengguna.update');
    Route::patch('/pengguna/{user}/status', [UserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
    Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('pengguna.destroy');

    // Kelola Wilayah
    Route::get('/kelola/wilayah', [RegionController::class, 'index'])->name('kelola.wilayah.index');
    Route::get('/kelola/wilayah/tambah', [RegionController::class, 'create'])->name('kelola.wilayah.create');
    Route::post('/kelola/wilayah', [RegionController::class, 'store'])->name('kelola.wilayah.store');
    Route::get('/kelola/wilayah/{region}/ubah', [RegionController::class, 'edit'])->name('kelola.wilayah.edit');
    Route::put('/kelola/wilayah/{region}', [RegionController::class, 'update'])->name('kelola.wilayah.update');
    Route::delete('/kelola/wilayah/{region}', [RegionController::class, 'destroy'])->name('kelola.wilayah.destroy');

    // Kelola Instansi
    Route::get('/kelola/instansi', [InstitutionController::class, 'index'])->name('kelola.instansi.index');
    Route::get('/kelola/instansi/tambah', [InstitutionController::class, 'create'])->name('kelola.instansi.create');
    Route::post('/kelola/instansi', [InstitutionController::class, 'store'])->name('kelola.instansi.store');
    Route::get('/kelola/instansi/{institution}/ubah', [InstitutionController::class, 'edit'])->name('kelola.instansi.edit');
    Route::put('/kelola/instansi/{institution}', [InstitutionController::class, 'update'])->name('kelola.instansi.update');
    Route::delete('/kelola/instansi/{institution}', [InstitutionController::class, 'destroy'])->name('kelola.instansi.destroy');

    // Kelola Situs
    Route::get('/kelola/situs', [WebsiteController::class, 'index'])->name('kelola.situs.index');
    Route::get('/kelola/situs/tambah', [WebsiteController::class, 'create'])->name('kelola.situs.create');
    Route::post('/kelola/situs', [WebsiteController::class, 'store'])->name('kelola.situs.store');
    Route::get('/kelola/situs/{website}/ubah', [WebsiteController::class, 'edit'])->name('kelola.situs.edit');
    Route::put('/kelola/situs/{website}', [WebsiteController::class, 'update'])->name('kelola.situs.update');
    Route::patch('/kelola/situs/{website}/status', [WebsiteController::class, 'toggleStatus'])->name('kelola.situs.toggle-status');
    Route::post('/kelola/situs/{website}/token-survei', [WebsiteController::class, 'generateToken'])->name('kelola.situs.generate-token');
    Route::delete('/kelola/situs/{website}', [WebsiteController::class, 'destroy'])->name('kelola.situs.destroy');

    // Kelola Halaman
    Route::get('/kelola/halaman', [PageController::class, 'index'])->name('kelola.halaman.index');
    Route::get('/kelola/halaman/tambah', [PageController::class, 'create'])->name('kelola.halaman.create');
    Route::post('/kelola/halaman', [PageController::class, 'store'])->name('kelola.halaman.store');
    Route::get('/kelola/halaman/{page}/ubah', [PageController::class, 'edit'])->name('kelola.halaman.edit');
    Route::put('/kelola/halaman/{page}', [PageController::class, 'update'])->name('kelola.halaman.update');
    Route::delete('/kelola/halaman/{page}', [PageController::class, 'destroy'])->name('kelola.halaman.destroy');

    // Impor Data CSV (audit, lighthouse, survei)
    Route::get('/impor/{jenis}', [ImportController::class, 'show'])
        ->whereIn('jenis', ['audit', 'lighthouse', 'survei'])
        ->name('impor.show');
    Route::get('/impor/{jenis}/templat', [ImportController::class, 'downloadTemplate'])
        ->whereIn('jenis', ['audit', 'lighthouse', 'survei'])
        ->name('impor.template');
    Route::post('/impor/{jenis}/pratinjau', [ImportController::class, 'preview'])
        ->whereIn('jenis', ['audit', 'lighthouse', 'survei'])
        ->name('impor.preview');
    Route::post('/impor/{jenis}/simpan', [ImportController::class, 'commit'])
        ->whereIn('jenis', ['audit', 'lighthouse', 'survei'])
        ->name('impor.commit');
    Route::post('/impor/{jenis}/batal', [ImportController::class, 'cancelPreview'])
        ->whereIn('jenis', ['audit', 'lighthouse', 'survei'])
        ->name('impor.cancel');

    // Verifikasi Manual Sampel ±10%
    Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verifikasi.index');
    Route::post('/verifikasi/sampel', [VerificationController::class, 'generate'])->name('verifikasi.generate');
    Route::patch('/verifikasi/{verification}', [VerificationController::class, 'update'])->name('verifikasi.update');

    // Analisis Statistik & Ekspor SPSS/JASP
    Route::get('/statistik', [StatisticsController::class, 'index'])->name('statistik.index');
    Route::get('/statistik/ekspor-spss', [StatisticsController::class, 'exportSpss'])->name('statistik.ekspor-spss');

    // Snapshot Indeks
    Route::get('/snapshot', [SnapshotController::class, 'index'])->name('snapshot.index');
    Route::post('/snapshot', [SnapshotController::class, 'store'])->name('snapshot.store');
    Route::delete('/snapshot/{snapshot}', [SnapshotController::class, 'destroy'])->name('snapshot.destroy');
});

require __DIR__.'/auth.php';
