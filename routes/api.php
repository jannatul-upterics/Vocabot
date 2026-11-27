<?php

use App\Http\Controllers\Route53Controller;
use Illuminate\Support\Facades\Route;

Route::get('/route53/vocabot', [Route53Controller::class, 'index']);
