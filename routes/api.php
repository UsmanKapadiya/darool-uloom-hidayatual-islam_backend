<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\PublicApi\SiteController;
use App\Http\Controllers\Api\PublicApi\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website API  →  /api/public/...
|--------------------------------------------------------------------------
*/
Route::prefix('public')->middleware('throttle:public')->group(function () {
    Route::get('site', [SiteController::class, 'site']);
    Route::get('home', [SiteController::class, 'home']);
    Route::get('about', [SiteController::class, 'about']);
    Route::get('courses', [SiteController::class, 'courses']);
    Route::get('courses/{slug}', [SiteController::class, 'course']);
    Route::get('projects', [SiteController::class, 'projects']);
    Route::get('gallery', [SiteController::class, 'gallery']);
    Route::get('gallery/{slug}', [SiteController::class, 'album']);
    Route::get('events', [SiteController::class, 'events']);
    Route::get('magazines', [SiteController::class, 'magazines']);
    Route::get('introductions/{language}', [SiteController::class, 'introduction']);
    Route::get('donate', [SiteController::class, 'donate']);

    Route::middleware('throttle:forms')->group(function () {
        Route::post('contact', [SubmissionController::class, 'contact']);
        Route::post('donations', [SubmissionController::class, 'donation']);
        Route::post('admissions', [SubmissionController::class, 'admission']);
    });
});

/*
|--------------------------------------------------------------------------
| Admin panel API  →  /api/admin/...  (Sanctum bearer token)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [Admin\AuthController::class, 'me']);
        Route::post('logout', [Admin\AuthController::class, 'logout']);
        Route::put('profile', [Admin\AuthController::class, 'updateProfile']);

        Route::get('dashboard', Admin\DashboardController::class);

        Route::get('settings', [Admin\SettingController::class, 'index']);
        Route::put('settings/{group}', [Admin\SettingController::class, 'update']);
        Route::post('settings/upload', [Admin\SettingController::class, 'upload']);

        // Content resources. Updates with files use POST + _method=PUT (multipart).
        $resources = [
            'courses' => Admin\CourseController::class,
            'achievements' => Admin\AchievementController::class,
            'projects' => Admin\ProjectController::class,
            'introductions' => Admin\IntroductionController::class,
            'gallery-albums' => Admin\GalleryAlbumController::class,
            'events' => Admin\EventController::class,
            'magazines' => Admin\MagazineController::class,
            'notices' => Admin\NoticeController::class,
            'bank-accounts' => Admin\BankAccountController::class,
            'donations' => Admin\DonationController::class,
            'admissions' => Admin\AdmissionController::class,
            'messages' => Admin\ContactMessageController::class,
        ];
        foreach ($resources as $uri => $controller) {
            Route::post("{$uri}/reorder", [$controller, 'reorder']);
            Route::post("{$uri}/bulk-delete", [$controller, 'bulkDestroy']);
            Route::get("{$uri}/export", [$controller, 'export']);
            Route::apiResource($uri, $controller)->parameters([$uri => 'id'])->whereNumber('id')
                ->except(in_array($uri, ['admissions', 'messages'], true) ? ['store'] : []);
        }

        Route::get('donations-summary', [Admin\DonationController::class, 'summary']);

        // Gallery photos
        Route::get('gallery-categories', [Admin\GalleryAlbumController::class, 'categories']);
        Route::get('gallery-albums/{album}/images', [Admin\GalleryAlbumController::class, 'images'])->whereNumber('album');
        Route::post('gallery-albums/{album}/images', [Admin\GalleryAlbumController::class, 'upload'])->whereNumber('album');
        Route::post('gallery-albums/{album}/images/reorder', [Admin\GalleryAlbumController::class, 'reorderImages'])->whereNumber('album');
        Route::post('gallery-albums/{album}/cover', [Admin\GalleryAlbumController::class, 'setCover'])->whereNumber('album');
        Route::put('gallery-images/{image}', [Admin\GalleryAlbumController::class, 'updateImage'])->whereNumber('image');
        Route::delete('gallery-images/{image}', [Admin\GalleryAlbumController::class, 'destroyImage'])->whereNumber('image');
        Route::post('gallery-images/bulk-delete', [Admin\GalleryAlbumController::class, 'bulkDestroyImages']);
    });
});
