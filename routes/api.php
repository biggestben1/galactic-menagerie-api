<?php

use App\Http\Controllers\Api\AnimalController;
use App\Http\Controllers\Api\EnclosureController;
use Illuminate\Support\Facades\Route;

Route::apiResource('enclosures', EnclosureController::class);
Route::apiResource('animals', AnimalController::class);

Route::post('animals/{animal}/assign', [AnimalController::class, 'assignToEnclosure']);
Route::post('animals/{animal}/transfer', [AnimalController::class, 'transfer']);
