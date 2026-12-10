<?php
use Illuminate\Support\Facades\Route;
Route::get('/', [\App\Http\Controllers\Controller::class,'info']);
Route::view('/api-docs','api-docs');


