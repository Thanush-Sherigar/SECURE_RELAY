<?php
// backend/core/RiskEngine.php

class RiskEngine {
    
    public static function calculate($userId, $signals) {
        $score = 0;
        $reasons = [];

        // predefined weights
        $weights = [
            'ICCID_CHANGE' => 60,
            'DEVICE_RESET' => 40,
            'OTP_FAILURE_LOOP' => 25,
            'NEW_CARRIER' => 40,
            'SIM_SLOT_CHANGE' => 30,
            'BEHAVIOR_MISMATCH' => 50,
            'NEW_DEVICE' => 30
        ];

        if (!empty($signals['iccid_changed']) && $signals['iccid_changed']) {
            $score += $weights['ICCID_CHANGE'];
            $reasons[] = 'ICCID Changed detected';
        }

        if (!empty($signals['device_reset']) && $signals['device_reset']) {
            $score += $weights['DEVICE_RESET'];
            $reasons[] = 'Device OS Reset detected';
        }

        if (!empty($signals['new_device']) && $signals['new_device']) {
            $score += $weights['NEW_DEVICE'];
            $reasons[] = 'New Device Authorization';
        }

        // Simulating external intel (e.g., carrier API saying "Port out recently")
        if (!empty($signals['carrier_risk']) && $signals['carrier_risk']) {
            $score += $weights['NEW_CARRIER'];
            $reasons[] = 'Recent Carrier Port detected';
        }

        // Cap at 100
        $score = min($score, 100);

        return [
            'score' => $score,
            'level' => self::getLevel($score),
            'reasons' => $reasons
        ];
    }

    public static function getLevel($score) {
        if ($score >= 60) return 'HIGH';
        if ($score >= 30) return 'MEDIUM';
        return 'LOW';
    }
}
