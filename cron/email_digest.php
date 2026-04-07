#!/usr/bin/env php
<?php
/**
 * Email digest cron — runs daily at 8am
 * Sends daily notification summary to users with unread activity
 *
 * Crontab: 0 8 * * * php /var/www/chirp/cron/email_digest.php >> /var/www/chirp/storage/logs/cron.log 2>&1
 *
 * Requires: MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS set in .env
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/env.php';
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db    = \App\Helpers\Database::getInstance();
$start = microtime(true);
$sent  = 0;
$skip  = 0;

// Get users with unread notifications from the last 24 hours
$users = $db->query("
    SELECT u.id, u.email, u.display_name, u.username,
           COUNT(n.id) AS notif_count
    FROM users u
    JOIN notifications n ON n.user_id = u.id
    WHERE n.is_read = 0
      AND n.created_at > NOW() - INTERVAL 24 HOUR
      AND u.is_suspended = 0
      AND u.email_verified = 1
    GROUP BY u.id
    HAVING notif_count > 0
    LIMIT 500
")->fetchAll();

if (empty($users)) {
    echo "[" . date('Y-m-d H:i:s') . "] No digests to send.\n";
    exit(0);
}

foreach ($users as $user) {
    // Get the actual notifications for this user
    $notifs = $db->prepare("
        SELECT n.type, n.created_at,
               a.display_name AS actor_name, a.username AS actor_username,
               p.content AS post_content
        FROM notifications n
        JOIN users a ON a.id = n.actor_id
        LEFT JOIN posts p ON p.id = n.post_id
        WHERE n.user_id = ?
          AND n.is_read = 0
          AND n.created_at > NOW() - INTERVAL 24 HOUR
        ORDER BY n.created_at DESC
        LIMIT 10
    ");
    $notifs->execute([$user['id']]);
    $notifications = $notifs->fetchAll();

    if (empty($notifications)) { $skip++; continue; }

    $subject = "Your Chirp digest — {$user['notif_count']} new notification" .
               ($user['notif_count'] > 1 ? 's' : '');

    $body = buildDigestEmail($user, $notifications);
    $result = sendMail($user['email'], $user['display_name'], $subject, $body);

    if ($result) {
        $sent++;
    } else {
        $skip++;
        error_log("Failed to send digest to {$user['email']}");
    }
}

$elapsed = round(microtime(true) - $start, 2);
echo "[" . date('Y-m-d H:i:s') . "] Email digest: {$sent} sent, {$skip} skipped. {$elapsed}s\n";

// ── Functions ──────────────────────────────────────────────────────────────

function buildDigestEmail(array $user, array $notifications): string
{
    $appName = config('app', 'app_name');
    $appUrl  = config('app', 'app_url');

    $notifMessages = [
        'like'    => 'liked your post',
        'reply'   => 'replied to your post',
        'repost'  => 'reposted your post',
        'follow'  => 'started following you',
        'mention' => 'mentioned you',
        'dm'      => 'sent you a message',
    ];

    $itemsHtml = '';
    foreach ($notifications as $n) {
        $message  = $notifMessages[$n['type']] ?? 'interacted with you';
        $snippet  = $n['post_content']
            ? '<br><span style="color:#888;font-size:13px">"' . htmlspecialchars(mb_substr($n['post_content'], 0, 80)) . '…"</span>'
            : '';
        $itemsHtml .= "
        <tr>
          <td style='padding:12px 0;border-bottom:1px solid #2a2a35'>
            <strong style='color:#e8e8f0'>{$n['actor_name']}</strong>
            <span style='color:#8888a0'> (@{$n['actor_username']})</span>
            <span style='color:#e8e8f0'> {$message}</span>
            {$snippet}
          </td>
        </tr>";
    }

    $count = count($notifications);
    $more  = ($user['notif_count'] > $count)
        ? "<p style='color:#8888a0;font-size:13px'>+ " . ($user['notif_count'] - $count) . " more…</p>"
        : '';

    return "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='margin:0;padding:0;background:#0d0d0f;font-family:\"DM Sans\",Arial,sans-serif;color:#e8e8f0'>
  <table width='100%' cellpadding='0' cellspacing='0'>
    <tr><td align='center' style='padding:40px 20px'>
      <table width='560' cellpadding='0' cellspacing='0' style='background:#16161a;border:1px solid #2a2a35;border-radius:12px;overflow:hidden'>

        <!-- Header -->
        <tr><td style='padding:32px 32px 24px;border-bottom:1px solid #2a2a35'>
          <span style='font-size:24px;font-weight:700;color:#9f8ffc'>{$appName}</span>
          <h1 style='margin:12px 0 4px;font-size:20px;font-weight:600'>Your daily digest</h1>
          <p style='margin:0;color:#8888a0;font-size:14px'>
            Hi {$user['display_name']}, here's what happened while you were away.
          </p>
        </td></tr>

        <!-- Notifications -->
        <tr><td style='padding:24px 32px'>
          <table width='100%' cellpadding='0' cellspacing='0'>
            {$itemsHtml}
          </table>
          {$more}
        </td></tr>

        <!-- CTA -->
        <tr><td style='padding:0 32px 32px;text-align:center'>
          <a href='{$appUrl}/notifications'
             style='display:inline-block;background:#7c6cf8;color:white;font-weight:600;
                    padding:12px 28px;border-radius:50px;text-decoration:none;font-size:15px'>
            View all notifications
          </a>
        </td></tr>

        <!-- Footer -->
        <tr><td style='padding:20px 32px;border-top:1px solid #2a2a35;text-align:center'>
          <p style='margin:0;font-size:12px;color:#55556a'>
            You're receiving this because you have an account on {$appName}.
            <a href='{$appUrl}/settings/profile' style='color:#7c6cf8'>Manage email preferences</a>
          </p>
        </td></tr>

      </table>
    </td></tr>
  </table>
</body>
</html>";
}

function sendMail(string $toEmail, string $toName, string $subject, string $body): bool
{
    $host     = getenv('MAIL_HOST') ?: '';
    $port     = (int)(getenv('MAIL_PORT') ?: 587);
    $user     = getenv('MAIL_USER') ?: '';
    $pass     = getenv('MAIL_PASS') ?: '';
    $from     = getenv('MAIL_FROM') ?: 'noreply@chirp.local';
    $fromName = getenv('MAIL_FROM_NAME') ?: config('app', 'app_name');

    // If no SMTP configured, fall back to PHP mail()
    if (!$host || !$user) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$fromName} <{$from}>\r\n";
        return mail($toEmail, $subject, $body, $headers);
    }

    // Simple SMTP send (no dependency required)
    try {
        $socket = @fsockopen(
            ($port === 465 ? 'ssl://' : '') . $host,
            $port, $errno, $errstr, 10
        );
        if (!$socket) return false;

        $recv = fgets($socket, 512);
        if (substr($recv, 0, 3) !== '220') { fclose($socket); return false; }

        $cmds = [
            "EHLO chirp.local\r\n",
            "AUTH LOGIN\r\n",
            base64_encode($user) . "\r\n",
            base64_encode($pass) . "\r\n",
            "MAIL FROM:<{$from}>\r\n",
            "RCPT TO:<{$toEmail}>\r\n",
            "DATA\r\n",
        ];

        foreach ($cmds as $cmd) {
            fputs($socket, $cmd);
            $r = fgets($socket, 512);
            // Allow 235 (auth ok), 250 (ok), 354 (start input)
            $code = (int)substr($r, 0, 3);
            if (!in_array($code, [220, 235, 250, 334, 354])) {
                fclose($socket);
                return false;
            }
        }

        $message  = "From: {$fromName} <{$from}>\r\n";
        $message .= "To: {$toName} <{$toEmail}>\r\n";
        $message .= "Subject: {$subject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($body));
        $message .= "\r\n.\r\n";

        fputs($socket, $message);
        fgets($socket, 512); // 250 ok
        fputs($socket, "QUIT\r\n");
        fclose($socket);
        return true;

    } catch (\Throwable $e) {
        error_log("SMTP error: " . $e->getMessage());
        return false;
    }
}
