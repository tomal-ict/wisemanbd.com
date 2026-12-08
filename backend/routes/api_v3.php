<?php

use App\Http\Controllers\Api\V3\StorefrontController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Encrypted Storefront API Routes (/api/v3/*)
|--------------------------------------------------------------------------
| All routes run with api_v3 session middleware (shared cart/auth state)
| and wm.encrypted (AES-256-GCM + HMAC-SHA256 transport security), except
| /handshake which mints/rotates signed transport tokens.
*/

Route::get('handshake', [StorefrontController::class, 'handshake']);

Route::middleware('wm.encrypted')->group(function () {
    Route::get('bootstrap', [StorefrontController::class, 'bootstrap']);
    Route::get('home', [StorefrontController::class, 'home']);
    Route::get('catalog', [StorefrontController::class, 'catalog']);
    Route::get('search-suggest', [StorefrontController::class, 'searchSuggest']);
    Route::get('categories', [StorefrontController::class, 'categories']);
    Route::get('brands', [StorefrontController::class, 'brands']);
    Route::get('flash-deals', [StorefrontController::class, 'flashDeals']);
    Route::get('coupons', [StorefrontController::class, 'coupons']);
    Route::get('product/{slug}', [StorefrontController::class, 'product']);
    Route::post('variant-price', [StorefrontController::class, 'variantPrice']);

    // Cart & Coupons
    Route::get('cart', [StorefrontController::class, 'cart']);
    Route::post('cart/add', [StorefrontController::class, 'cartAdd']);
    Route::post('cart/update', [StorefrontController::class, 'cartUpdate']);
    Route::post('cart/remove', [StorefrontController::class, 'cartRemove']);
    Route::post('coupon/apply', [StorefrontController::class, 'applyCoupon']);
    Route::post('coupon/remove', [StorefrontController::class, 'removeCoupon']);

    // Checkout & Orders
    Route::post('checkout/incomplete', [StorefrontController::class, 'incompleteOrder']);
    Route::post('checkout/place', [StorefrontController::class, 'placeOrder']);
    Route::get('order/confirmed', [StorefrontController::class, 'orderConfirmed']);
    Route::get('order/track', [StorefrontController::class, 'trackOrder']);

    // Dual Landing Pages (classic & editorial)
    Route::get('landing/{id}', [StorefrontController::class, 'landingShow']);
    Route::post('landing/{id}/order', [StorefrontController::class, 'landingOrder']);
    Route::post('landing/{id}/partial-order', [StorefrontController::class, 'landingPartialOrder']);

    // Customer Auth & Account
    Route::post('auth/login', [StorefrontController::class, 'login']);
    Route::post('auth/register', [StorefrontController::class, 'register']);
    Route::post('auth/logout', [StorefrontController::class, 'logout']);
    Route::get('customer/orders', [StorefrontController::class, 'customerOrders']);
    Route::post('customer/profile', [StorefrontController::class, 'updateProfile']);
    Route::get('wishlist', [StorefrontController::class, 'wishlist']);
    Route::post('wishlist/toggle', [StorefrontController::class, 'wishlistToggle']);

    // Blog, CMS Pages & Newsletter
    Route::get('blogs', [StorefrontController::class, 'blogs']);
    Route::get('blogs/{slug}', [StorefrontController::class, 'blogDetail']);
    Route::get('pages/{slug}', [StorefrontController::class, 'pageShow']);
    Route::post('newsletter', [StorefrontController::class, 'newsletterSubscribe']);
});
