<?php

use App\Http\Controllers\Api\V1\Artisan\ArtisanOrderController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanProfileController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanReviewController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanUploadController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutAllController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\Auth\RegisterArtisanController;
use App\Http\Controllers\Api\V1\Auth\RegisterCustomerController;
use App\Http\Controllers\Api\V1\Common\ArtisanPublicController;
use App\Http\Controllers\Api\V1\Common\NotificationController;
use App\Http\Controllers\Api\V1\Common\ServiceCategoryController;
use App\Http\Controllers\Api\V1\Common\SupportTicketController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\CustomerReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:api-auth')->group(function (): void {
        Route::post('auth/register/customer', RegisterCustomerController::class);
        Route::post('auth/register/artisan', RegisterArtisanController::class);
        Route::post('auth/login', LoginController::class);
    });

    Route::middleware('throttle:api')->group(function (): void {
        Route::get('categories', [ServiceCategoryController::class, 'index']);
        Route::get('categories/{category}', [ServiceCategoryController::class, 'show']);

        Route::get('artisans', [ArtisanPublicController::class, 'index']);
        Route::get('artisans/nearby', [ArtisanPublicController::class, 'nearby']);
        Route::get('artisans/top-rated', [ArtisanPublicController::class, 'topRated']);
        Route::get('artisans/{artisanProfile}', [ArtisanPublicController::class, 'show']);
    });

    Route::middleware(['auth:sanctum', 'mobile.app', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', LogoutController::class);
        Route::post('auth/logout-all', LogoutAllController::class);
        Route::get('auth/me', [ProfileController::class, 'show']);
        Route::patch('auth/profile', [ProfileController::class, 'update']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

        Route::middleware('role:customer')->prefix('customer')->group(function (): void {
            Route::get('orders', [CustomerOrderController::class, 'index']);
            Route::post('orders', [CustomerOrderController::class, 'store']);
            Route::get('orders/{order}', [CustomerOrderController::class, 'show']);
            Route::post('orders/{order}/cancel', [CustomerOrderController::class, 'cancel']);
            Route::get('orders/{order}/status-logs', [CustomerOrderController::class, 'statusTimeline']);
            Route::post('orders/{order}/attachments', [CustomerOrderController::class, 'storeAttachments']);

            Route::get('reviews', [CustomerReviewController::class, 'index']);
            Route::post('orders/{order}/reviews', [CustomerReviewController::class, 'store']);

            Route::prefix('support')->group(function (): void {
                Route::get('tickets', [SupportTicketController::class, 'index']);
                Route::post('tickets', [SupportTicketController::class, 'store']);
                Route::get('tickets/{ticket}', [SupportTicketController::class, 'show']);
                Route::get('tickets/{ticket}/messages', [SupportTicketController::class, 'messages']);
                Route::post('tickets/{ticket}/messages', [SupportTicketController::class, 'storeMessage']);
            });
        });

        Route::middleware('role:artisan')->prefix('artisan')->group(function (): void {
            Route::get('profile', [ArtisanProfileController::class, 'show']);
            Route::patch('profile', [ArtisanProfileController::class, 'update']);
            Route::post('profile/upload/profile-image', [ArtisanUploadController::class, 'profileImage']);
            Route::post('profile/upload/id-proof', [ArtisanUploadController::class, 'idProof']);
            Route::post('profile/upload/profession-proof', [ArtisanUploadController::class, 'professionProof']);

            Route::get('orders/incoming', [ArtisanOrderController::class, 'incoming']);
            Route::get('orders/assigned', [ArtisanOrderController::class, 'assigned']);
            Route::get('orders/active', [ArtisanOrderController::class, 'active']);
            Route::get('orders/completed', [ArtisanOrderController::class, 'completed']);
            Route::get('orders/{order}', [ArtisanOrderController::class, 'show']);
            Route::post('orders/{order}/accept', [ArtisanOrderController::class, 'accept']);
            Route::post('orders/{order}/reject', [ArtisanOrderController::class, 'reject']);
            Route::post('orders/{order}/start', [ArtisanOrderController::class, 'start']);
            Route::post('orders/{order}/complete', [ArtisanOrderController::class, 'complete']);

            Route::get('reviews', [ArtisanReviewController::class, 'index']);

            Route::prefix('support')->group(function (): void {
                Route::get('tickets', [SupportTicketController::class, 'index']);
                Route::post('tickets', [SupportTicketController::class, 'store']);
                Route::get('tickets/{ticket}', [SupportTicketController::class, 'show']);
                Route::get('tickets/{ticket}/messages', [SupportTicketController::class, 'messages']);
                Route::post('tickets/{ticket}/messages', [SupportTicketController::class, 'storeMessage']);
            });
        });
    });
});
