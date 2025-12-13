<?php
// backend/scripts/simulate_flow.php

require_once __DIR__ . '/../core/Database.php';

// Mock Config
$config = require __DIR__ . '/../config/database.php';
$db = new Database($config);

echo "1. Creating User...\n";
$email = "test_" . time() . "@example.com";
$ch = curl_init('http://localhost:8000/api/auth/register');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'name' => 'John Doe',
    'email' => $email,
    'password' => 'password123',
    'phone' => '555-0000'
]));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Register Response ($httpCode): $response\n";
$userData = json_decode($response, true);
$userId = $userData['user_id'] ?? null;

if (!$userId) die("Registration Failed\n");

echo "\n2. Logging In...\n";
$ch = curl_init('http://localhost:8000/api/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'email' => $email,
    'password' => 'password123'
]));
$response = curl_exec($ch);
echo "Login Response: $response\n";

echo "\n3. Creating Payment Request (Merchant)...\n";
$ch = curl_init('http://localhost:8000/api/payment/request');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'user_id' => $userId,
    'merchant' => 'Amazon',
    'amount' => 99.99
]));
$response = curl_exec($ch);
echo "Payment Req Response: $response\n";
$txData = json_decode($response, true);
$txId = $txData['transaction_id'] ?? null;

if ($txId) {
    echo "\n4. Creating Biometric Approval (User App)...\n";
    $ch = curl_init('http://localhost:8000/api/payment/approve');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'transaction_id' => $txId,
        'user_id' => $userId
    ]));
    $response = curl_exec($ch);
    echo "Approval Response: $response\n";
}
