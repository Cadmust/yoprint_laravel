<?php

use App\Http\Controllers\FileUploadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| File Upload API Routes
|--------------------------------------------------------------------------
*/

// Upload CSV file
Route::post('/uploads', [FileUploadController::class, 'upload'])->name('api.upload');

// Get upload status by ID
Route::get('/uploads/{id}', [FileUploadController::class, 'status'])->name('api.upload.status');

// Get list of all uploads
Route::get('/uploads', [FileUploadController::class, 'list'])->name('api.upload.list');

// Delete upload
Route::delete('/uploads/{id}', [FileUploadController::class, 'destroy'])->name('api.upload.delete');
