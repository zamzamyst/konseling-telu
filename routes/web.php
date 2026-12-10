<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KonselorController;
use App\Http\Controllers\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/masuk');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'auth.masuk')->name('masuk');
    Route::view('/masuk/gagal', 'auth.masuk', ['error' => true])->name('masuk.gagal');
    Route::get('/masuk/sso', [AuthController::class, 'sso'])->name('masuk.sso');
    Route::view('/admin/masuk', 'auth.masuk-admin')->name('admin.masuk');
    Route::post('/admin/masuk', [AuthController::class, 'admin'])->middleware('throttle:5,1')->name('admin.masuk.kirim');
});
Route::post('/keluar', [AuthController::class, 'keluar'])->middleware('auth')->name('keluar');

Route::prefix('mahasiswa')->name('mahasiswa.')->middleware('peran:mahasiswa')->controller(MahasiswaController::class)->group(function () {
    Route::get('/', 'beranda')->name('beranda');
    Route::get('/registrasi', 'registrasi')->name('registrasi');
    Route::post('/registrasi', 'daftar')->name('daftar');
    Route::post('/registrasi/tahan', 'tahan')->name('tahan');
    Route::post('/registrasi/lepas', 'lepas')->name('lepas');
    Route::get('/riwayat', 'riwayat')->name('riwayat');
    Route::post('/riwayat/{registrasi}/batalkan', 'batalkan')->name('batalkan');
    Route::get('/hasil/{laporan}', 'hasil')->name('hasil');
    Route::get('/hasil/{laporan}/pdf', 'pdf')->name('hasil.pdf');
});

Route::prefix('konselor')->name('konselor.')->middleware('peran:konselor')->controller(KonselorController::class)->group(function () {
    Route::get('/', 'jadwal')->name('jadwal');
    Route::get('/laporan/{registrasi}', 'form')->name('laporan');
    Route::post('/laporan/{registrasi}', 'simpan')->name('laporan.simpan');
    Route::get('/laporan/{registrasi}/lihat', 'lihat')->name('laporan.lihat');
    Route::get('/riwayat', 'riwayat')->name('riwayat');
});

Route::prefix('admin')->name('admin.')->middleware('peran:admin')->controller(AdminController::class)->group(function () {
    Route::redirect('/', '/admin/dashboard')->name('beranda');
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/analisis', 'analisis')->name('analisis');
    Route::get('/peninjauan', 'peninjauan')->name('peninjauan');
    Route::get('/peninjauan/{laporan}', 'tinjau')->name('peninjauan.tinjau');
    Route::post('/peninjauan/{laporan}', 'keputusan')->name('peninjauan.keputusan');
    Route::get('/slot', 'slot')->name('slot');
    Route::post('/slot/{slot?}', 'slotSimpan')->name('slot.simpan');
    Route::post('/slot/{slot}/status', 'slotStatus')->name('slot.status');
    Route::get('/konselor', 'konselor')->name('konselor');
    Route::post('/konselor/{konselor?}', 'konselorSimpan')->name('konselor.simpan');
    Route::post('/konselor/{konselor}/status', 'konselorStatus')->name('konselor.status');
    Route::get('/master-data', 'master')->name('master');
    Route::post('/master-data/{tabel}/{id?}', 'masterSimpan')->whereNumber('id')->name('master.simpan');
    Route::post('/master-data/{tabel}/{id}/status', 'masterStatus')->whereNumber('id')->name('master.status');
    Route::get('/audit-log', 'audit')->name('audit');
});
