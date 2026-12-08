<?php

use App\Http\Controllers\DeactivateMemberController;
use App\Http\Controllers\DeactivatePlanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReactivatePlanController;
use App\Http\Middleware\RejectUndecodableJson;
use Illuminate\Support\Facades\Route;

// At most 18 digits, so every matched ID fits in a PostgreSQL bigint.
Route::pattern('member', '[0-9]{1,18}');
Route::pattern('plan', '[0-9]{1,18}');

// Authentication comes first, so a request without a token is a 401 whatever its body.
Route::middleware(['auth:sanctum', RejectUndecodableJson::class.':name,email,phone,status'])->group(function () {
    Route::get('/members', [MemberController::class, 'index']);
    Route::post('/members', [MemberController::class, 'store']);
    Route::get('/members/{member}', [MemberController::class, 'show']);
    Route::patch('/members/{member}', [MemberController::class, 'update']);
    Route::post('/members/{member}/deactivate', DeactivateMemberController::class);
});

Route::middleware(['auth:sanctum', RejectUndecodableJson::class.':name,description,status,currency'])->group(function () {
    Route::get('/plans', [PlanController::class, 'index']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::get('/plans/{plan}', [PlanController::class, 'show']);
    Route::patch('/plans/{plan}', [PlanController::class, 'update']);
    Route::post('/plans/{plan}/deactivate', DeactivatePlanController::class);
    Route::post('/plans/{plan}/reactivate', ReactivatePlanController::class);
});
