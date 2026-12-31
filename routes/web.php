<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuotationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'verified'])
    ->prefix('customers')
    ->name('customers.')
    ->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::patch('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::patch('/{customer}/transfer', [CustomerController::class, 'transfer'])->name('transfer');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('products')
    ->name('products.')
    ->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::patch('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('quotations')
    ->name('quotations.')
    ->group(function () {
        Route::get('/', [QuotationController::class, 'index'])->name('index');
        Route::get('/create', [QuotationController::class, 'create'])->name('create');
        Route::post('/', [QuotationController::class, 'store'])->name('store');
        Route::get('/{quotation}/edit', [QuotationController::class, 'edit'])->whereUuid('quotation')->name('edit');
        Route::match(['put', 'patch'], '/{quotation}', [QuotationController::class, 'update'])->whereUuid('quotation')->name('update');
        Route::post('/{quotation}/submit', [QuotationController::class, 'submit'])->whereUuid('quotation')->name('submit');
        Route::post('/{quotation}/approve', [QuotationController::class, 'approve'])->whereUuid('quotation')->name('approve');
        Route::post('/{quotation}/reject', [QuotationController::class, 'reject'])->whereUuid('quotation')->name('reject');
        Route::post('/{quotation}/send', [QuotationController::class, 'send'])->whereUuid('quotation')->name('send');
        Route::post('/{quotation}/accept', [QuotationController::class, 'accept'])->whereUuid('quotation')->name('accept');
        Route::post('/{quotation}/decline', [QuotationController::class, 'decline'])->whereUuid('quotation')->name('decline');
        Route::post('/{quotation}/revise', [QuotationController::class, 'revise'])->whereUuid('quotation')->name('revise');
        Route::post('/{quotation}/clone', [QuotationController::class, 'clone'])->whereUuid('quotation')->name('clone');
        Route::get('/{quotation}/export', [QuotationController::class, 'export'])->whereUuid('quotation')->name('export');
        Route::get('/{quotation}', [QuotationController::class, 'show'])->whereUuid('quotation')->name('show');
    });

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('users')
    ->name('users.')
    ->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::patch('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [UserController::class, 'updateStatus'])->name('status');
        Route::patch('/{user}/password', [UserController::class, 'resetPassword'])->name('password');
    });

require __DIR__.'/settings.php';
