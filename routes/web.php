<?php

use Illuminate\Support\Facades\Route;
use PrismCms\Leads\Http\Controllers\StoreLeadController;

Route::post('leads', StoreLeadController::class)
    ->middleware(['web', 'throttle:'.config('prism-leads.throttle')])
    ->name('prism-leads.store');
