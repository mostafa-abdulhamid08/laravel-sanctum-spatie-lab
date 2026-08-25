<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Spa\SpaAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;




/*
|--------------------------------------------------------------------------
| API Token Authentication (Bearer tokens)
|--------------------------------------------------------------------------
| The original flow: register/login return a Sanctum token that the client
| sends in the Authorization header. Used for mobile apps / third parties.
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);

    Route::middleware('permission:manage products,sanctum')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| SPA Authentication (session / cookie based)
|--------------------------------------------------------------------------
| Session-based flow for a first-party SPA. No tokens are issued.
| The client must call GET /sanctum/csrf-cookie first (provided
| automatically by Sanctum), then hit these routes. auth:sanctum
| recognizes the session cookie for the protected group.
*/

Route::post('/spa/register', [SpaAuthController::class, 'register']);
Route::post('/spa/login', [SpaAuthController::class, 'login']);

// Protected by a valid session
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/spa/logout', [SpaAuthController::class, 'logout']);

    Route::get('/spa/user', function (Request $request) {
        return $request->user();
    });

    // A protected route just for testing that SPA session auth works.
    Route::get('/spa/secret', function () {
        return response()->json([
            'message' => 'You accessed a protected route via SPA session auth!',
            'secret' => 'The cake is a lie.',
        ]);
    });
});




