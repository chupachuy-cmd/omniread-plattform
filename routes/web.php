<?php

use App\Http\Controllers\AdminViewModeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('books.index')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth'])->group(function (): void {
    Route::post('/admin/view-mode', AdminViewModeController::class)
        ->name('admin.view-mode.update');

    Route::get('/books', [BookController::class, 'index'])
        ->name('books.index');
    Route::get('/books/create', [BookController::class, 'create'])
        ->name('books.create');
    Route::post('/books', [BookController::class, 'store'])
        ->name('books.store');
    Route::get('/books/{book}', [BookController::class, 'show'])
        ->name('books.show');

    Route::patch('/books/{book}/status', [BookController::class, 'updateStatus'])
        ->name('books.status.update');
    Route::post('/books/{book}/deliverables', [BookController::class, 'storeDeliverable'])
        ->name('books.deliverables.store');
    Route::get('/books/{book}/files/{bookFile}/download', [BookController::class, 'downloadSourceFile'])
        ->scopeBindings()
        ->name('books.files.download');

    Route::get('/deliverables/{deliverable}/download', [BookController::class, 'downloadDeliverable'])
        ->name('deliverables.download');

    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');
    Route::get('/books/{book}/order/create', [OrderController::class, 'create'])
        ->name('orders.create');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->name('orders.show');
    Route::post('/books/{book}/order', [OrderController::class, 'store'])
        ->name('orders.store');
    Route::post('/orders/{order}/quote/accept', [OrderController::class, 'acceptQuote'])
        ->name('orders.quote.accept');
    Route::get('/orders/{order}/quote/print', [OrderController::class, 'printQuote'])
        ->name('orders.quote.print');

    Route::post('/orders/{order}/invoice', [InvoiceController::class, 'store'])
        ->name('invoices.store');
    Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])
        ->name('invoices.void');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])
        ->name('invoices.print');

    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])
        ->name('payments.store');
    Route::get('/receipts/{receipt}', [PaymentController::class, 'receipt'])
        ->name('receipts.show');

    Route::post('/orders/{order}/documents', [DocumentController::class, 'store'])
        ->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');
    Route::post('/documents/{document}/review', [DocumentController::class, 'review'])
        ->name('documents.review');
});
