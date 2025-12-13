<?php
// backend/public/index.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Autoload (Simple)
spl_autoload_register(function ($class) {
    // Relative paths from backend/public/index.php
    $paths = [
        __DIR__ . '/../core/',
        __DIR__ . '/../api/auth/',
        __DIR__ . '/../api/payment/',
        __DIR__ . '/../api/risk/',
        __DIR__ . '/../api/admin/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$config = require __DIR__ . '/../config/database.php';
$db = new Database($config);
$router = new Router();

// Routes
$router->post('/api/auth/login', 'AuthController@login');
$router->post('/api/auth/register', 'AuthController@register');
$router->post('/api/risk/evaluate', 'RiskController@evaluate');
$router->post('/api/payment/request', 'PaymentController@createRequest');
$router->get('/api/payment/list', 'PaymentController@listPending');
$router->post('/api/payment/approve', 'PaymentController@approve');
$router->post('/api/payment/reject', 'PaymentController@reject');

if ($_SERVER['REQUEST_URI'] === '/') {
    echo "Secure Relay API Running";
    exit;
}

$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
