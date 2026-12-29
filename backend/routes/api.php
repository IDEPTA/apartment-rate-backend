<?php

use App\Http\Controllers\RatingController;
use Illuminate\Support\Facades\Route;

Route::post('rate', [RatingController::class, 'rate'])->middleware('throttle:30,1');
