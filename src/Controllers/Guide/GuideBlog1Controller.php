<?php
declare(strict_types=1);

namespace App\Controllers\Guide;

use App\Core\Security;
use App\Models\GuideBlogOneModel;
use App\Models\SiteModel;
use Throwable;

class GuideBlog1Controller
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];

    public function index(string $lang = 'de'): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_strict_mode', '1');
            if (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            ) {
                ini_set('session.cookie_secure', '1');
            }
            session_start();
        }

        $cleanLang = strtolower(trim($lang));
        if (!in_array($cleanLang, self::SUPPORTED_LANGS, true)) {
            $sessionLang = strtolower(trim((string)($_SESSION['site_lang'] ?? '')));
            $cleanLang = in_array($sessionLang, self::SUPPORTED_LANGS, true) ? $sessionLang : 'de';
        }
        $_SESSION['site_lang'] = $cleanLang;

        $current_lang = $cleanLang;
        $current_dir  = ($current_lang === 'ar') ? 'rtl' : 'ltr';
        $path_prefix  = '/' . $current_lang . '/';

        $root_path = realpath(__DIR__ . '/../../../');
        if ($root_path === false) {
            $root_path = dirname(__DIR__, 3);
        }

        $data = [];
        if (class_exists(SiteModel::class) && method_exists(SiteModel::class, 'getGlobalData')) {
            $globalData = SiteModel::getGlobalData();
            if (is_array($globalData)) {
                $data = $globalData;
            }
        }

        $rawBlogPage = [];
        $guide_data  = [];
        if (class_exists(GuideBlogOneModel::class)) {
            if (method_exists(GuideBlogOneModel::class, 'getRawGuideData')) {
                $rawBlogPage = GuideBlogOneModel::getRawGuideData();
            }
            if (method_exists(GuideBlogOneModel::class, 'getLocalizedGuideData')) {
                $guide_data = GuideBlogOneModel::getLocalizedGuideData($current_lang);
            } elseif (method_exists(GuideBlogOneModel::class, 'getGuideData')) {
                $fallbackAll = GuideBlogOneModel::getGuideData();
                $guide_data = is_array($fallbackAll[$current_lang] ?? null)
                    ? $fallbackAll[$current_lang]
                    : (is_array($fallbackAll) ? $fallbackAll : []);
            }
        }

        $sharedHeroImg = (string)($guide_data['shared_hero_img'] ?? ($rawBlogPage['shared_hero_img'] ?? ($guide_data['hero_img'] ?? '')));
        $sharedHeroPos = (string)($guide_data['shared_hero_position'] ?? ($rawBlogPage['shared_hero_position'] ?? ($guide_data['hero_position'] ?? 'center center')));
        $sharedWhyImgs = is_array($guide_data['shared_why_img'] ?? null)
            ? $guide_data['shared_why_img']
            : (is_array($rawBlogPage['shared_why_img'] ?? null) ? $rawBlogPage['shared_why_img'] : []);

        $is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
        $user_role    = (string)($_SESSION['role'] ?? '');
        $is_admin     = $is_logged_in && ($user_role === 'admin' || $user_role === 'super_admin');
        $admin_name   = (string)($_SESSION['admin_name'] ?? 'المشرف');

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
            } else {
                $csrf_token = bin2hex(random_bytes(32));
                $_SESSION['csrf_token'] = $csrf_token;
            }
        }

        $data['current_lang']       = $current_lang;
        $data['current_dir']        = $current_dir;
        $data['guide_blog1']        = $rawBlogPage;
        $data['guide_data']         = $guide_data;
        $data['shared_hero_img']    = $sharedHeroImg;
        $data['shared_hero_position'] = $sharedHeroPos;
        $data['shared_why_img']     = $sharedWhyImgs;
        $data['is_admin']           = $is_admin;
        $data['is_logged_in']       = $is_logged_in;
        $data['admin_name']         = $admin_name;
        $data['csrf_token']         = $csrf_token;
        $data['path_prefix']        = $path_prefix;

        $page_css = [
            '/assets/css/education.css',
            '/assets/css/edu-services.css',
        ];

        $header_file = $root_path . '/src/Views/partials/header.php';
        if (is_file($header_file)) {
            include_once $header_file;
        } else {
            http_response_code(500);
            echo '<div class="container py-3 text-danger">Unable to load site header.</div>';
        }

        $view_file = $root_path . '/src/Views/guide/guide-blog1.php';
        if (is_file($view_file)) {
            require_once $view_file;
        } else {
            http_response_code(404);
            echo '<div class="container py-5 text-center"><h3>Article view not found.</h3></div>';
        }

        if ($is_admin) {
            $modals_file = $root_path . '/src/Views/guide/includes/admin_guide_blog1_modals.php';
            if (is_file($modals_file)) {
                include_once $modals_file;
            }
        }

        $footer_file = $root_path . '/src/Views/partials/footer.php';
        if (is_file($footer_file)) {
            include_once $footer_file;
        } else {
            echo '<div class="container py-3 text-danger">Unable to load site footer.</div>';
        }
    }
}
