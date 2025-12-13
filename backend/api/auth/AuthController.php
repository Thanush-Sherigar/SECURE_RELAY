<?php
// backend/api/auth/AuthController.php

class AuthController {
    
    // Quick helper for JSON response
    private function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function getJsonInput() {
        return json_decode(file_get_contents('php://input'), true);
    }

    public function register() {
        $data = $this->getJsonInput();
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $phone = $data['phone'] ?? '';

        if (!$email || !$password) {
            return $this->jsonResponse(['error' => 'Missing fields'], 400);
        }

        global $db;
        
        // Check if exists
        $stmt = $db->query("SELECT id FROM users WHERE email = ?", [$email]);
        if ($stmt->fetch()) {
            return $this->jsonResponse(['error' => 'User already exists'], 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $db->query("INSERT INTO users (full_name, email, phone_number, password_hash) VALUES (?, ?, ?, ?)", 
            [$name, $email, $phone, $hash]);
        
        $userId = $db->lastInsertId();

        return $this->jsonResponse([
            'message' => 'User registered',
            'user_id' => $userId,
            'token' => base64_encode("user_$userId:" . time()) // Simple mock token for prototype
        ], 201);
    }

    public function login() {
        $data = $this->getJsonInput();
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        global $db;
        $stmt = $db->query("SELECT * FROM users WHERE email = ?", [$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            return $this->jsonResponse([
                'message' => 'Login successful',
                'user_id' => $user['id'],
                'token' => base64_encode("user_{$user['id']}:" . time()),
                'risk_score' => $user['risk_score']
            ]);
        }

        return $this->jsonResponse(['error' => 'Invalid credentials'], 401);
    }
}
