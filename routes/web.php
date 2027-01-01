<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RestaurantApprovalController;
use App\Http\Controllers\Admin\RestaurantManagementController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Admin\TransactionReportController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MenuFavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderCancellationController;
use App\Http\Controllers\OrderChatController;
use App\Http\Controllers\OrderChatInboxController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReorderController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RestaurantFavoriteController;
use App\Http\Controllers\RestaurantReviewController;
use App\Http\Controllers\ReviewReportController;
use App\Http\Controllers\Seller\CouponController;
use App\Http\Controllers\Seller\MenuItemController;
use App\Http\Controllers\Seller\MenuItemOptionController;
use App\Http\Controllers\Seller\OperatingHoursController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\PickupSlotController;
use App\Http\Controllers\Seller\RestaurantController as SellerRestaurantController;
use App\Http\Controllers\SellerDashboardController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportTicketController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', [RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/manifest.json', fn (): Response => response(file_get_contents(public_path('manifest.json')), 200, ['Content-Type' => 'application/manifest+json']));
Route::get('/sw.js', fn (): Response => response(file_get_contents(public_path('sw.js')), 200, ['Content-Type' => 'application/javascript']));
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/help', 'help')->name('help');
Route::view('/offline', 'offline')->name('offline');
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
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/register/restaurant', [RegisteredUserController::class, 'createSeller'])->name('register.restaurant');
    Route::post('/register/restaurant', [RegisteredUserController::class, 'storeSeller']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'role:seller,admin', 'verified'])->group(function (): void {
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'authenticate'])->name('two-factor.authenticate');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->get('/profile', function (): View {
    return view('profile.show', ['user' => auth()->user()]);
})->name('profile.show');
Route::middleware('auth')->group(function (): void {
    Route::get('/account/export', [AccountController::class, 'export'])->name('account.export');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
});

Route::middleware('auth')->prefix('support')->name('support.')->group(function (): void {
    Route::get('/', [SupportTicketController::class, 'index'])->name('index');
    Route::get('/create', [SupportTicketController::class, 'create'])->name('create');
    Route::post('/', [SupportTicketController::class, 'store'])->name('store');
    Route::get('/{ticket}', [SupportTicketController::class, 'show'])->name('show');
    Route::post('/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('reply');
});

Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::patch('/{notification}/read', [NotificationController::class, 'read'])->name('read');
    Route::patch('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
    Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::get('/preferences', [NotificationController::class, 'preferences'])->name('preferences');
    Route::patch('/preferences', [NotificationController::class, 'updatePreferences'])->name('preferences.update');
    Route::get('/vapid-public-key', [PushSubscriptionController::class, 'publicKey'])->name('vapid-public-key');
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
});

Route::middleware(['auth', 'role:seller', 'verified', 'two-factor-enabled', 'two-factor-authenticated'])->prefix('seller')->name('seller.')->group(function (): void {
    Route::get('/dashboard', SellerDashboardController::class)->name('dashboard');
    Route::patch('/menu-items/bulk', [MenuItemController::class, 'bulk'])->name('menu-items.bulk');
    Route::get('/menu-items/export/csv', [MenuItemController::class, 'export'])->name('menu-items.export');
    Route::post('/menu-items/import/csv', [MenuItemController::class, 'import'])->name('menu-items.import');
    Route::resource('menu-items', MenuItemController::class)
        ->except(['show'])
        ->names('menu-items');
    Route::get('/menu-items/{menuItem}/options', [MenuItemOptionController::class, 'index'])->name('menu-options.index');
    Route::post('/menu-items/{menuItem}/options', [MenuItemOptionController::class, 'store'])->name('menu-options.store');
    Route::patch('/menu-items/{menuItem}/options/{option}', [MenuItemOptionController::class, 'update'])->name('menu-options.update');
    Route::delete('/menu-items/{menuItem}/options/{option}', [MenuItemOptionController::class, 'destroy'])->name('menu-options.destroy');
    Route::patch('/restaurants/{restaurant}/availability', [SellerRestaurantController::class, 'updateAvailability'])
        ->name('restaurants.availability');
    Route::post('/restaurants/{restaurant}/image', [SellerRestaurantController::class, 'updateImage'])
        ->name('restaurants.image');
    Route::get('/restaurants/{restaurant}/hours', [OperatingHoursController::class, 'index'])->name('restaurants.hours');
    Route::post('/restaurants/{restaurant}/hours', [OperatingHoursController::class, 'update'])->name('restaurants.hours.update');
    Route::get('/restaurants/{restaurant}/pickup-slots', [PickupSlotController::class, 'index'])->name('restaurants.pickup-slots');
    Route::post('/restaurants/{restaurant}/pickup-slots', [PickupSlotController::class, 'store'])->name('restaurants.pickup-slots.store');
    Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/new-count', [SellerOrderController::class, 'newCount'])->name('orders.new-count');
    Route::patch('/orders/{order}', [SellerOrderController::class, 'update'])->name('orders.update');
    Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
    Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
});

