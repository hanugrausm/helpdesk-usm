<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TicketApiController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'tickets.index'))->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware(['throttle:5,1', 'log.akses'])->name('login.store');
});

Route::middleware(['auth', 'log.akses', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'home'])->name('dashboard');
    // Contoh RBAC pada slide 11. URL tetap diperiksa meskipun menu disembunyikan.
    Route::get('/admin-panel', [DashboardController::class, 'index'])->middleware('cek.role:admin')->name('admin.panel');
    Route::get('/petugas', [DashboardController::class, 'index'])->middleware('cek.role:petugas')->name('petugas.panel');
    Route::get('/profil', [DashboardController::class, 'profile'])->name('profile');
    Route::get('/profil-pelapor', fn () => to_route('profile'))->name('tickets.profil');
    Route::put('/profil', [DashboardController::class, 'updateProfile'])->name('profile.update');
    Route::view('/panduan', 'guide')->name('guide');
    Route::get('/notifikasi', [DashboardController::class, 'alerts'])->name('alerts');
    Route::post('/notifikasi/dibaca', [DashboardController::class, 'markRead'])->name('alerts.read');

    Route::middleware('cek.role:mahasiswa')->group(function () {
        Route::resource('tickets', TicketController::class)->except(['index', 'show']);
    });
    Route::post('/tickets/{ticket}/konfirmasi', [WorkflowController::class, 'confirm'])->name('tickets.confirm');
    Route::resource('tickets', TicketController::class)->only(['index', 'show']);
    Route::post('/tickets/{ticket}/komentar', [WorkflowController::class, 'comment'])->name('tickets.comment');
    Route::get('/tickets/{ticket}/lampiran', [TicketController::class, 'attachment'])->name('tickets.attachment');
    Route::patch('/tickets/{ticket}/proses', [WorkflowController::class, 'handle'])
        ->middleware('cek.role:petugas')->name('tickets.handle');

    Route::prefix('admin')->name('admin.')->middleware('cek.role:admin')->group(function () {
        Route::patch('/tickets/{ticket}/tugaskan', [WorkflowController::class, 'assign'])->name('assign');
        Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
        Route::post('/pengguna', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/pengguna/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/pengguna/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
        Route::patch('/pengguna/{user}/pulihkan', [AdminController::class, 'restoreUser'])->name('users.restore');
        Route::get('/kategori', [AdminController::class, 'categories'])->name('categories');
        Route::post('/kategori', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('/kategori/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/kategori/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');
        Route::get('/laporan', [AdminController::class, 'report'])->name('report');
        Route::get('/laporan/csv', [AdminController::class, 'csv'])->name('csv');
        Route::get('/log', [AdminController::class, 'logs'])->name('logs');
        Route::get('/sistem', [SystemController::class, 'index'])->name('system');
        Route::put('/sistem', [SystemController::class, 'update'])->name('system.update');
        Route::post('/sistem/backup', [SystemController::class, 'backup'])->middleware('throttle:3,1')->name('system.backup');
        Route::post('/sistem/restore', [SystemController::class, 'restore'])->middleware('throttle:3,1')->name('system.restore');
    });

    Route::view('/mvp', 'mvp.index')->name('mvp.index');
    Route::get('/mvvm', [TicketController::class, 'vue'])->name('mvvm.index');
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/tickets', [TicketApiController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketApiController::class, 'show'])->name('tickets.show');
        Route::post('/tickets',[TicketApiController::class, 'store'])->middleware('cek.role:mahasiswa')->name('tickets.store');
    });
});
