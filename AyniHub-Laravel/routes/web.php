<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\YapeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/chatbot', [ChatbotController::class, 'reply'])->middleware('throttle:chatbot')->name('chatbot');


Route::middleware('guest')->group(function () {
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('login');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');


Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
Route::get('/productos/{product}', [ProductController::class, 'show'])->name('products.show');

Route::middleware(['auth', 'active'])->group(function () {
   
    Route::middleware('role:productor')->group(function () {
        Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
        
        Route::match(['put', 'post'], '/productos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::delete('/productos/{product}/imagenes/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');

        Route::post('/perfil/yape', [YapeController::class, 'update'])->name('yape.update');
        Route::delete('/perfil/yape', [YapeController::class, 'destroy'])->name('yape.destroy');
    });

   
    Route::get('/productos/{product}/yape', [YapeController::class, 'show'])->middleware('role:comprador')->name('yape.show');

    
    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/pedidos', [OrderController::class, 'store'])->middleware('role:comprador')->name('orders.store');
    Route::patch('/pedidos/{order}/estado', [OrderController::class, 'updateStatus'])->name('orders.status');

    
    Route::get('/panel/dashboard', [PanelController::class, 'dashboard'])->name('panel.dashboard');

    Route::middleware('role:gestor')->group(function () {
        Route::get('/panel/resumen', [PanelController::class, 'resumen'])->name('panel.summary');
        Route::get('/panel/usuarios', [PanelController::class, 'usuarios'])->name('panel.users');
        Route::patch('/admin/usuarios/{user}/estado', [AdminController::class, 'setActive'])->name('admin.users.active');
        Route::patch('/admin/usuarios/{user}/verificacion', [AdminController::class, 'setVerified'])->name('admin.users.verified');
        Route::get('/admin/reportes/pedidos.csv', [AdminController::class, 'ordersReport'])->name('admin.report.orders');
    });
});
