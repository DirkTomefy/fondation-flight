<?php
use App\controllers\AuthController;

Flight::route('GET /register',  [AuthController::class, 'showRegister']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'showLogin']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('GET /logout', [AuthController::class, 'logout']);


