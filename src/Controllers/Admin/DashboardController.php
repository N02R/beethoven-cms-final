
<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Security;
use App\Core\AdminAuthMiddleware;
use App\Models\DashboardModel;
use App\Config\Database;
use PDO;

class DashboardController
{
    /**
     * التحقق الموحد من جلسة المدير عبر Middleware.
     */
    private function ensureSessionAndAuth(): void
    {
        AdminAuthMiddleware::handle();
    }

    /**
     * إنهاء الجلسة وإعادة التوجيه إلى صفحة تسجيل الدخول.
     */
    private function forceLogout(string $reason): void
    {
        // الاحتفاظ باللغة المختارة قبل تدمير الجلسة.
        $language = $_SESSION['admin_login_lang']
            ?? $_SESSION['site_lang']
            ?? 'de';

        if (!in_array($language, ['de', 'en', 'ar'], true)) {
            $language = 'de';
        }

        // إنهاء بيانات الجلسة.
        $_SESSION = [];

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

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        // إعادة التوجيه مع الاحتفاظ باللغة المختارة.
        header(
            'Location: /admin/login?lang='
            . urlencode($language)
            . '&message='
            . urlencode($reason)
        );

        exit();
    }

    /**
     * فك JSON بأمان مع قيمة افتراضية.
     */
    private function decodeJsonSafe(mixed $value, array $default = []): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * عرض لوحة التحكم.
     */
    public function index(): void
    {
        $this->ensureSessionAndAuth();

        // 1. جلب الإحصائيات وطلبات الاستشارة.
        $configData = class_exists(DashboardModel::class)
            ? DashboardModel::getDashboardData()
            : [];

        // 2. جلب إعدادات الموقع.
        $rawSettings = [];

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query(
                "SELECT setting_key, setting_value FROM global_settings"
            );

            $rawSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        } catch (\Throwable $e) {
            error_log(
                "Failed to fetch site settings in DashboardController: "
                . $e->getMessage()
            );
        }

        // 3. تجهيز البيانات.
        $consultEmails = is_array($configData['consult_emails'] ?? null)
            ? $configData['consult_emails']
            : [];

        $consultCount = (int)(
            $configData['consult_count'] ?? count($consultEmails)
        );

        $menuLinks = $this->decodeJsonSafe(
            $rawSettings['menu_links'] ?? null,
            []
        );

        $menuCount = count($menuLinks) > 0
            ? count($menuLinks)
            : 6;

        $currentLogo = (string)(
            $rawSettings['site_logo']
            ?? ($configData['current_logo'] ?? 'assets/img/logo.png')
        );

        $adStatus = (string)(
            $rawSettings['ad_status']
            ?? ($configData['ad_status'] ?? 'Draft')
        );

        $adType = (string)(
            $rawSettings['ad_type']
            ?? ($configData['ad_type'] ?? 'text')
        );

        $roleBadgeText = (
            ($_SESSION['role'] ?? '') === 'super_admin'
        )
            ? 'مشرف عام (Super Admin)'
            : 'مسؤول النظام (Admin)';

        // 4. تجهيز البيانات التي تحتاجها لوحة التحكم.
        $data = [
            'csrf_token'             => $_SESSION['csrf_token'],
            'admin_name'             => $_SESSION['admin_name'] ?? 'المشرف',
            'current_logo'           => $currentLogo,
            'ad_status'              => $adStatus,
            'ad_type'                => $adType,
            'menu_count'             => $menuCount,
            'consult_emails'         => $consultEmails,
            'consult_count'          => $consultCount,
            'role_badge_text'        => $roleBadgeText,

            'site_title'             => (string)($rawSettings['site_title'] ?? 'Beethoven CMS'),
            'site_email'             => (string)($rawSettings['site_email'] ?? ''),
            'site_logo'              => $currentLogo,
            'site_logo_path'         => (string)($rawSettings['site_logo_path'] ?? ''),
            'site_logo_text'         => $rawSettings['site_logo_text'] ?? '',

            'social_links'           => $this->decodeJsonSafe($rawSettings['social_links'] ?? null, []),
            'menu_links'             => $menuLinks,
            'languages'              => $this->decodeJsonSafe($rawSettings['languages'] ?? null, []),
            'announcement'           => $this->decodeJsonSafe($rawSettings['announcement'] ?? null, []),

            'consult_title'          => (string)($rawSettings['consult_title'] ?? ''),
            'consult_desc'           => (string)($rawSettings['consult_desc'] ?? ''),
            'footer_desc'            => (string)($rawSettings['footer_desc'] ?? ''),
            'hero'                   => $this->decodeJsonSafe($rawSettings['hero'] ?? null, []),
            'services_section_title' => (string)($rawSettings['services_section_title'] ?? ''),
            'services_section_desc'  => (string)($rawSettings['services_section_desc'] ?? ''),
            'services'               => $this->decodeJsonSafe($rawSettings['services'] ?? null, []),

            'team_title'             => (string)($rawSettings['team_title'] ?? 'فريق العمل'),
            'team_desc'              => (string)($rawSettings['team_desc'] ?? ''),
            'team_members'           => $this->decodeJsonSafe($rawSettings['team_items'] ?? null, []),

            'raw_settings'           => $rawSettings
        ];

        // 5. السماح الآمن بعرض View.
        if (!defined('ALLOWED_ACCESS')) {
            define('ALLOWED_ACCESS', true);
        }

        // 6. تحميل View لوحة التحكم.
        $viewFile = __DIR__ . '/../../Views/admin/dashboard.php';

        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            http_response_code(404);
            echo "Dashboard View file not found.";
        }
    }

    /**
     * تسجيل الخروج الآمن.
     */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method Not Allowed');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            http_response_code(401);
            exit('Unauthorized');
        }

        $token = (string)($_POST['csrf_token'] ?? '');

        if (!Security::verifyCsrfToken($token)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        $this->forceLogout('logout_success');
    }
}