<?php

use Illuminate\Support\Facades\Route;
use Starter\ServerDocumentation\Http\Controllers\AssetController;

Route::get('server-documentation/assets/{asset}', AssetController::class)
    ->where('asset', '[A-Za-z0-9.\-]+')
    ->name('server-documentation.asset');
