<?php
// Every API address. Laravel adds /api in front, so 'v1/cars.json' is /api/v1/cars.json.
// {slug} is a car's slug (volkswagen-golf-2022), {id} a number, {order} a sale number (RM-2026-00014).
use App\Http\Controllers\{AdditionController, AuthController, BackofficeController, CarController,
    CarImageController, Controller, FavoriteController, LogController, SaleController, UserController};
use Illuminate\Support\Facades\Route;

// anyone: the endpoints from the frontend team's API documentation
Route::get('v1/index.json', [Controller::class, 'info']);
Route::get('v1/cars.json', [CarController::class, 'index']);
Route::get('v1/cars/{slug}.json', [CarController::class, 'show']);
Route::get('v1/cars/{slug}/additions.json', [CarController::class, 'additions']);
Route::get('v1/cars/{slug}/finance.json', [CarController::class, 'finance']);
Route::get('v1/additions.json', [AdditionController::class, 'index']);
Route::get('v1/filters.json', [CarController::class, 'filters']);
Route::post('v1/sales', [SaleController::class, 'create']); // checkout, no account needed

// accounts: everyone logs in here and gets a token (at most 10 tries a minute)
Route::post('v1/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('v1/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('v1/logout', [AuthController::class, 'logout']);

// logged in: sales you may see, and a buyer's saved cars
Route::get('v1/sales.json', [SaleController::class, 'index']);
Route::get('v1/sales/{order}.json', [SaleController::class, 'show']);
Route::get('v1/favorites.json', [FavoriteController::class, 'index']);
Route::post('v1/favorites/{slug}', [FavoriteController::class, 'add']);
Route::post('v1/favorites/{slug}/delete', [FavoriteController::class, 'remove']);

// salesmen and admins
Route::post('v1/sales/{order}/complete', [SaleController::class, 'complete']);
Route::post('v1/sales/{order}/cancel', [SaleController::class, 'cancel']);
Route::post('v1/cars', [CarController::class, 'create']);
Route::post('v1/cars/{id}/update', [CarController::class, 'update']);
Route::post('v1/cars/{id}/delete', [CarController::class, 'delete']);
Route::post('v1/cars/{id}/additions', [CarController::class, 'setAdditions']);
Route::get('v1/cars/{id}/images.json', [CarImageController::class, 'index']);
Route::post('v1/cars/{id}/images', [CarImageController::class, 'upload']);
Route::post('v1/images/{id}/delete', [CarImageController::class, 'delete']);
Route::get('v1/backoffice/me', [BackofficeController::class, 'me']);
Route::get('v1/backoffice/cars', [BackofficeController::class, 'inventory']);
Route::get('v1/backoffice/cars/{id}', [BackofficeController::class, 'edit']);

// admins
Route::get('v1/additions/all.json', [AdditionController::class, 'all']);
Route::post('v1/additions', [AdditionController::class, 'create']);
Route::post('v1/additions/{id}/update', [AdditionController::class, 'update']);
Route::get('v1/users.json', [UserController::class, 'index']);
Route::post('v1/users', [UserController::class, 'create']);
Route::post('v1/users/{id}/role', [UserController::class, 'changeRole']);
Route::post('v1/users/{id}/delete', [UserController::class, 'delete']);
Route::get('v1/logs.json', [LogController::class, 'index']); // the API communication log
