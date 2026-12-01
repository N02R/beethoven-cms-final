<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use Throwable;

class GuideBlogOneModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const SETTING_KEYS = ['guide_blog1_page', 'guide_blog1'];

    /**
     * جلب البيانات الخام الكاملة للمقال الأول في الدليل (بمختلف اللغات والمفاتيح المشتركة).
     */
    public static function getRawGuideData(): array
    {
        $rawData = [];

        if (class_exists(SiteModel::class) && method_exists(SiteModel::class, 'getSettings')) {
            $settings = SiteModel::getSettings();
            if (is_array($settings)) {
                foreach (self::SETTING_KEYS as $key) {
                    if (!array_key_exists($key, $settings)) {
                        continue;
                    }
                    $decoded = self::decodePayload($settings[$key]);
                    if (!empty($decoded)) {
                        $rawData = $decoded;
                        break;
                    }
                }
            }
        }

        if (empty($rawData)) {
            $rawData = self::fetchFromPagesTable();
        }

        return self::normalizeStructure($rawData);
    }

    /**
     * جلب وتجهيز بيانات المقال الأول في الدليل (لماذا الدراسة في ألمانيا).
     * يعيد البنية الكاملة (شاملة فروع اللغات والمفاتيح المشتركة) لتوافق النماذج القديمة والمودلات والخدمات.
     */
    public static function getGuideData(): array
    {
        return self::getRawGuideData();
    }

    /**
     * جلب بيانات المقال المهيأة للغة محددة مع تراجع قياسي (lang -> de -> en -> ar)
     * وتوحيد صورة الهيرو وموضعها وبطاقات لماذا الدراسة المشتركة عبر اللغات.
     */
    public static function getLocalizedGuideData(string $lang = 'de'): array
    {
        $cleanLang = strtolower(trim($lang));
        if (!in_array($cleanLang, self::SUPPORTED_LANGS, true)) {
            $cleanLang = 'de';
        }

        $raw = self::getRawGuideData();

        $langSection = [];
        foreach ([$cleanLang, 'de', 'en', 'ar'] as $candidateLang) {
            if (!empty($raw[$candidateLang]) && is_array($raw[$candidateLang])) {
                $langSection = $raw[$candidateLang];
                break;
            }
        }

        $sharedHeroImg = trim((string)($raw['shared_hero_img'] ?? ($raw['hero_img'] ?? ($langSection['hero_img'] ?? ''))));
        $sharedHeroPos = trim((string)($raw['shared_hero_position'] ?? ($raw['hero_position'] ?? ($langSection['hero_position'] ?? 'center center'))));
        if ($sharedHeroPos === '') {
            $sharedHeroPos = 'center center';
        }

        $sharedWhyImgs = is_array($raw['shared_why_img'] ?? null)
            ? $raw['shared_why_img']
            : (is_array($langSection['shared_why_img'] ?? null) ? $langSection['shared_why_img'] : []);

        $whyCards = is_array($langSection['why_cards'] ?? null) ? array_values($langSection['why_cards']) : [];
        foreach ($whyCards as $idx => &$card) {
            if (!is_array($card)) {
                continue;
            }
            if (empty($card['img']) && !empty($sharedWhyImgs[$idx]) && is_string($sharedWhyImgs[$idx])) {
                $card['img'] = $sharedWhyImgs[$idx];
            }
        }
        unset($card);

        $langSection['hero_img'] = $sharedHeroImg;
        $langSection['hero_position'] = $sharedHeroPos;
        $langSection['why_cards'] = $whyCards;
        $langSection['notes_items'] = is_array($langSection['notes_items'] ?? null) ? array_values($langSection['notes_items']) : [];
        $langSection['timeline_steps'] = is_array($langSection['timeline_steps'] ?? null) ? array_values($langSection['timeline_steps']) : [];

        $langSection['shared_hero_img'] = $sharedHeroImg;
        $langSection['shared_hero_position'] = $sharedHeroPos;
        $langSection['shared_why_img'] = $sharedWhyImgs;

        foreach (self::SUPPORTED_LANGS as $langKey) {
            $langSection[$langKey] = $raw[$langKey] ?? [];
        }

        return $langSection;
    }

    /**
     * فك تشفير قيمة الإعدادات بأمان سواء كانت مصفوفة أو نص JSON.
     */
    private static function decodePayload(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
    }

    /**
     * قراءة احتياطية من جدول pages في حال عدم وجود المفتاح في global_settings.
     */
    private static function fetchFromPagesTable(): array
    {
        if (!class_exists(Database::class) || !method_exists(Database::class, 'getConnection')) {
            return [];
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
            foreach (self::SETTING_KEYS as $key) {
                $stmt->execute(['k' => $key]);
                $rawJson = $stmt->fetchColumn();
                if (is_string($rawJson) && $rawJson !== '') {
                    $decoded = self::decodePayload($rawJson);
                    if (!empty($decoded)) {
                        return $decoded;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('GuideBlogOneModel DB fallback error: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * توحيد بنية المصفوفة وضمان وجود فروع اللغات الثلاث والحقول المشتركة.
     */
    private static function normalizeStructure(array $data): array
    {
        if (empty($data)) {
            return [];
        }

        $hasLangBranch = false;
        foreach (self::SUPPORTED_LANGS as $lang) {
            if (isset($data[$lang]) && is_array($data[$lang])) {
                $hasLangBranch = true;
                break;
            }
        }

        if (!$hasLangBranch) {
            $baseBranch = $data;
            foreach (self::SUPPORTED_LANGS as $lang) {
                $data[$lang] = $baseBranch;
            }
        } else {
            foreach (self::SUPPORTED_LANGS as $lang) {
                if (!isset($data[$lang]) || !is_array($data[$lang])) {
                    $data[$lang] = [];
                }
            }
        }

        $heroImg = trim((string)($data['shared_hero_img'] ?? ($data['hero_img'] ?? '')));
        if ($heroImg === '') {
            foreach (self::SUPPORTED_LANGS as $lang) {
                $candidate = trim((string)($data[$lang]['hero_img'] ?? ''));
                if ($candidate !== '') {
                    $heroImg = $candidate;
                    break;
                }
            }
        }

        $heroPos = trim((string)($data['shared_hero_position'] ?? ($data['hero_position'] ?? '')));
        if ($heroPos === '') {
            foreach (self::SUPPORTED_LANGS as $lang) {
                $candidate = trim((string)($data[$lang]['hero_position'] ?? ''));
                if ($candidate !== '') {
                    $heroPos = $candidate;
                    break;
                }
            }
        }
        if ($heroPos === '') {
            $heroPos = 'center center';
        }

        $data['shared_hero_img'] = $heroImg;
        $data['shared_hero_position'] = $heroPos;
        if (!isset($data['shared_why_img']) || !is_array($data['shared_why_img'])) {
            $data['shared_why_img'] = [];
        }

        return $data;
    }
}
