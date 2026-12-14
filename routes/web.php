<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\MyOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SePayWebhookController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\CheckRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard', ['title' => 'Dashboard']);
    })->name('dashboard');

    Route::get('users', [UserController::class, 'index'])
        ->name('users.index')
        ->middleware(CheckRole::class.':admin');

    Route::resource('users', UserController::class)
        ->only(['show', 'edit', 'update'])
        ->middleware(CheckRole::class.':admin');

    Route::resource('orders', OrderController::class)
        ->only(['index', 'show', 'edit', 'update'])
        ->middleware(CheckRole::class.':admin,editor');

    Route::resource('products', ProductController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy', 'index'])
        ->middleware(CheckRole::class.':admin,editor');

    Route::resource('categories', CategoryController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->middleware(CheckRole::class.':admin,editor');

    Route::resource('my-orders', MyOrderController::class)
        ->only(['index', 'show', 'create', 'store'])
        ->parameters(['my-orders' => 'order']);
    Route::patch('/my-orders/{order}/cancel', [MyOrderController::class, 'cancel'])
        ->name('my-orders.cancel');
    Route::get('/my-orders/{order}/pay', [MyOrderController::class, 'pay'])
        ->name('my-orders.pay');
    Route::get('/my-orders/{order}/payment-status', [MyOrderController::class, 'paymentStatus'])
        ->name('my-orders.payment-status');
    Route::post('/my-orders/{order}/simulate-sepay', [MyOrderController::class, 'simulateSePay'])
        ->name('my-orders.simulate-sepay');
    Route::post('/my-orders/{order}/payment-return', [MyOrderController::class, 'paymentReturn'])
        ->name('my-orders.payment-return');

    Route::get('/chatbot/history', [ChatbotController::class, 'history'])
        ->name('chatbot.history');
    Route::post('/chatbot/ask', [ChatbotController::class, 'ask'])
        ->middleware('throttle:10,1')
        ->name('chatbot.ask');
});

Route::post('/api/sepay/webhook', [SePayWebhookController::class, 'handle'])
    ->name('sepay.webhook');

Route::get('storage/{path}', function ($path) {
    $filePath = storage_path('app/public/'.$path);
    if (! file_exists($filePath)) {
        abort(404);
    }

    return response()->file($filePath);
})->where('path', '.*');

require __DIR__.'/auth.php';
