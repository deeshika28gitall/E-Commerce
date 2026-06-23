<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminCouponOfferController;
use App\Http\Controllers\Admin\AdminContactEnquiryController;
use App\Http\Controllers\Admin\AdminPageCmsController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminNewsletterCampaignController;
use App\Http\Controllers\Admin\AdminNewsletterSubscriberController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\ContactEnquiryController;
use App\Http\Controllers\CustomerPasswordResetController;
use App\Http\Controllers\CmsLiveContentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\LanguagePreferenceController;
use App\Http\Controllers\NewsletterSubscriberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/contact', [ContactEnquiryController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactEnquiryController::class, 'store'])->name('contact.store');
Route::post('/newsletter', [NewsletterSubscriberController::class, 'store'])->name('newsletter.store');
Route::get('/cms/live-content', [CmsLiveContentController::class, 'show'])->name('cms.live-content');
Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'storeForProduct'])->name('products.reviews.store');
Route::get('/login', fn () => redirect()->route('home')->with([
    'auth_open' => true,
    'auth_tab' => 'login',
]))->name('login');
Route::get('/register', fn () => redirect()->route('home')->with([
    'auth_open' => true,
    'auth_tab' => 'register',
]))->name('register');
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [CustomerPasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [CustomerPasswordResetController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [CustomerPasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [CustomerPasswordResetController::class, 'update'])->name('password.update');
});
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/collections/{gender}/{collection}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::post('/cart/buy-now', [CartController::class, 'buyNow'])->name('cart.buy-now');
Route::patch('/cart/{variant}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{variant}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/order-success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/language-settings', [LanguagePreferenceController::class, 'edit'])->name('language-settings.edit');
Route::post('/language-settings', [LanguagePreferenceController::class, 'update'])->name('language-settings.update');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])->name('checkout.place-order');
    Route::get('/account/wishlist', [WishlistController::class, 'index'])->name('account.wishlist');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/account/wishlist/{wishlistItem}', [WishlistController::class, 'destroy'])->name('account.wishlist.destroy');
    Route::post('/account/wishlist/{wishlistItem}/move-to-cart', [WishlistController::class, 'moveToCart'])->name('account.wishlist.move-to-cart');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/account/orders/{order}', [AccountController::class, 'showOrder'])->name('account.orders.show');
    Route::get('/account/orders/{order}/invoice', [AccountController::class, 'downloadInvoice'])->name('account.orders.invoice');
    Route::post('/account/orders/{order}/reorder', [AccountController::class, 'reorder'])->name('account.orders.reorder');
    Route::patch('/account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('account.orders.cancel');
    Route::post('/checkout/customer-info', [CheckoutController::class, 'updateCustomerInfo'])->name('checkout.customer-info.update');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->middleware('admin')->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}', [AdminCategoryController::class, 'show'])->name('categories.show');
        Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}', [AdminProductController::class, 'show'])->name('products.show');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::resource('/coupon-offers', AdminCouponOfferController::class);
        Route::get('/newsletter-campaigns', [AdminNewsletterCampaignController::class, 'index'])->name('newsletter-campaigns.index');
        Route::get('/newsletter-campaigns/create', [AdminNewsletterCampaignController::class, 'create'])->name('newsletter-campaigns.create');
        Route::post('/newsletter-campaigns', [AdminNewsletterCampaignController::class, 'store'])->name('newsletter-campaigns.store');
        Route::get('/newsletter-campaigns/{campaign}', [AdminNewsletterCampaignController::class, 'show'])->name('newsletter-campaigns.show');
        Route::delete('/newsletter-campaigns/{campaign}', [AdminNewsletterCampaignController::class, 'destroy'])->name('newsletter-campaigns.destroy');
        Route::post('/newsletter-campaigns/{campaign}/send', [AdminNewsletterCampaignController::class, 'send'])->name('newsletter-campaigns.send');
        Route::post('/newsletter-campaigns/test-send', [AdminNewsletterCampaignController::class, 'testSend'])->name('newsletter-campaigns.test-send');
        Route::get('/newsletter-subscribers', [AdminNewsletterSubscriberController::class, 'index'])->name('newsletter-subscribers.index');
        Route::get('/newsletter-subscribers/export', [AdminNewsletterSubscriberController::class, 'export'])->name('newsletter-subscribers.export');
        Route::get('/contact-enquiries', [AdminContactEnquiryController::class, 'index'])->name('contact-enquiries.index');
        Route::get('/contact-enquiries/{contactEnquiry}', [AdminContactEnquiryController::class, 'show'])->name('contact-enquiries.show');
        Route::patch('/contact-enquiries/{contactEnquiry}/read', [AdminContactEnquiryController::class, 'markRead'])->name('contact-enquiries.read');
        Route::patch('/contact-enquiries/{contactEnquiry}/replied', [AdminContactEnquiryController::class, 'markReplied'])->name('contact-enquiries.replied');
        Route::get('/pages', fn () => redirect()->route('admin.pages.show', 'homepage'))->name('pages.index');
        Route::get('/pages/{pageKey}', [AdminPageCmsController::class, 'show'])->name('pages.show');
        Route::post('/pages/{pageKey}/{sectionKey}', [AdminPageCmsController::class, 'update'])->name('pages.update');
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{review}', [AdminReviewController::class, 'show'])->name('reviews.show');
        Route::patch('/reviews/{review}/product', [AdminReviewController::class, 'updateProduct'])->name('reviews.product.update');
        Route::patch('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::patch('/reviews/{review}/unapprove', [AdminReviewController::class, 'unapprove'])->name('reviews.unapprove');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});
