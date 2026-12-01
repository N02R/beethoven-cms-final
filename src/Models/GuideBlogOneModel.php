<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use Throwable;

class GuideBlogOneModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const SETTING_KEYS = ['guide_blog1_page', 'guide_blog1'];
    private const PAGE_KEYS = ['guide_blog1', 'guide_blog1_page'];

    /**
     * جلب وتجهيز بيانات المقال الأول في الدليل مترجمة ومجهزة بالكامل على منطق EducationModel.
     */
    public static function getGuideData(?string $lang = null): array
    {
        $candidateLang = strtolower(trim((string)(
            $lang
            ?? ($_SESSION['site_lang'] ?? (function_exists('get_current_lang') ? get_current_lang() : 'de'))
        )));
        $activeLang = in_array($candidateLang, self::SUPPORTED_LANGS, true) ? $candidateLang : 'de';
        $fallbackOrder = array_values(array_unique([$activeLang, 'de', 'en', 'ar']));

        $defaultsByLang = [
            'de' => [
                'why_title'      => 'Warum in Deutschland studieren?',
                'timeline_title' => 'Schritte zum Studium in Deutschland',
                'notes_title'    => 'Wichtige Hinweise',
            ],
            'en' => [
                'why_title'      => 'Why Study in Germany?',
                'timeline_title' => 'Steps to Study in Germany',
                'notes_title'    => 'Important Notes',
            ],
            'ar' => [
                'why_title'      => 'لماذا الدراسة في ألمانيا؟',
                'timeline_title' => 'خطوات الدراسة في ألمانيا',
                'notes_title'    => 'ملاحظات هامة',
            ],
        ];
        $fallbackLabels = $defaultsByLang[$activeLang];

        $settings = (class_exists(SiteModel::class) && method_exists(SiteModel::class, 'getSettings'))
            ? (SiteModel::getSettings() ?? [])
            : [];

        $getRawDecoded = static function () use ($settings): array {
            if (is_array($settings)) {
                foreach (self::SETTING_KEYS as $key) {
                    if (!array_key_exists($key, $settings)) {
                        continue;
                    }
                    $decoded = self::decodePayload($settings[$key]);
                    if (!empty($decoded)) {
                        return $decoded;
                    }
                }
            }
            return self::fetchFromPagesTable();
        };

        $decodedRoot = $getRawDecoded();

        $getLangData = static function (array $default = []) use ($decodedRoot, $fallbackOrder): array {
            if (empty($decodedRoot)) {
                return $default;
            }
            foreach ($fallbackOrder as $code) {
                if (isset($decodedRoot[$code]) && is_array($decodedRoot[$code])) {
                    return $decodedRoot[$code];
                }
            }
            return $decodedRoot;
        };

        $langSection = $getLangData([]);

        $sharedHeroImg = trim((string)(
            $decodedRoot['shared_hero_img']
            ?? ($decodedRoot['hero_img']
                ?? ($langSection['hero_img'] ?? 'assets/img/home/image(0).jpg'))
        ));
        if ($sharedHeroImg === '') {
            $sharedHeroImg = 'assets/img/home/image(0).jpg';
        }

        $sharedHeroPos = trim((string)(
            $decodedRoot['shared_hero_position']
            ?? ($decodedRoot['hero_position']
                ?? ($langSection['hero_position'] ?? 'center center'))
        ));
        if ($sharedHeroPos === '') {
            $sharedHeroPos = 'center center';
        }

        $sharedWhyImgs = is_array($decodedRoot['shared_why_img'] ?? null)
            ? array_values($decodedRoot['shared_why_img'])
            : (is_array($langSection['shared_why_img'] ?? null) ? array_values($langSection['shared_why_img']) : []);

        $whyCards = is_array($langSection['why_cards'] ?? null) ? array_values($langSection['why_cards']) : [];
        foreach ($whyCards as $idx => &$card) {
            if (!is_array($card)) {
                continue;
            }
            if (empty($card['img']) && isset($sharedWhyImgs[$idx]) && is_string($sharedWhyImgs[$idx]) && $sharedWhyImgs[$idx] !== '') {
                $card['img'] = $sharedWhyImgs[$idx];
            }
        }
        unset($card);

        $timelineSteps = is_array($langSection['timeline_steps'] ?? null)
            ? array_values($langSection['timeline_steps'])
            : (is_array($langSection['timeline'] ?? null) ? array_values($langSection['timeline']) : []);

        foreach ($timelineSteps as $idx => &$step) {
            if (!is_array($step)) {
                continue;
            }
            $stepNum = (int)$idx + 1;
            if (empty($step['icon'])) {
                $step['icon'] = 'assets/img/vector/Grouptime' . $stepNum . '.png';
            }
            if (empty($step['num_img'])) {
                $step['num_img'] = 'assets/img/vector/Group' . $stepNum . '.png';
            }
            if (empty($step['dot_class'])) {
                $step['dot_class'] = 'bg-blue';
            }
        }
        unset($step);

        $notesItems = is_array($langSection['notes_items'] ?? null)
            ? array_values($langSection['notes_items'])
            : (is_array($langSection['notes'] ?? null) ? array_values($langSection['notes']) : []);

        $resolvedWhyTitle = (isset($langSection['why_title']) && trim((string)$langSection['why_title']) !== '')
            ? (string)$langSection['why_title']
            : $fallbackLabels['why_title'];

        $resolvedTimelineTitle = (isset($langSection['timeline_title']) && trim((string)$langSection['timeline_title']) !== '')
            ? (string)$langSection['timeline_title']
            : $fallbackLabels['timeline_title'];

        $resolvedNotesTitle = (isset($langSection['notes_title']) && trim((string)$langSection['notes_title']) !== '')
            ? (string)$langSection['notes_title']
            : $fallbackLabels['notes_title'];

        $result = $langSection;
        $result['active_lang'] = $activeLang;
        $result['page_breadcrumb'] = (string)($langSection['page_breadcrumb'] ?? '');
        $result['page_breadcrumb_url'] = (string)($langSection['page_breadcrumb_url'] ?? '#');
        $result['hero_img'] = $sharedHeroImg;
        $result['hero_position'] = $sharedHeroPos;
        $result['main_title'] = (string)($langSection['main_title'] ?? '');
        $result['main_desc'] = (string)($langSection['main_desc'] ?? '');
        $result['notes_title'] = $resolvedNotesTitle;
        $result['notes_items'] = $notesItems;
        $result['why_title'] = $resolvedWhyTitle;
        $result['why_desc'] = (string)($langSection['why_desc'] ?? '');
        $result['why_cards'] = $whyCards;
        $result['timeline_title'] = $resolvedTimelineTitle;
        $result['timeline_desc'] = (string)($langSection['timeline_desc'] ?? '');
        $result['timeline_steps'] = $timelineSteps;

        $result['shared_hero_img'] = $sharedHeroImg;
        $result['shared_hero_position'] = $sharedHeroPos;
        $result['shared_why_img'] = $sharedWhyImgs;

        foreach (self::SUPPORTED_LANGS as $langCode) {
            $result[$langCode] = (isset($decodedRoot[$langCode]) && is_array($decodedRoot[$langCode]))
                ? $decodedRoot[$langCode]
                : [];
        }

        return $result;
    }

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
     * جلب بيانات المقال المهيأة للغة محددة مع تراجع قياسي.
     */
    public static function getLocalizedGuideData(string $lang = 'de'): array
    {
        return self::getGuideData($lang);
    }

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

    private static function fetchFromPagesTable(): array
    {
        if (!class_exists(Database::class) || !method_exists(Database::class, 'getConnection')) {
            return [];
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
            foreach (self::PAGE_KEYS as $key) {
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
