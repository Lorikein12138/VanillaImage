<?php

use App\Http\Controllers\Common\ProtectedImageController;
use Illuminate\Support\Facades\Route;

$extensions = config('convention.group.accepted_file_suffixes');
Route::middleware('cache.headers:public;max_age=2628000;etag')->group(function () use ($extensions) {
    $extensions = array_merge(array_map('strtoupper', $extensions), array_map('strtolower', $extensions));
    Route::any('{key}.{extension}', ProtectedImageController::class)
        ->where('extension', implode('|', $extensions));
});
