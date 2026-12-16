<?php

use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\AttemptController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CatalogEditorController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\SessionController;
use App\Models\PublicCatalogCase;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/tutorial', 'tutorial')->name('tutorial');
Route::get('/app', [AppReleaseController::class, 'show'])->name('app.show');
Route::get('/app/download', [AppReleaseController::class, 'download'])->name('app.download');
Route::get('/ebook', [BookController::class, 'index'])->name('book.index');
Route::get('/ebook/{version}/{number}', [BookController::class, 'show'])->whereNumber('number')->name('book.show');
Route::get('/gambar-buku/{version}/{number}', [BookController::class, 'image'])->whereNumber('number')->name('book.image');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SessionController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [SessionController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/daftar', [SessionController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [SessionController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [SessionController::class, 'logout'])->name('logout');
    Route::get('/kelas', [ClassroomController::class, 'index'])->name('portal');
    Route::post('/kelas', [ClassroomController::class, 'store'])->name('classes.store');
    Route::post('/kelas/gabung', [ClassroomController::class, 'join'])->middleware('throttle:12,1')->name('classes.join');
    Route::post('/kelas/{classroom}/mahasiswa', [ClassroomController::class, 'addStudent'])->name('classes.students.store');
    Route::delete('/kelas/{classroom}/mahasiswa/{student}', [ClassroomController::class, 'removeStudent'])->name('classes.students.destroy');
    Route::delete('/kelas/{classroom}/tamu/{guest}', [ClassroomController::class, 'removeGuest'])->name('classes.guests.destroy');
    Route::post('/kelas/{classroom}/kode', [ClassroomController::class, 'rotate'])->name('classes.rotate');
    Route::post('/kelas/{classroom}/tugas', [ClassroomController::class, 'assignment'])->name('assignments.store');
    Route::put('/tugas/{assignment}', [ClassroomController::class, 'updateAssignment'])->name('assignments.update');
    Route::delete('/tugas/{assignment}', [ClassroomController::class, 'destroyAssignment'])->name('assignments.destroy');
    Route::get('/tugas/{assignment}/hasil', [ClassroomController::class, 'results'])->name('assignments.results');
    Route::post('/tugas/{assignment}/mulai', [AttemptController::class, 'start'])->name('attempt.start');
    Route::get('/sesi/{attempt}/halaman/{number}', [AttemptController::class, 'read'])->whereNumber('number')->name('attempt.read');
    Route::post('/sesi/{attempt}/jawab', [AttemptController::class, 'answer'])->name('attempt.answer');
    Route::post('/sesi/{attempt}/kirim', [AttemptController::class, 'submit'])->name('attempt.submit');
    Route::get('/sesi/{attempt}/hasil', [AttemptController::class, 'result'])->name('attempt.result');
    Route::get('/konten', [EditorController::class, 'index'])->name('editor.index');
    Route::post('/konten/baru', [EditorController::class, 'storeNew'])->name('editor.store');
    Route::post('/konten/{version}/draf', [EditorController::class, 'draft'])->name('editor.draft');
    Route::get('/konten/{version}/halaman/{number}', [EditorController::class, 'show'])->whereNumber('number')->name('editor.show');
    Route::post('/konten/{version}/halaman/tambah', [EditorController::class, 'addPage'])->name('editor.page.add');
    Route::post('/konten/{version}/halaman/{number}', [EditorController::class, 'upload'])->whereNumber('number')->name('editor.upload');
    Route::put('/konten/{version}/halaman/{number}/tautan', [EditorController::class, 'updateLinks'])->whereNumber('number')->name('editor.links');
    Route::post('/konten/{version}/terbit', [EditorController::class, 'publish'])->name('editor.publish');
    Route::post('/konten/{version}/visibilitas', [EditorController::class, 'toggleHidden'])->name('editor.visibility');
    Route::delete('/konten/{version}', [EditorController::class, 'destroy'])->name('editor.destroy');
    Route::get('/konten/aplikasi', [AppReleaseController::class, 'index'])->name('editor.app.index');
    Route::post('/konten/aplikasi', [AppReleaseController::class, 'store'])->name('editor.app.store');
    Route::post('/konten/aplikasi/{id}/aktifkan', [AppReleaseController::class, 'activate'])->name('editor.app.activate');
    Route::delete('/konten/aplikasi/{id}', [AppReleaseController::class, 'destroy'])->name('editor.app.destroy');
});

Route::middleware(['auth', 'can:manage,'.PublicCatalogCase::class])->prefix('latihan')->name('practice.')->group(function () {
    Route::get('/', [CatalogEditorController::class, 'index'])->name('index');
    Route::post('/', [CatalogEditorController::class, 'store'])->name('store');
    Route::get('/{case}', [CatalogEditorController::class, 'show'])->name('show');
    Route::put('/{case}', [CatalogEditorController::class, 'update'])->name('update');
    Route::delete('/{case}', [CatalogEditorController::class, 'destroy'])->name('destroy');
    Route::post('/{case}/terbit', [CatalogEditorController::class, 'publish'])->name('publish');
    Route::post('/{case}/tarik', [CatalogEditorController::class, 'withdraw'])->name('withdraw');
});
