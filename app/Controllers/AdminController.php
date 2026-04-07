<?php

namespace App\Controllers;

class AdminController
{
    public function dashboard(array $params): void
    {
        require_admin();
        $db    = db();
        $stats = [
            'users'        => $db->query("SELECT COUNT(*) FROM users WHERE is_suspended=0")->fetchColumn(),
            'posts_today'  => $db->query("SELECT COUNT(*) FROM posts WHERE created_at > NOW() - INTERVAL 24 HOUR AND is_deleted=0")->fetchColumn(),
            'reports_open' => $db->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn(),
            'spam_flagged' => $db->query("SELECT COUNT(*) FROM posts WHERE spam_score >= 0.7 AND is_deleted=0")->fetchColumn(),
            'new_users_7d' => $db->query("SELECT COUNT(*) FROM users WHERE created_at > NOW() - INTERVAL 7 DAY")->fetchColumn(),
            'total_likes'  => $db->query("SELECT COUNT(*) FROM likes")->fetchColumn(),
        ];

        $recentReports = $db->query("
            SELECT r.*, u.username AS reporter_username
            FROM reports r JOIN users u ON u.id = r.reporter_id
            WHERE r.status = 'pending'
            ORDER BY r.created_at DESC LIMIT 10
        ")->fetchAll();

        $spamPosts = $db->query("
            SELECT p.id, p.content, p.spam_score, p.created_at, u.username
            FROM posts p JOIN users u ON u.id = p.user_id
            WHERE p.spam_score >= 0.7 AND p.is_deleted = 0
            ORDER BY p.spam_score DESC LIMIT 10
        ")->fetchAll();

        view('admin.dashboard', [
            'title'         => 'Admin Dashboard — Chirp',
            'viewer'        => auth_user(),
            'stats'         => $stats,
            'recentReports' => $recentReports,
            'spamPosts'     => $spamPosts,
        ]);
    }

    public function users(array $params): void
    {
        require_admin();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $q    = trim($_GET['q'] ?? '');
        $db   = db();

        if ($q) {
            $stmt = $db->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT 20 OFFSET ?");
            $stmt->execute(["%$q%", "%$q%", ($page-1)*20]);
        } else {
            $stmt = $db->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 20 OFFSET ?");
            $stmt->execute([($page-1)*20]);
        }

        view('admin.users', [
            'title'  => 'Users — Admin',
            'viewer' => auth_user(),
            'users'  => $stmt->fetchAll(),
            'page'   => $page,
            'q'      => $q,
        ]);
    }

    public function reports(array $params): void
    {
        require_admin();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $status = $_GET['status'] ?? 'pending';
        $db     = db();
        $stmt   = $db->prepare("
            SELECT r.*, u.username AS reporter_username
            FROM reports r JOIN users u ON u.id = r.reporter_id
            WHERE r.status = ?
            ORDER BY r.created_at DESC LIMIT 20 OFFSET ?
        ");
        $stmt->execute([$status, ($page-1)*20]);
        view('admin.reports', [
            'title'   => 'Reports — Admin',
            'viewer'  => auth_user(),
            'reports' => $stmt->fetchAll(),
            'page'    => $page,
            'status'  => $status,
        ]);
    }

    // ── Admin API actions ──────────────────────────────────────────

    public function suspendUser(array $params): void
    {
        require_admin();
        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $reason = trim($body['reason'] ?? 'Policy violation');
        db()->prepare("UPDATE users SET is_suspended=1, suspend_reason=? WHERE id=?")
            ->execute([$reason, (int)$params['id']]);
        json_response(['message' => 'User suspended']);
    }

    public function unsuspendUser(array $params): void
    {
        require_admin();
        db()->prepare("UPDATE users SET is_suspended=0, suspend_reason=NULL WHERE id=?")->execute([(int)$params['id']]);
        json_response(['message' => 'User reinstated']);
    }

    public function verifyUser(array $params): void
    {
        require_admin();
        db()->prepare("UPDATE users SET is_verified=1 WHERE id=?")->execute([(int)$params['id']]);
        json_response(['message' => 'User verified']);
    }

    public function deletePost(array $params): void
    {
        require_admin();
        db()->prepare("UPDATE posts SET is_deleted=1 WHERE id=?")->execute([(int)$params['id']]);
        json_response(['message' => 'Post removed']);
    }

    public function reviewReport(array $params): void
    {
        require_admin();
        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $action = $body['action'] ?? 'dismissed';
        $viewer = auth_user();
        db()->prepare("
            UPDATE reports SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?
        ")->execute([$action, $viewer['id'], (int)$params['id']]);
        json_response(['message' => 'Report updated']);
    }

    public function apiStats(array $params): void
    {
        require_admin();
        $db = db();
        $daily = $db->query("
            SELECT DATE(created_at) AS day, COUNT(*) AS count
            FROM posts WHERE created_at > NOW() - INTERVAL 7 DAY AND is_deleted=0
            GROUP BY DATE(created_at) ORDER BY day
        ")->fetchAll();
        json_response(['daily_posts' => $daily]);
    }
}
