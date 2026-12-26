<?php

use App\Http\Controllers\Admin\RestaurantApprovalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MenuFavoriteController;
use App\Http\Controllers\OrderChatController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\Seller\MenuItemController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\RestaurantController as SellerRestaurantController;
use App\Http\Controllers\SellerDashboardController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/restaurants/{restaurant:slug}', [RestaurantController::class, 'show'])->name('restaurants.show');
Route::post('/language', function (Request $request): RedirectResponse {
    $validated = $request->validate([
        'locale' => ['required', 'in:id,en'],
    ]);

    $request->session()->put('locale', $validated['locale']);

    return back();
})->name('language.update');

Route::post('/payments/midtrans/notification', PaymentWebhookController::class)
    ->name('midtrans.notification');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/register/restaurant', [RegisteredUserController::class, 'createSeller'])->name('register.restaurant');
    Route::post('/register/restaurant', [RegisteredUserController::class, 'storeSeller']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->get('/profile', function (): View {
    return view('profile.show', ['user' => auth()->user()]);
})->name('profile.show');

Route::middleware(['auth', 'role:seller'])->prefix('seller')->name('seller.')->group(function (): void {
    Route::get('/dashboard', SellerDashboardController::class)->name('dashboard');
    Route::resource('menu-items', MenuItemController::class)
        ->except(['show'])
        ->names('menu-items');
    Route::patch('/restaurants/{restaurant}/availability', [SellerRestaurantController::class, 'updateAvailability'])
        ->name('restaurants.availability');
    Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}', [SellerOrderController::class, 'update'])->name('orders.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', function (): View {
        return view('dashboards.admin');
    })->name('dashboard');
    Route::get('/restaurants', [RestaurantApprovalController::class, 'index'])->name('restaurants.index');
    Route::patch('/restaurants/{restaurant}', [RestaurantApprovalController::class, 'update'])->name('restaurants.update');
});

Route::middleware(['auth', 'buyer'])->group(function (): void {
    Route::get('/favorites', [MenuFavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{menuItem}', [MenuFavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{menuItem}', [MenuFavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items/{menuItem}', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
});

Route::middleware(['auth', 'role:buyer,seller'])->group(function (): void {
    Route::get('/orders/{order:order_number}/chat', [OrderChatController::class, 'show'])->name('orders.chat');
    Route::get('/orders/{order:order_number}/chat/messages', [OrderChatController::class, 'messages'])
        ->name('orders.chat.messages');
    Route::post('/orders/{order:order_number}/chat', [OrderChatController::class, 'store'])->name('orders.chat.store');
});
