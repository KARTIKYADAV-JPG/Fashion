<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public store routes
Route::get('/', [UserController::class, 'home']);
Route::get('collection', [UserController::class, 'allCollection']);
Route::get('product/{id}', [UserController::class, 'productDetail']);
Route::view('about', 'about');
Route::view('contact', 'contact');
Route::post('contact', [UserController::class, 'submitContact']);

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::view('register', 'register');
    Route::post('register', [AuthController::class, 'register']);
    Route::view('login', 'login')->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

// Logged-in customer routes
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    // Cart
    Route::get('cart', [UserController::class, 'cart']);
    Route::post('cart/add/{id}', [UserController::class, 'addToCart']);
    Route::put('cart/update/{id}', [UserController::class, 'updateQuantity']);
    Route::get('cart/remove/{id}', [UserController::class, 'removeItem']);

    // Checkout & orders
    Route::get('checkout', [CheckoutController::class, 'checkout']);
    Route::post('checkout', [CheckoutController::class, 'placeOrder']);
    Route::get('order-success/{id}', [CheckoutController::class, 'orderSuccess']);
    Route::get('my-orders', [OrderController::class, 'myOrders']);
    Route::get('my-orders/{id}', [OrderController::class, 'orderDetails']);
});

// Admin panel routes
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);

    // Categories
    Route::get('category', [AdminController::class, 'category']);
    Route::view('category/add-category', 'add-category');
    Route::post('category/add-category', [AdminController::class, 'addCategory']);
    Route::get('category/edit/{id}', [AdminController::class, 'showEditCategory']);
    Route::put('category/edit-category/{id}', [AdminController::class, 'editCategory']);
    Route::get('category/delete/{id}', [AdminController::class, 'deleteCategory']);

    // Products
    Route::get('product', [AdminController::class, 'product']);
    Route::get('product/add-product', [AdminController::class, 'showAddProduct']);
    Route::post('product/add-product', [AdminController::class, 'addProduct']);
    Route::get('product/edit/{id}', [AdminController::class, 'showEditProduct']);
    Route::put('product/edit-product/{id}', [AdminController::class, 'editProduct']);
    Route::get('product/delete/{id}', [AdminController::class, 'deleteProduct']);

    // Orders
    Route::get('orders', [AdminController::class, 'orders']);
    Route::get('orders/{id}', [AdminController::class, 'orderDetails']);
    Route::put('orders/status/{id}', [AdminController::class, 'updateOrderStatus']);
});