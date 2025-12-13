<?php
// backend/api/risk/RiskController.php

class RiskController {

    private function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public function evaluate() {
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? null;
        $signals = $input['signals'] ?? [];

        if (!$userId) return $this->jsonResponse(['error' => 'User ID required'], 400);

        // Calculate
        $result = RiskEngine::calculate($userId, $signals);

        global $db;
        
        // Log event
        if ($result['score'] > 0) {
            foreach ($result['reasons'] as $reason) {
                $db->query("INSERT INTO risk_events (user_id, event_type, risk_points, description) VALUES (?, ?, ?, ?)", 
                    [$userId, 'BEHAVIOR_MISMATCH', $result['score'], $reason]);
            }
        }

        // Update User Score
        $db->query("UPDATE users SET risk_score = ? WHERE id = ?", [$result['score'], $userId]);

        return $this->jsonResponse([
            'status' => 'evaluated',
            'risk_level' => $result['level'],
            'score' => $result['score']
        ]);
    }
}
