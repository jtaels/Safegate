<?php

use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ExitController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RegistrationController::class, 'index']);
Route::post('/register', [RegistrationController::class, 'register'])->middleware('throttle:10,1');
Route::get('/visit', [VisitController::class, 'show']);
Route::post('/visit', [VisitController::class, 'store']);
Route::post('/visit/cancel', [VisitController::class, 'cancel']);
Route::get('/uitgang', [ExitController::class, 'index']);
Route::post('/uitgang', [ExitController::class, 'exit'])->middleware('throttle:10,1');
Route::get('/medewerker', [StaffController::class, 'index']);
Route::post('/medewerker/login', [StaffController::class, 'login'])->middleware('throttle:5,1');
Route::post('/medewerker/logout', [StaffController::class, 'logout']);
Route::post('/medewerker/slagbomen/{terminal}/openen', [StaffController::class, 'openGate']);
Route::post('/medewerker/slagbomen/{gate}/openhouden', [StaffController::class, 'holdGate']);
Route::post('/medewerker/slagbomen/{gate}/vrijgeven', [StaffController::class, 'releaseGate']);
Route::get('/medewerker/gebruikers/nieuw', [StaffController::class, 'createUser']);
Route::get('/medewerker/inwoners', [StaffController::class, 'residents']);
Route::post('/medewerker/gebruikers', [StaffController::class, 'storeUser']);
Route::post('/medewerker/meldingen/{alert}/afhandelen', [StaffController::class, 'resolve']);
