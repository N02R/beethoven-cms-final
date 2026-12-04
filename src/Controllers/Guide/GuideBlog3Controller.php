<?php
declare(strict_types=1);

namespace App\Controllers\Guide;

use App\Core\Security;
use App\Models\GuideBlogThreeModel;
use App\Models\SiteModel;
use Throwable;

class GuideBlog3Controller
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const SESSION_TIMEOUT = 1800; // 30 دقيقة

    public function index(string $langCode = 'de'): void
    {
        $this->initSecureSession();

        // 1. حصر اللغة في القائمة البيضاء المعتمدة (de | en | ar)
        $cleanLang = strtolower(trim($langCode));
        if (!in_array($cleanLang, self::SUPPORTED_LANGS, true)) {
            $sessionLang = strtolower(trim((string)($_SESSION['site_lang'] ?? 'de')));
            $cleanLang = in_array($sessionLang, self::SUPPORTED_LANGS, true) ? $sessionLang : 'de';
        }

        $_SESSION['site_lang'] = $cleanLang;
        $current_lang = $cleanLang;
        $current_dir  = ($current_lang === 'ar') ? 'rtl' : 'ltr';

        // 2. تحميل ملف الترجمة مع التراجع الآمن إلى الألمانية (de) ثم الإنجليزية (en) ثم العربية (ar)
        $lang = $this->loadLanguageArray($current_lang);

        // 3. جلب بيانات الموقع العامة وبيانات المقال الثالث في الدليل
        $globalData = class_exists(SiteModel::class) && method_exists(SiteModel::class, 'getGlobalData')
            ? SiteModel::getGlobalData()
            : [];

        $rawBlogPage = class_exists(GuideBlogThreeModel::class) && method_exists(GuideBlogThreeModel::class, 'getRawGuideData')
            ? GuideBlogThreeModel::getRawGuideData()
            : [];

        $guideFromModel = class_exists(GuideBlogThreeModel::class) && method_exists(GuideBlogThreeModel::class, 'getGuideData')
            ? GuideBlogThreeModel::getGuideData($current_lang)
            : [];

        $guideRaw = !empty($guideFromModel) ? $guideFromModel : ($rawBlogPage[$current_lang] ?? $rawBlogPage);
        $guideAll = is_string($guideRaw) ? (json_decode($guideRaw, true) ?? []) : (is_array($guideRaw) ? $guideRaw : []);
        $guide_data = is_array($guideAll[$current_lang] ?? null)
            ? $guideAll[$current_lang]
            : (is_array($guideAll['de'] ?? null)
                ? $guideAll['de']
                : (is_array($guideAll['en'] ?? null)
                    ? $guideAll['en']
                    : (is_array($guideAll['ar'] ?? null) ? $guideAll['ar'] : $guideAll)));

        $data = array_merge(
            is_array($globalData) ? $globalData : [],
            is_array($guide_data) ? $guide_data : []
        );

        // 4. التحقق الصارم من صلاحية المشرف وحماية الجلسة
        $is_admin     = $this->verifyAdminSession();
        $is_logged_in = $is_admin;

        $csrf_token = '';
        try {
            if (class_exists(Security::class) && method_exists(Security::class, 'generateCsrfToken')) {
                $csrf_token = (string)Security::generateCsrfToken();
            }
        } catch (Throwable $e) {
            $csrf_token = '';
        }
        if ($csrf_token === '') {
            if (!empty($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])) {
                $csrf_token = $_SESSION['csrf_token'];
            } elseif (!headers_sent()) {
                $csrf_token = bin2hex(random_bytes(32));
                $_SESSION['csrf_token'] = $csrf_token;
            }
        }

        // 5. استخراج ومزامنة الأصول المشتركة بين اللغات (Hero, Why Study, Timeline Steps)
        $sharedHeroImg = (string)($guide_data['shared_hero_img'] ?? ($rawBlogPage['shared_hero_img'] ?? ($guide_data['hero_img'] ?? '')));
        $sharedHeroPos = (string)($guide_data['shared_hero_position'] ?? ($rawBlogPage['shared_hero_position'] ?? ($guide_data['hero_position'] ?? 'center center')));
        $sharedWhyImgs = is_array($guide_data['shared_why_img'] ?? null)
            ? $guide_data['shared_why_img']
            : (is_array($rawBlogPage['shared_why_img'] ?? null) ? $rawBlogPage['shared_why_img'] : []);
        $sharedStepImgs = is_array($guide_data['shared_steps_img'] ?? null)
            ? $guide_data['shared_steps_img']
            : (is_array($rawBlogPage['shared_steps_img'] ?? null) ? $rawBlogPage['shared_steps_img'] : []);

        $data['guide_blog3']          = $rawBlogPage;
        $data['guide_data']           = $guide_data;
        $data['shared_hero_img']      = $sharedHeroImg;
        $data['shared_hero_position'] = $sharedHeroPos;
        $data['shared_why_img']       = $sharedWhyImgs;
        $data['shared_steps_img']     = $sharedStepImgs;
        $data['is_admin']             = $is_admin;
        $data['is_logged_in']         = $is_logged_in;
        $data['admin_name']           = $_SESSION['admin_name'] ?? 'Admin';
        $data['csrf_token']           = $csrf_token;
        $data['current_lang']         = $current_lang;
        $data['current_dir']          = $current_dir;

        $currentSettings = $data;
        $path_prefix     = '/';
        $page_css        = ['/assets/css/education.css', '/assets/css/edu-services.css','/assets/css/responsive-education.css'];

        // 6. عرض الهيدر، صفحة المقال الثالث، والفوتر بالترتيب القياسي
        $viewsRoot = __DIR__ . '/../../Views';

        $header_file = $viewsRoot . '/partials/header.php';
        if (is_file($header_file)) {
            include_once $header_file;
        }

        $view_file = $viewsRoot . '/guide/guide-blog3.php';
        if (is_file($view_file)) {
            require_once $view_file;
        }

        $footer_file = $viewsRoot . '/partials/footer.php';
        if (is_file($footer_file)) {
            include_once $footer_file;
        }
    }

    public function switchLang(): void
    {
        $this->initSecureSession();

        $requestedLang = strtolower(trim((string)($_GET['lang'] ?? '')));
        if (in_array($requestedLang, self::SUPPORTED_LANGS, true)) {
            $_SESSION['site_lang'] = $requestedLang;
        }

        // حماية ضد Open Redirect عبر التحقق من أن HTTP_REFERER ينتمي لنفس النطاق فقط
        $targetLang   = $_SESSION['site_lang'] ?? 'de';
        $safeRedirect = '/' . $targetLang . '/guide/guide-blog3';
        $referer      = (string)($_SERVER['HTTP_REFERER'] ?? '');

        if ($referer !== '') {
            $parsed      = parse_url($referer);
            $currentHost = (string)($_SERVER['HTTP_HOST'] ?? '');
            if (is_array($parsed) && (empty($parsed['host']) || ($currentHost !== '' && strcasecmp($parsed['host'], $currentHost) === 0))) {
                $path  = (string)($parsed['path'] ?? '/');
                $query = !empty($parsed['query']) ? ('?' . $parsed['query']) : '';
                if (str_starts_with($path, '/') && !str_starts_with($path, '//')) {
                    $safeRedirect = $path . $query;
                }
            }
        }

        header('Location: ' . $safeRedirect);
        exit;
    }

    private function initSecureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);

            session_start();
        }
    }

    private function loadLanguageArray(string $langCode): array
    {
        $langDir    = __DIR__ . '/../../Lang/';
        $candidates = [$langCode, 'de', 'en', 'ar'];

        foreach (array_unique($candidates) as $code) {
            $file = $langDir . $code . '.php';
            if (is_file($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    return $loaded;
                }
            }
        }

        return [];
    }

    private function verifyAdminSession(): bool
    {
        if (empty($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
            return false;
        }

        $role = (string)($_SESSION['role'] ?? '');
        if (!in_array($role, ['admin', 'super_admin'], true)) {
            return false;
        }

        $lastActivity = (int)($_SESSION['LAST_ACTIVITY'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > self::SESSION_TIMEOUT) {
            $_SESSION['is_logged_in'] = false;
            unset($_SESSION['role'], $_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['LAST_ACTIVITY'], $_SESSION['user_agent_hash']);
            return false;
        }

        $currentAgentHash = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (!empty($_SESSION['user_agent_hash']) && !hash_equals((string)$_SESSION['user_agent_hash'], $currentAgentHash)) {
            $_SESSION['is_logged_in'] = false;
            unset($_SESSION['role'], $_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['LAST_ACTIVITY'], $_SESSION['user_agent_hash']);
            return false;
        }

        $_SESSION['LAST_ACTIVITY'] = time();
        return true;
    }
}
