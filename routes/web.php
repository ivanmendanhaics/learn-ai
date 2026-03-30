<?php

use App\Models\PatientModel;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/patients', function () {
        return view('patients.index');
    })->name('patients.index');

    Route::get('/patients/manage', function () {
        return view('patients.manage');
    })->name('patients.manage');

    Route::get('/patients/{patient}/edit', function (PatientModel $patient) {
        return view('patients.edit', [
            'patient' => $patient,
        ]);
    })->name('patients.edit');
});
