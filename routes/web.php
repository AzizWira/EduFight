<?php
use App\Http\Controllers\EduFightController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class,'home'])->name('home');
Route::get('/api.php', [EduFightController::class,'me']);
Route::post('/api.php', [EduFightController::class,'handle']);
Route::get('/auth/google-start.php', [LoginController::class,'googleStart'])->name('google.start');
Route::get('/auth/google-callback.php', [LoginController::class,'googleCallback'])->name('google.callback');

// Optional conventional Laravel OAuth aliases (legacy .php routes remain compatible).
Route::get('/auth/google', [LoginController::class,'googleStart']);
Route::get('/auth/google/callback', [LoginController::class,'googleCallback']);
