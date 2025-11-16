<?php

use App\Http\Controllers\FileUploadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Redirect home to upload page
Route::get('/', [FileUploadController::class, 'index'])->name('home');

// Upload routes
Route::get('/upload', [FileUploadController::class, 'index'])->name('upload.index');
Route::get('/upload/history', [FileUploadController::class, 'history'])->name('upload.history');
