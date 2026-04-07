<?php

namespace App\Middleware;

class RateLimit
{
    private array $limits = [
        'POST /api/v1/posts'            => [30,  3600],
        'POST /api/v1/posts/*/like'     => [200, 3600],
        'POST /api/v1/users/*/follow'   => [50,  3600],
        'POST /api/v1/messages'         => [100, 86400],
        'default'                       => [1000, 900],
    ];

    public function handle(): void
    {
        $userId = $_SESSION['user']['id'] ?? null;
        $ip     = $_SERVER['REMOTE_ADDR'];
        $key    = ($userId ?? $ip);
        $action = $_SERVER['REQUEST_METHOD'] . ' ' . strtok($_SERVER['REQUEST_URI'], '?');

        [$limit, $window] = $this->getLimit($action);

        $db = db();
        $stmt = $db->prepare("
            SELECT count, window_start FROM rate_limits
            WHERE user_key = ? AND action = ?
        ");
        $stmt->execute([$key, $action]);
        $row = $stmt->fetch();

        if ($row && (time() - strtotime($row['window_start'])) < $window) {
            if ($row['count'] >= $limit) {
                json_response(['error' => 'Rate limit exceeded. Please slow down.'], 429);
            }
            $db->prepare("UPDATE rate_limits SET count = count + 1 WHERE user_key = ? AND action = ?")
               ->execute([$key, $action]);
        } else {
            $db->prepare("
                INSERT INTO rate_limits (user_key, action, count, window_start)
                VALUES (?, ?, 1, NOW())
                ON DUPLICATE KEY UPDATE count = 1, window_start = NOW()
            ")->execute([$key, $action]);
        }
    }

    private function getLimit(string $action): array
    {
        foreach ($this->limits as $pattern => $limit) {
            $regex = '#^' . str_replace('\*', '[^/]+', preg_quote($pattern, '#')) . '$#';
            if (preg_match($regex, $action)) return $limit;
        }
        return $this->limits['default'];
    }
}
