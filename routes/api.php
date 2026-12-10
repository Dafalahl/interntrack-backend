<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Foto profil: publik karena gambar tidak bisa mengirim token
    Route::get('/photos/{filename}', [ProfileController::class, 'photo']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/jobs', [JobController::class, 'index']);
        Route::get('/jobs/recommended', [JobController::class, 'recommended']);
        Route::get('/jobs/{id}', [JobController::class, 'show']);
        Route::post('/jobs', [JobController::class, 'store']);
        Route::patch('/jobs/{id}', [JobController::class, 'update']);
        Route::delete('/jobs/{id}', [JobController::class, 'destroy']);

        Route::post('/jobs/{id}/applications', [ApplicationController::class, 'store']);
        Route::get('/applications/me', [ApplicationController::class, 'myApplications']);
        Route::get('/provider/applications', [ApplicationController::class, 'providerApplications']);
        Route::patch('/applications/{id}/status', [ApplicationController::class, 'updateStatus']);

        Route::get('/student/profile', [ProfileController::class, 'showStudent']);
        Route::patch('/student/profile', [ProfileController::class, 'updateStudent']);
        Route::post('/student/profile/photo', [ProfileController::class, 'uploadStudentPhoto']);
        Route::get('/students/{id}', [ProfileController::class, 'viewStudent']);

        Route::get('/provider/profile', [ProfileController::class, 'showProvider']);
        Route::patch('/provider/profile', [ProfileController::class, 'updateProvider']);
        Route::post('/provider/profile/photo', [ProfileController::class, 'uploadProviderPhoto']);
        Route::get('/providers/{id}', [ProfileController::class, 'viewProvider']);
    });
});