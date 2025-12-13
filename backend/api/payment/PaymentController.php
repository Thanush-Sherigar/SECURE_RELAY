<?php
// backend/api/payment/PaymentController.php

class PaymentController {

    private function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function getJsonInput() {
        return json_decode(file_get_contents('php://input'), true);
    }

    // Called by Merchant (Simulation)
    public function createRequest() {
        $input = $this->getJsonInput();
        $userId = $input['user_id'] ?? null;
        $merchant = $input['merchant'] ?? 'Unknown';
        $amount = $input['amount'] ?? 0.00;

        if (!$userId) return $this->jsonResponse(['error' => 'User Required'], 400);

        global $db;
        
        // 1. Get Current Risk
        $stmt = $db->query("SELECT risk_score FROM users WHERE id = ?", [$userId]);
        $user = $stmt->fetch();
        if (!$user) return $this->jsonResponse(['error' => 'User not found'], 404);

        $riskScore = $user['risk_score'];
        $riskLevel = RiskEngine::getLevel($riskScore);

        // 2. Decide Action
        if ($riskLevel === 'HIGH') {
            // Auto Block
            $db->query("INSERT INTO transactions (user_id, merchant_name, amount, risk_level_at_creation, status) VALUES (?, ?, ?, ?, 'BLOCKED')", 
                [$userId, $merchant, $amount, $riskLevel]);
            
            return $this->jsonResponse([
                'status' => 'BLOCKED', 
                'reason' => 'Risk too high',
                'risk_level' => $riskLevel
            ], 403);
        }

        // 3. Create Pending Transaction
        $db->query("INSERT INTO transactions (user_id, merchant_name, amount, risk_level_at_creation, status, expires_at) VALUES (?, ?, ?, ?, 'PENDING', DATE_ADD(NOW(), INTERVAL 30 SECOND))", 
            [$userId, $merchant, $amount, $riskLevel]);
        $trxId = $db->lastInsertId();

        // 4. Notify (Simulated via entry in notifications table if needed, or just let client Poll)

        return $this->jsonResponse([
            'status' => 'PENDING_APPROVAL',
            'transaction_id' => $trxId,
            'risk_level' => $riskLevel,
            'message' => 'Waiting for user biometric approval'
        ]);
    }

    // Called by Android App (Polling)
    public function listPending() {
        $userId = $_GET['user_id'] ?? null;
        if (!$userId) return $this->jsonResponse([]);

        global $db;
        // Check for PENDING and NOT EXPIRED
        $stmt = $db->query("SELECT * FROM transactions WHERE user_id = ? AND status = 'PENDING' AND expires_at > NOW()", [$userId]);
        $txs = $stmt->fetchAll();

        return $this->jsonResponse($txs);
    }

    // Called by Android App (Biometric Success)
    public function approve() {
        $input = $this->getJsonInput();
        $trxId = $input['transaction_id'] ?? null;
        $userId = $input['user_id'] ?? null; // Should verify token in real app

        if (!$trxId) return $this->jsonResponse(['error' => 'ID Required'], 400);

        global $db;
        $db->query("UPDATE transactions SET status = 'APPROVED', approval_method = 'BIOMETRIC' WHERE id = ? AND user_id = ?", [$trxId, $userId]);

        return $this->jsonResponse(['status' => 'APPROVED']);
    }
    
    // Called by Android App (Reject)
    public function reject() {
        $input = $this->getJsonInput();
        $trxId = $input['transaction_id'] ?? null;
        global $db;
        $db->query("UPDATE transactions SET status = 'REJECTED' WHERE id = ?", [$trxId]);
        return $this->jsonResponse(['status' => 'REJECTED']);
    }
}
