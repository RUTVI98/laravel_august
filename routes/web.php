<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginRegisterController;

Route::middleware('guestuser:admin')->group(function () {
    Route::controller(LoginRegisterController::class)->group(function () {
        Route::get('/register', 'createregister')->name('register');
        Route::post('/register', 'register_error')->name('register_error');
        Route::get('/login', 'createlogin')->name('login');
        Route::post('/login', 'login_error')->name('login_error');
    });
});

Route::middleware('authuser:admin')->group(function () {
    Route::controller(LoginRegisterController::class)->group(function () {
        Route::get('/logout', 'logout')->name('logout');
    });
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::middleware('authuser:admin')->controller(CategoryController::class)->group(function () {
    Route::controller(CategoryController::class)->group(function () {
        Route::get('/category', 'index')->name('category_index');
        Route::post('/category/store', 'create')->name('category_store');
        Route::post('/category/update', 'update')->name('category_update');
        Route::get('/category/{id}', 'show')->name('category_show');
        Route::post('/category/delete', 'destroy')->name('category_delete');
        Route::post('/category/data', 'datatable')->name('category_data');
    });
});

Route::middleware('authuser:admin')->controller(ProductController::class)->group(function () {
    Route::controller(ProductController::class)->group(function () {
        Route::get('/product', 'index')->name('product');
        Route::post('/product/store', 'store')->name('product_store');
        Route::post('/product/update', 'update')->name('product_update');
        Route::get('/product/{id}', 'show')->name('product_show');
        Route::delete('/product/delete', 'destroy')->name('product_delete');
        Route::post('/product/datatable', 'datatable')->name('product_datatable');
        Route::post('/product/images', 'fetchImages')->name('product_images');
        Route::delete('/product/image/delete', 'deleteImage')->name('product_image_delete');
    });
});

