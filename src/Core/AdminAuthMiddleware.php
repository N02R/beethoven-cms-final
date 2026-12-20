<?php
declare(strict_types=1);

namespace App\Core;

class AdminAuthMiddleware
{
    private const SESSION_IDLE_TIMEOUT = 1800;

    /**
     * التحقق من صلاحية جلسة المدير.
     */
    public static function handle(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (session_status() !== PHP_SESSION_ACTIVE) {
                self::reject();
            }
        }

        $isLoggedIn = ($_SESSION['is_logged_in'] ?? false) === true;

        $role = $_SESSION['role'] ?? '';
        $hasValidRole = is_string($role)
            && in_array($role, ['admin', 'super_admin'], true);

        $storedAgentHash = $_SESSION['user_agent_hash'] ?? '';
        $currentAgentHash = hash(
            'sha256',
            (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
        );

        $agentValid = is_string($storedAgentHash)
            && $storedAgentHash !== ''
            && hash_equals($storedAgentHash, $currentAgentHash);

        $lastActivity = $_SESSION['LAST_ACTIVITY'] ?? null;

        $activityValid = is_int($lastActivity)
            || (is_string($lastActivity) && ctype_digit($lastActivity));

        $lastActivity = $activityValid ? (int)$lastActivity : 0;

        $idleValid = $lastActivity > 0
            && $lastActivity <= time()
            && (time() - $lastActivity) <= self::SESSION_IDLE_TIMEOUT;

        if (!$isLoggedIn || !$hasValidRole || !$agentValid || !$idleValid) {
            self::reject();
        }

        $_SESSION['LAST_ACTIVITY'] = time();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return true;
    }

    /**
     * إنهاء الجلسة غير الصالحة.
     */
    ```php
/**
 * إنهاء الجلسة غير الصالحة.
 */
private static function reject(): never
{
    // الاحتفاظ بلغة الواجهة قبل تدمير الجلسة.
    $language = $_SESSION['admin_login_lang']
        ?? $_SESSION['site_lang']
        ?? 'de';

    if (!in_array($language, ['de', 'en', 'ar'], true)) {
        $language = 'de';
    }

    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    if (self::isJsonRequest()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized or session expired.',
            'error'   => 'Unauthorized',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    header(
        'Location: /admin/login?lang=' . urlencode($language)
    );
    exit;
}
```
    /**
     * تحديد ما إذا كان الطلب يتوقع JSON.
     */
    private static function isJsonRequest(): bool
    {
        return (
            isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) || (
            isset($_SERVER['HTTP_ACCEPT'])
            && str_contains((string)$_SERVER['HTTP_ACCEPT'], 'application/json')
        );
    }
}
