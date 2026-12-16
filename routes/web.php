<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VisitController::class, 'landing'])->name('landing');
Route::get('/kondisi-curug', [VisitController::class, 'conditionsPage'])->name('conditions');
Route::get('/menu-warung', [VisitController::class, 'menu'])->name('menu');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'auth.login')->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.submit');
    Route::view('/daftar', 'auth.register')->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/akun', [AuthController::class, 'profile'])->name('profile');
    Route::patch('/akun', [AuthController::class, 'update'])->name('profile.update');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/bukti-pengembalian/{refund}', [RefundController::class, 'download'])->name('refund.proof');

    Route::prefix('pengunjung')->name('pengunjung.')->middleware('role:pengunjung')->group(function () {
        Route::get('/', [VisitController::class, 'dashboard'])->name('home');
        Route::get('/kondisi-curug', [VisitController::class, 'conditionsPage'])->name('conditions');
        Route::get('/beli-tiket', [TicketController::class, 'create'])->name('book');
        Route::post('/beli-tiket', [TicketController::class, 'store'])->block()->name('book.store');
        Route::get('/tiket', [TicketController::class, 'index'])->name('tickets');
        Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::post('/tiket/{ticket}/qris-demo', [TicketController::class, 'completeDemoPayment'])->name('tickets.qris-demo');
        Route::get('/tiket/{ticket}/pdf', [TicketController::class, 'pdf'])->name('tickets.pdf');
        Route::post('/tiket/{ticket}/bukti', [TicketController::class, 'proof'])->name('tickets.proof');
        Route::post('/tiket/{ticket}/batal', [TicketController::class, 'cancel'])->name('tickets.cancel');
        Route::post('/tiket/{ticket}/pengembalian', [RefundController::class, 'request'])->name('tickets.refund');
        Route::get('/warung', [FoodController::class, 'index'])->name('food');
        Route::get('/warung/{stall}', [FoodController::class, 'stall'])->name('food.stall');
        Route::post('/warung/{stall}/keranjang', [FoodController::class, 'cart'])->block()->name('food.cart');
        Route::post('/warung/{stall}/pesan', [FoodController::class, 'checkout'])->block()->name('food.checkout');
        Route::get('/pesanan-warung/{foodOrder}', [FoodController::class, 'show'])->name('food.show');
        Route::get('/komentar', [CommentController::class, 'index'])->name('comments');
        Route::post('/komentar', [CommentController::class, 'store'])->name('comments.store');
    });

    Route::prefix('loket')->name('loket.')->middleware('role:loket')->group(function () {
        Route::get('/', [StaffController::class, 'dashboard'])->name('home');
        Route::get('/rekap', [TransactionController::class, 'listing'])->defaults('page', 'recap')->name('recap');
        Route::get('/rekap/pdf', [TransactionController::class, 'pdf'])->defaults('page', 'recap')->name('recap.pdf');
        Route::get('/pemesanan', [TransactionController::class, 'listing'])->defaults('page', 'bookings')->name('bookings');
        Route::get('/verifikasi', [TransactionController::class, 'listing'])->defaults('page', 'verify')->name('verify');
        Route::get('/transaksi/{ticket}', [TransactionController::class, 'detail'])->name('transactions.show');
        Route::get('/transaksi/{ticket}/bukti', [TransactionController::class, 'paymentProof'])->name('transactions.proof');
        Route::post('/transaksi/{ticket}/verifikasi', [TransactionController::class, 'verify'])->name('transactions.verify');
        Route::post('/transaksi/{ticket}/gunakan', [TransactionController::class, 'redeem'])->name('transactions.redeem');
        Route::get('/scan/{code}', [TransactionController::class, 'scan'])->middleware('signed')->name('scan');
        Route::get('/pengunjung', [StaffController::class, 'visitors'])->name('visitors');
    });

    Route::prefix('manajer')->name('manajer.')->middleware('role:manajer')->group(function () {
        Route::get('/', [StaffController::class, 'dashboard'])->name('home');
        Route::get('/penjualan', [TransactionController::class, 'listing'])->defaults('page', 'sales')->name('sales');
        Route::get('/penjualan/pdf', [TransactionController::class, 'pdf'])->defaults('page', 'sales')->name('sales.pdf');
        Route::get('/penjualan/excel', [TransactionController::class, 'excel'])->defaults('page', 'sales')->name('sales.excel');
        Route::get('/laporan', [TransactionController::class, 'listing'])->defaults('page', 'reports')->name('reports');
        Route::get('/laporan/pdf', [TransactionController::class, 'pdf'])->defaults('page', 'reports')->name('reports.pdf');
        Route::get('/laporan/excel', [TransactionController::class, 'excel'])->defaults('page', 'reports')->name('reports.excel');
        Route::get('/transaksi/{ticket}', [TransactionController::class, 'detail'])->name('transactions.show');
        Route::get('/transaksi/{ticket}/bukti', [TransactionController::class, 'paymentProof'])->name('transactions.proof');
        Route::get('/pengunjung', [StaffController::class, 'visitors'])->name('visitors');
        Route::get('/kategori-tiket', [CatalogController::class, 'tickets'])->name('catalog.tickets');
        Route::post('/kategori-tiket/{category?}', [CatalogController::class, 'saveTicket'])->name('catalog.tickets.save');
        Route::get('/warung', [CatalogController::class, 'food'])->name('catalog.food');
        Route::get('/warung/kelola/{stall?}', [CatalogController::class, 'stall'])->name('catalog.stall');
        Route::post('/warung/kelola/{stall?}', [CatalogController::class, 'saveStall'])->name('catalog.stall.save');
        Route::post('/warung/{stall}/menu/{product?}', [CatalogController::class, 'saveProduct'])->name('catalog.product.save');
        Route::get('/kondisi', [OperationsController::class, 'conditions'])->name('conditions');
        Route::post('/kondisi', [OperationsController::class, 'updateConditions'])->name('conditions.update');
        Route::get('/komentar', [CommentController::class, 'manage'])->name('comments');
        Route::post('/komentar/{comment}', [CommentController::class, 'reply'])->name('comments.reply');
        Route::get('/pengembalian', [RefundController::class, 'index'])->name('refunds');
        Route::patch('/pengembalian/{refund}', [RefundController::class, 'update'])->name('refunds.update');
        Route::get('/pengaturan', [OperationsController::class, 'settings'])->name('settings');
        Route::patch('/pengaturan', [OperationsController::class, 'updateSettings'])->name('settings.update');
    });
});
