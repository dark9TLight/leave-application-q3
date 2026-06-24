<?php

use App\Http\Controllers\LeaveApplicationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/leave-applications');
Route::get('leave-applications/datatable', [LeaveApplicationController::class, 'datatable'])
    ->name('leave-applications.datatable');
Route::resource('leave-applications', LeaveApplicationController::class);
