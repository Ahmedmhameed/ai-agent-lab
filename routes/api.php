<?php

use App\Http\Controllers\DeactivateMemberController;
use App\Http\Controllers\MemberController;
use App\Http\Middleware\RejectUndecodableJson;
use Illuminate\Support\Facades\Route;

// At most 18 digits, so every matched ID fits in a PostgreSQL bigint.
Route::pattern('member', '[0-9]{1,18}');

// Authentication comes first, so a request without a token is a 401 whatever its body.
Route::middleware(['auth:sanctum', RejectUndecodableJson::class])->group(function () {
    Route::get('/members', [MemberController::class, 'index']);
    Route::post('/members', [MemberController::class, 'store']);
    Route::get('/members/{member}', [MemberController::class, 'show']);
    Route::patch('/members/{member}', [MemberController::class, 'update']);
    Route::post('/members/{member}/deactivate', DeactivateMemberController::class);
});