Route::middleware(['auth', 'role:admin', 'verified', 'two-factor-enabled', 'two-factor-authenticated'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/restaurants', [RestaurantApprovalController::class, 'index'])->name('restaurants.index');
    Route::patch('/restaurants/{restaurant}', [RestaurantApprovalController::class, 'update'])->name('restaurants.update');
    Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
    Route::patch('/refunds/{refund}/approve', [RefundController::class, 'approve'])->name('refunds.approve');
    Route::patch('/refunds/{refund}/reject', [RefundController::class, 'reject'])->name('refunds.reject');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/suspend', [UserManagementController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/unsuspend', [UserManagementController::class, 'unsuspend'])->name('users.unsuspend');
    Route::get('/restaurants-management', [RestaurantManagementController::class, 'index'])->name('restaurants.management');
    Route::patch('/restaurants-management/{restaurant}/suspend', [RestaurantManagementController::class, 'suspend'])->name('restaurants.suspend');
    Route::patch('/restaurants-management/{restaurant}/unsuspend', [RestaurantManagementController::class, 'unsuspend'])->name('restaurants.unsuspend');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/reviews', [ReviewModerationController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{report}/resolve', [ReviewModerationController::class, 'resolve'])->name('reviews.resolve');
    Route::get('/reports/transactions', [TransactionReportController::class, 'index'])->name('reports.transactions');
    Route::get('/reports/transactions/export', [TransactionReportController::class, 'export'])->name('reports.transactions.export');
    Route::get('/support', [AdminSupportTicketController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [AdminSupportTicketController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [AdminSupportTicketController::class, 'reply'])->name('support.reply');
    Route::patch('/support/{ticket}/status', [AdminSupportTicketController::class, 'updateStatus'])->name('support.status');
});

Route::middleware(['auth', 'buyer', 'verified'])->group(function (): void {
    Route::get('/favorites', [MenuFavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{menuItem}', [MenuFavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{menuItem}', [MenuFavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/restaurant-favorites', [RestaurantFavoriteController::class, 'index'])->name('restaurant-favorites.index');
    Route::post('/restaurant-favorites/{restaurant}', [RestaurantFavoriteController::class, 'store'])->name('restaurant-favorites.store');
    Route::delete('/restaurant-favorites/{restaurant}', [RestaurantFavoriteController::class, 'destroy'])->name('restaurant-favorites.destroy');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items/{menuItem}', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:20,1')->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:order_number}/cancel', [OrderCancellationController::class, 'store'])->name('orders.cancel');
    Route::post('/orders/{order:order_number}/review', [RestaurantReviewController::class, 'store'])->middleware('throttle:10,1')->name('orders.review.store');
    Route::post('/orders/{order:order_number}/reorder', [ReorderController::class, 'store'])->name('orders.reorder');
    Route::post('/reviews/{review}/report', [ReviewReportController::class, 'store'])->middleware('throttle:10,1')->name('reviews.report');
});

Route::middleware(['auth', 'role:buyer,seller', 'verified'])->group(function (): void {
    Route::get('/chat', [OrderChatInboxController::class, 'index'])->name('orders.chat.inbox');
    Route::get('/orders/{order:order_number}/chat', [OrderChatController::class, 'show'])->name('orders.chat');
    Route::get('/orders/{order:order_number}/chat/messages', [OrderChatController::class, 'messages'])
        ->name('orders.chat.messages');
    Route::post('/orders/{order:order_number}/chat', [OrderChatController::class, 'store'])->name('orders.chat.store');
    Route::patch('/orders/{order:order_number}/chat/messages/{message}', [OrderChatController::class, 'update'])->name('orders.chat.update');
    Route::delete('/orders/{order:order_number}/chat/messages/{message}', [OrderChatController::class, 'destroy'])->name('orders.chat.destroy');
    Route::post('/orders/{order:order_number}/chat/typing', [OrderChatController::class, 'typing'])->name('orders.chat.typing');
    Route::get('/orders/{order:order_number}/chat/typing', [OrderChatController::class, 'typingStatus'])->name('orders.chat.typing-status');
});

Route::middleware(['auth', 'role:seller', 'verified', 'two-factor-enabled', 'two-factor-authenticated'])->group(function (): void {
    Route::post('/orders/{order}/reject', [OrderCancellationController::class, 'reject'])->name('seller.orders.reject');
});
