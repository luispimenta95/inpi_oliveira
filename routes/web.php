<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PesquisaController;

Route::get('/', [PesquisaController::class, 'execute']);
