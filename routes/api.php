<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::post('/tickets', [TicketController::class, 'store']);
Route::get('/agents/{id}/workload', [AgentController::class, 'workload']);
