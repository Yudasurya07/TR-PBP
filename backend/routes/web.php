<?php

use App\Http\Controllers\AcademicDocumentController;
use App\Http\Controllers\PaymentInvoiceController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Middleware\EnsureAcademicAdmin;
use App\Http\Middleware\EnsureAcademicUser;
use App\Livewire\Payments\AdminPaymentReviewPage;
use App\Livewire\Payments\StudentPaymentPage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'message' => 'SIAKAD API aktif.',
        'api' => '/api',
    ]);
});

Route::get('/pembayaran', StudentPaymentPage::class)
    ->middleware(EnsureAcademicUser::class)
    ->name('payments.student');

Route::get('/pembayaran/{invoiceId}/nota', [PaymentInvoiceController::class, 'download'])
    ->middleware(EnsureAcademicUser::class)
    ->name('payments.invoice');

Route::middleware(EnsureAcademicUser::class)->prefix('/dokumen')->name('documents.')->group(function () {
    Route::get('/krs/{krsId}/pdf', [AcademicDocumentController::class, 'downloadKrs'])->name('krs');
    Route::get('/khs/{krsId}/pdf', [AcademicDocumentController::class, 'downloadKhs'])->name('khs');
});

Route::middleware([EnsureAcademicUser::class, EnsureAcademicAdmin::class])
    ->prefix('/admin/pembayaran')
    ->name('payments.admin.')
    ->group(function () {
        Route::get('/', AdminPaymentReviewPage::class)->name('index');
        Route::get('/{paymentId}/bukti', [PaymentProofController::class, 'download'])->name('proof');
    });

Route::get('/logout', function () {
    return response()->view('auth.logout')->withCookie(cookie()->forget('siasat_token'));
})->name('logout');
