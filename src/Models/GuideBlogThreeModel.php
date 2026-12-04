<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use Throwable;

class GuideBlogThreeModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const PAGE_KEY = 'guide_blog3';

    private static ?array $rawCache = null;

    /**
     * جلب البيانات الخام الكاملة للمقال الثالث (شاملة اللغات والأصول المشتركة)
     */
    public static function getRawGuideData(): array
    {
        if (self::$rawCache !== null) {
            return self::$rawCache;
        }

        $decoded = self::loadFromPagesTable();

        if (empty($decoded)) {
            $decoded = self::loadFromSiteSettings();
        }

        if (!is_array($decoded)) {
            $decoded = [];
        }

        self::$rawCache = self::normalizeSharedAssets($decoded);
        return self::$rawCache;
    }

    /**
     * جلب وتجهيز بيانات المقال الثالث للغة المحددة مع مزامنة الأصول المشتركة
     */
    public static function getGuideData(string $lang = 'de'): array
    {
        $cleanLang = strtolower(trim($lang));
        if (!in_array($cleanLang, self::SUPPORTED_LANGS, true)) {
            $cleanLang = 'de';
        }

        $raw = self::getRawGuideData();
        $defaults = self::getDefaultLangData($cleanLang);

        $langBranch = [];
        if (isset($raw[$cleanLang]) && is_array($raw[$cleanLang])) {
            $langBranch = $raw[$cleanLang];
        } elseif (isset($raw['de']) && is_array($raw['de'])) {
            $langBranch = $raw['de'];
        } elseif (isset($raw['en']) && is_array($raw['en'])) {
            $langBranch = $raw['en'];
        } elseif (isset($raw['ar']) && is_array($raw['ar'])) {
            $langBranch = $raw['ar'];
        }

        $merged = array_merge($defaults, $langBranch);

        if (!empty($raw['shared_hero_img']) && is_string($raw['shared_hero_img'])) {
            $merged['hero_img'] = $raw['shared_hero_img'];
        }
        if (!empty($raw['shared_hero_position']) && is_string($raw['shared_hero_position'])) {
            $merged['hero_position'] = $raw['shared_hero_position'];
        }

        if (!empty($raw['shared_steps_img']) && is_array($raw['shared_steps_img']) && !empty($merged['timeline_steps']) && is_array($merged['timeline_steps'])) {
            foreach ($merged['timeline_steps'] as $idx => &$step) {
                if (is_array($step) && isset($raw['shared_steps_img'][$idx]) && is_string($raw['shared_steps_img'][$idx]) && trim($raw['shared_steps_img'][$idx]) !== '') {
                    $step['icon'] = $raw['shared_steps_img'][$idx];
                }
            }
            unset($step);
        }

        $merged['shared_hero_img']      = $raw['shared_hero_img'] ?? ($merged['hero_img'] ?? '');
        $merged['shared_hero_position'] = $raw['shared_hero_position'] ?? ($merged['hero_position'] ?? 'center center');
        $merged['shared_why_img']       = $raw['shared_why_img'] ?? [];
        $merged['shared_steps_img']     = $raw['shared_steps_img'] ?? [];

        return $merged;
    }

    public static function clearCache(): void
    {
        self::$rawCache = null;
    }

    private static function loadFromPagesTable(): array
    {
        try {
            if (!class_exists(Database::class) || !method_exists(Database::class, 'getConnection')) {
                return [];
            }
            $pdo = Database::getConnection();
            if (!$pdo instanceof PDO) {
                return [];
            }

            $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
            $stmt->execute(['k' => self::PAGE_KEY]);
            $rawJson = $stmt->fetchColumn();

            if (is_string($rawJson) && trim($rawJson) !== '') {
                $decoded = json_decode($rawJson, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (Throwable $e) {
            error_log('GuideBlogThreeModel::loadFromPagesTable Error: ' . $e->getMessage());
        }

        return [];
    }

    private static function loadFromSiteSettings(): array
    {
        try {
            if (!class_exists(SiteModel::class) || !method_exists(SiteModel::class, 'getSettings')) {
                return [];
            }
            $settings = SiteModel::getSettings();
            if (!is_array($settings)) {
                return [];
            }

            foreach (['guide_blog3_page', 'guide_blog3'] as $key) {
                if (!isset($settings[$key])) {
                    continue;
                }
                if (is_array($settings[$key])) {
                    return $settings[$key];
                }
                if (is_string($settings[$key]) && trim($settings[$key]) !== '') {
                    $decoded = json_decode($settings[$key], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        return $decoded;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('GuideBlogThreeModel::loadFromSiteSettings Error: ' . $e->getMessage());
        }

        return [];
    }

    private static function normalizeSharedAssets(array $raw): array
    {
        $heroImg = '';
        foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
            if (!empty($raw[$rootKey]) && is_string($raw[$rootKey]) && trim($raw[$rootKey]) !== '') {
                $heroImg = trim($raw[$rootKey]);
                break;
            }
        }
        if ($heroImg === '') {
            foreach (self::SUPPORTED_LANGS as $langCode) {
                if (!empty($raw[$langCode]['hero_img']) && is_string($raw[$langCode]['hero_img']) && trim($raw[$langCode]['hero_img']) !== '') {
                    $heroImg = trim($raw[$langCode]['hero_img']);
                    break;
                }
            }
        }
        if ($heroImg === '') {
            $heroImg = 'assets/img/guide/image.jpg';
        }

        $heroPos = '';
        foreach (['shared_hero_position', 'hero_position'] as $posKey) {
            if (!empty($raw[$posKey]) && is_string($raw[$posKey]) && trim($raw[$posKey]) !== '') {
                $heroPos = trim($raw[$posKey]);
                break;
            }
        }
        if ($heroPos === '') {
            foreach (self::SUPPORTED_LANGS as $langCode) {
                if (!empty($raw[$langCode]['hero_position']) && is_string($raw[$langCode]['hero_position']) && trim($raw[$langCode]['hero_position']) !== '') {
                    $heroPos = trim($raw[$langCode]['hero_position']);
                    break;
                }
            }
        }
        if ($heroPos === '') {
            $heroPos = 'center center';
        }

        $sharedStepImgs = is_array($raw['shared_steps_img'] ?? null) ? array_values($raw['shared_steps_img']) : [];
        if (empty($sharedStepImgs)) {
            foreach (self::SUPPORTED_LANGS as $langCode) {
                $steps = $raw[$langCode]['timeline_steps'] ?? [];
                if (is_array($steps) && !empty($steps)) {
                    foreach (array_values($steps) as $idx => $step) {
                        if (is_array($step) && !empty($step['icon']) && is_string($step['icon'])) {
                            $sharedStepImgs[$idx] = trim($step['icon']);
                        }
                    }
                    if (!empty($sharedStepImgs)) {
                        break;
                    }
                }
            }
        }

        $raw['shared_hero_img']      = $heroImg;
        $raw['shared_hero_position'] = $heroPos;
        $raw['shared_steps_img']     = $sharedStepImgs;
        if (!isset($raw['shared_why_img']) || !is_array($raw['shared_why_img'])) {
            $raw['shared_why_img'] = [];
        }

        foreach (self::SUPPORTED_LANGS as $langCode) {
            if (!isset($raw[$langCode]) || !is_array($raw[$langCode])) {
                $raw[$langCode] = [];
            }
            $raw[$langCode]['hero_img']      = $heroImg;
            $raw[$langCode]['hero_position'] = $heroPos;

            if (!empty($sharedStepImgs) && isset($raw[$langCode]['timeline_steps']) && is_array($raw[$langCode]['timeline_steps'])) {
                foreach ($raw[$langCode]['timeline_steps'] as $idx => &$step) {
                    if (is_array($step) && isset($sharedStepImgs[$idx]) && trim((string)$sharedStepImgs[$idx]) !== '') {
                        $step['icon'] = $sharedStepImgs[$idx];
                    }
                }
                unset($step);
            }
        }

        return $raw;
    }

    private static function getDefaultLangData(string $lang): array
    {
        return match ($lang) {
            'ar' => [
                'hero_img'       => 'assets/img/guide/image.jpg',
                'hero_position'  => 'center center',
                'main_title'     => 'معالجة طلبات العملاء في بيتهوفن سيتي للخدمات (BCS)',
                'main_desc'      => '',
                'notes_title'    => 'الذي يجعل معالجة طلبات العملاء لدينا مختلفة',
                'notes_items'    => [],
                'timeline_title' => 'مراحل معالجة طلبك لدينا',
                'timeline_desc'  => 'في بيتهوفن سيتي للخدمات، نقسم معالجة طلبك إلى خطوات واضحة:',
                'timeline_steps' => [],
                'cta_title'      => 'جاهز لبدء رحلتك؟',
                'cta_text'       => 'احجز استشارتك المجانية الآن مع فريق BCS وابدأ خطواتك نحو ألمانيا بثقة:',
                'cta_link_label' => 'تواصل معنا',
            ],
            'en' => [
                'hero_img'       => 'assets/img/guide/image.jpg',
                'hero_position'  => 'center center',
                'main_title'     => 'Client Request Processing at Beethoven City Services (BCS)',
                'main_desc'      => '',
                'notes_title'    => 'What Makes Our Client Request Processing Different',
                'notes_items'    => [],
                'timeline_title' => 'Stages of Processing Your Request',
                'timeline_desc'  => 'At Beethoven City Services, we divide processing your request into clear steps:',
                'timeline_steps' => [],
                'cta_title'      => 'Ready to Start Your Journey?',
                'cta_text'       => 'Book your free consultation with the BCS team now and take confident steps toward Germany:',
                'cta_link_label' => 'Contact Us',
            ],
            default => [
                'hero_img'       => 'assets/img/guide/image.jpg',
                'hero_position'  => 'center center',
                'main_title'     => 'Kundenanfragen bearbeiten bei Beethoven City Services (BCS)',
                'main_desc'      => '',
                'notes_title'    => 'Was unsere Bearbeitung von Kundenanfragen besonders macht',
                'notes_items'    => [],
                'timeline_title' => 'Phasen der Bearbeitung Ihrer Anfrage',
                'timeline_desc'  => 'Bei Beethoven City Services gliedern wir die Bearbeitung Ihrer Anfrage in klare Schritte:',
                'timeline_steps' => [],
                'cta_title'      => 'Bereit für den Start Ihrer Reise?',
                'cta_text'       => 'Buchen Sie jetzt Ihre kostenlose Erstberatung mit dem BCS-Team und starten Sie sicher Richtung Deutschland:',
                'cta_link_label' => 'Kontakt aufnehmen',
            ],
        };
    }
}
