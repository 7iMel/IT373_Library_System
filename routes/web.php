<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->name('register.store');
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/books', [BookController::class, 'index'])->name('books.index');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
    Route::post('/books', [BookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::patch('/books/{book}', [BookController::class, 'update']);
    Route::delete('/books/{book}/cover', [BookController::class, 'removeCover'])->name('books.cover.destroy');
    Route::patch('/books/{book}/archive', [BookController::class, 'archive'])->name('books.archive');
    Route::patch('/books/{book}/restore', [BookController::class, 'restore'])->name('books.restore');
    Route::post('/books/{book}/copies', [BookController::class, 'addCopy'])->name('books.copies.store');
    Route::patch('/copies/{copy}/status', [BookController::class, 'updateCopyStatus'])->name('copies.status.update');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
});

Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/reading-history', [ProfileController::class, 'history'])->name('profile.history');
    Route::get('/recommendations', [ProfileController::class, 'recommendations'])->name('profile.recommendations');
    Route::get('/notifications', [ProfileController::class, 'notifications'])->name('profile.notifications');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/books/{book}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::post('/books/{book}/borrow', [LoanController::class, 'borrow'])->name('loans.borrow');
    Route::patch('/loans/{loan}/renew', [LoanController::class, 'renew'])->name('loans.renew');
    Route::patch('/loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');
    Route::get('/my-loans', [LoanController::class, 'index'])->name('loans.index');

    Route::get('/my-reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/books/{book}/reserve', [ReservationController::class, 'store'])->name('reservations.store');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    Route::get('/my-fines', [FineController::class, 'index'])->name('fines.index');
    Route::post('/notifications/read-all', function () {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    })->name('notifications.read-all');
});

Route::middleware(['auth', 'admin'])->patch('/fines/{fine}', [FineController::class, 'update'])
    ->name('fines.update');

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/scan', [ScanController::class, 'page'])->name('admin.scan');
    Route::post('/scan', [ScanController::class, 'process'])->name('admin.scan.process');
    Route::get('/copies/{copy}/qr', [ScanController::class, 'qr'])->name('admin.copies.qr');
    Route::get('/copies/{copy}/label', [ScanController::class, 'label'])->name('admin.copies.label');
    Route::get('/loans', [LoanController::class, 'adminIndex'])->name('admin.loans');
    Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');
    Route::get('/members', [MemberController::class, 'index'])->name('admin.members.index');
    Route::patch('/members/{member}/role', [MemberController::class, 'updateRole'])->name('admin.members.role');
    Route::patch('/members/{member}/deactivate', [MemberController::class, 'deactivate'])->name('admin.members.deactivate');
    Route::patch('/members/{member}/activate', [MemberController::class, 'activate'])->name('admin.members.activate');
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
    Route::get('/reports/overdue.csv', [ReportController::class, 'exportOverdue'])->name('admin.reports.overdue.csv');
    Route::get('/activity', [AdminController::class, 'activity'])->name('admin.activity');
});
