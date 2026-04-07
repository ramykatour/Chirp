<?php

namespace App\Controllers;

class ReportController
{
    public function store(array $params): void
    {
        $viewer = auth_user();
        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $targetId   = (int)($body['target_id'] ?? 0);
        $targetType = $body['target_type'] ?? '';
        $reason     = trim($body['reason'] ?? '');

        if (!$targetId || !in_array($targetType, ['post','user','message']) || !$reason) {
            json_response(['error' => 'target_id, target_type, and reason required'], 422);
        }

        // Prevent duplicate open report
        $exists = db()->prepare("
            SELECT 1 FROM reports
            WHERE reporter_id=? AND target_id=? AND target_type=? AND status='pending'
        ");
        $exists->execute([$viewer['id'], $targetId, $targetType]);
        if ($exists->fetchColumn()) json_response(['error' => 'Already reported'], 409);

        db()->prepare("
            INSERT INTO reports (reporter_id, target_id, target_type, reason, detail, created_at)
            VALUES (?,?,?,?,?,NOW())
        ")->execute([$viewer['id'], $targetId, $targetType, $reason, $body['detail'] ?? null]);

        json_response(['message' => 'Report submitted. Thank you.'], 201);
    }
}
