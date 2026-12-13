<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\ClassroomGuestController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequirePortalUser;
use Illuminate\Support\Facades\Route;

Route::name('api.')->middleware('throttle:120,1,molecular-api:')->group(function () {
    Route::post('/token', [SessionController::class, 'token'])->middleware('throttle:10,1,molecular-token:')->name('token');
    Route::prefix('guest')->name('guest.')->group(function () {
        Route::post('/join', [ClassroomGuestController::class, 'join'])->middleware('throttle:8,1,molecular-guest-join:')->name('join');
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/assignments', [ClassroomGuestController::class, 'assignments'])->name('assignments');
            Route::get('/assignments/{assignment}/case', [ClassroomGuestController::class, 'show'])->name('case');
            Route::get('/assignments/{assignment}/pages/{number}/image', [ClassroomGuestController::class, 'image'])->whereNumber('number')->name('image');
            Route::post('/assignments/{assignment}/sync', [ClassroomGuestController::class, 'sync'])->name('sync');
        });
    });
    Route::middleware(['auth:sanctum', RequirePortalUser::class])->group(function () {
        Route::get('/book-versions', [BookController::class, 'versions'])->name('versions');
        Route::get('/book-versions/{version}/cases', [BookController::class, 'cases'])->name('cases');
        Route::get('/book-versions/{version}/cases/{caseId}', [BookController::class, 'caseDetail'])->name('case');
        Route::get('/book-versions/{version}/pages/{number}/image', [BookController::class, 'image'])->whereNumber('number')->name('book.image');
        Route::delete('/token', [SessionController::class, 'revoke'])->name('token.revoke');
        Route::post('/classes', [ClassroomController::class, 'store'])->name('classes.store');
        Route::post('/classes/join', [ClassroomController::class, 'join'])->middleware('throttle:12,1,molecular-student-join:')->name('classes.join');
        Route::post('/classes/{classroom}/assignments', [ClassroomController::class, 'assignment'])->name('assignments.store');
        Route::get('/me/assignments', [ClassroomController::class, 'assignments'])->name('assignments.mine');
        Route::get('/assignments/{assignment}/results', [ClassroomController::class, 'results'])->name('assignments.results');
        Route::post('/assignments/{assignment}/attempts', [AttemptController::class, 'start'])->name('attempt.start');
        Route::post('/assignments/{assignment}/sync', [AttemptController::class, 'sync'])->name('attempt.sync');
        Route::post('/attempts/{attempt}/answers', [AttemptController::class, 'answer'])->name('attempt.answer');
        Route::post('/attempts/{attempt}/submit', [AttemptController::class, 'submit'])->name('attempt.submit');
    });
});

Route::prefix('catalog/v1/cases')->name('api.catalog.')->middleware('throttle:120,1,catalog:')->group(function () {
    Route::get('/', [PublicCatalogController::class, 'index'])->name('index');
    Route::prefix('{caseId}/revisions/{revision}')->where(['revision' => '[1-9][0-9]{0,8}'])->group(function () {
        Route::get('/', [PublicCatalogController::class, 'package'])->name('package');
        Route::get('pages/{pageId}/image', [PublicCatalogController::class, 'image'])->name('image');
    });
});
