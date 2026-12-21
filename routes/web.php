<?php

use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AgendaMediaController;
use App\Http\Controllers\AnnouncementMediaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsCoverImageController;
use App\Http\Controllers\PublishedAgendaController;
use App\Http\Controllers\PublishedAnnouncementController;
use App\Http\Controllers\PublishedNewsController;
use App\Http\Controllers\PublishedServiceController;
use App\Http\Controllers\ServiceDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/agenda', [PublishedAgendaController::class, 'index'])->name('public.agendas.index');
Route::get('/agenda/{agenda}/gambar', [AgendaMediaController::class, 'publicImage'])->name('public.agendas.image');
Route::get('/agenda/{agenda}', [PublishedAgendaController::class, 'show'])->name('public.agendas.show');
Route::get('/berita/{news:slug}', [PublishedNewsController::class, 'show'])->name('public.news.show');
Route::get('/layanan', [PublishedServiceController::class, 'index'])->name('public.services.index');
Route::get('/layanan/{service}/dokumen/{document}', [ServiceDocumentController::class, 'publicFile'])->name('public.services.document');
Route::get('/layanan/{service}', [PublishedServiceController::class, 'show'])->name('public.services.show');
Route::get('/pengumuman', [PublishedAnnouncementController::class, 'index'])->name('public.announcements.index');
Route::get('/pengumuman/{announcement:slug}', [PublishedAnnouncementController::class, 'show'])->name('public.announcements.show');
Route::get('/pengumuman/{announcement:slug}/berkas/{asset}', [AnnouncementMediaController::class, 'publicFile'])->name('public.announcements.file');

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/admin/login', [LoginController::class, 'store'])
        ->middleware('throttle:admin-login')
        ->name('admin.login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/admin', [DashboardController::class, 'index'])
        ->middleware('role:super-admin,administrator,editor')
        ->name('admin.dashboard');

    Route::post('/admin/logout', [LoginController::class, 'destroy'])
        ->name('admin.logout');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super-admin'])
    ->group(function (): void {
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');

        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super-admin,administrator,editor'])
    ->group(function (): void {
        Route::resource('news', NewsController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super-admin,administrator,editor'])
    ->group(function (): void {
        Route::post('news/{news}/submit-review', [NewsController::class, 'submitForReview'])
            ->name('news.submit-review');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:administrator,super-admin'])
    ->group(function (): void {
        Route::post('news/{news}/request-revision', [NewsController::class, 'requestRevision'])
            ->name('news.request-revision');

        Route::post('news/{news}/publish', [NewsController::class, 'publish'])
            ->name('news.publish');

        Route::post('news/{news}/archive', [NewsController::class, 'archive'])
            ->name('news.archive');

        Route::post('news/{news}/reopen', [NewsController::class, 'reopen'])
            ->name('news.reopen');
    });

Route::get('/admin/news/{news}/preview', [NewsController::class, 'preview'])
    ->middleware(['auth', 'role:super-admin,administrator,editor'])
    ->name('admin.news.preview');

Route::get('/admin/news/{news}/cover-image', [NewsCoverImageController::class, 'forReview'])
    ->middleware(['auth', 'role:super-admin,administrator,editor'])
    ->name('admin.news.cover-image');

Route::get('/media/{media}/image', [NewsCoverImageController::class, 'publicImage'])
    ->name('media.public-image');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator,editor'])->group(function (): void {
    Route::resource('announcements', AnnouncementController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::get('announcements/{announcement}/files/{asset}', [AnnouncementMediaController::class, 'privateFile'])->name('announcements.file');
    Route::post('announcements/{announcement}/submit-review', [AnnouncementController::class, 'submitForReview'])->name('announcements.submit-review');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator'])->group(function (): void {
    Route::post('announcements/{announcement}/request-revision', [AnnouncementController::class, 'requestRevision'])->name('announcements.request-revision');
    Route::post('announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');
    Route::post('announcements/{announcement}/archive', [AnnouncementController::class, 'archive'])->name('announcements.archive');
    Route::post('announcements/{announcement}/reopen', [AnnouncementController::class, 'reopen'])->name('announcements.reopen');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator,editor'])->group(function (): void {
    Route::resource('agendas', AgendaController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::get('agendas/{agenda}/image', [AgendaMediaController::class, 'privateImage'])->name('agendas.image');
    Route::post('agendas/{agenda}/submit-review', [AgendaController::class, 'submitForReview'])->name('agendas.submit-review');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator'])->group(function (): void {
    Route::post('agendas/{agenda}/request-revision', [AgendaController::class, 'requestRevision'])->name('agendas.request-revision');
    Route::post('agendas/{agenda}/publish', [AgendaController::class, 'publish'])->name('agendas.publish');
    Route::post('agendas/{agenda}/archive', [AgendaController::class, 'archive'])->name('agendas.archive');
    Route::post('agendas/{agenda}/reopen', [AgendaController::class, 'reopen'])->name('agendas.reopen');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator,editor'])->group(function (): void {
    Route::resource('services', ServiceController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::get('services/{service}/documents/{media}', [ServiceDocumentController::class, 'privateFile'])->name('services.document');
    Route::post('services/{service}/submit-review', [ServiceController::class, 'submitForReview'])->name('services.submit-review');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super-admin,administrator'])->group(function (): void {
    Route::post('services/{service}/request-revision', [ServiceController::class, 'requestRevision'])->name('services.request-revision');
    Route::post('services/{service}/publish', [ServiceController::class, 'publish'])->name('services.publish');
    Route::post('services/{service}/archive', [ServiceController::class, 'archive'])->name('services.archive');
    Route::post('services/{service}/reopen', [ServiceController::class, 'reopen'])->name('services.reopen');
});
