
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Gate;

// ==========================================
// AUTHENTICATION
// ==========================================

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ==========================================
// HALAMAN PUBLIK
// ==========================================

Route::get('/', function () {
    return view('pages.home');
})->name('home');

Route::get('/menu', [MenuController::class, 'index'])->name('menu');

Route::get('/testimoni', [TestimonialController::class, 'index'])
    ->name('testimoni');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

// Detail menu dapat dilihat publik
Route::get('/menus/{menu}', [MenuController::class, 'show'])
    ->name('menus.show');

// ==========================================
// CUSTOMER DAN PENGGUNA YANG LOGIN
// ==========================================

Route::middleware('auth')->group(function () {

    // Pesanan customer
    Route::get('/riwayat-pesanan', [OrderController::class, 'myOrders'])
        ->name('orders.history');

    Route::get('/orders/create', [OrderController::class, 'create'])
        ->name('orders.create');

    Route::post('/orders', [OrderController::class, 'store'])
        ->name('orders.store');

    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->name('orders.show');

    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->name('orders.cancel');

    // Pembayaran
    Route::post('/payments', [PaymentController::class, 'store'])
        ->name('payments.store');

    Route::get('/payments/{payment}', [PaymentController::class, 'show'])
        ->name('payments.show');

    // Testimoni milik customer
    Route::resource('testimonials', TestimonialController::class)
        ->only(['store', 'update', 'destroy']);
});

// ==========================================
// KHUSUS ADMIN
// ==========================================

Route::middleware(['auth', 'admin'])->group(function () {

    // Dashboard dan pengelolaan menu melalui AdminController
    Route::prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [AdminController::class, 'index'])
            ->name('dashboard');

        Route::put('/orders/{id}/status', [AdminController::class, 'updateOrderStatus'])
            ->name('orders.status');

        Route::post('/menus', [AdminController::class, 'storeMenu'])
            ->name('menus.store');

        Route::put('/menus/{id}', [AdminController::class, 'updateMenu'])
            ->name('menus.update');

        Route::delete('/menus/{id}', [AdminController::class, 'destroyMenu'])
            ->name('menus.destroy');
    });

    // CRUD kategori
    Route::resource('categories', CategoryController::class)
        ->except(['create', 'edit']);

    Route::post('categories/{id}/restore', [CategoryController::class, 'restore'])
        ->name('categories.restore');

    // CRUD menu melalui MenuController
    Route::resource('menus', MenuController::class)
        ->except(['index', 'create', 'edit', 'show']);

    Route::post('menus/{id}/restore', [MenuController::class, 'restore'])
        ->name('menus.restore');

    // Pengelolaan seluruh pesanan oleh admin
    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');

    Route::put('/orders/{id}', [OrderController::class, 'update'])
        ->name('orders.update');

    Route::delete('/orders/{id}', [OrderController::class, 'destroy'])
        ->name('orders.destroy');

    Route::post('/orders/{id}/restore', [OrderController::class, 'restore'])
        ->name('orders.restore');

    // Pengelolaan pembayaran oleh admin
    Route::get('/payments', [PaymentController::class, 'index'])
        ->name('payments.index');

    Route::put('/payments/{id}', [PaymentController::class, 'update'])
        ->name('payments.update');

    Route::delete('/payments/{id}', [PaymentController::class, 'destroy'])
        ->name('payments.destroy');

    Route::post('/payments/{id}/restore', [PaymentController::class, 'restore'])
        ->name('payments.restore');
});

// ==========================================
// HALAMAN TIDAK DITEMUKAN
// ==========================================

Route::fallback(function () {
    return response('<h1>404 - Page Not Found</h1>', 404);
});
