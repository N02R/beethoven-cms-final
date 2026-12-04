<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use Throwable;

class GuideBlogTwoModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const SETTING_KEYS = ['guide_blog2_page', 'guide_blog2'];
    private const PAGE_KEYS = ['guide_blog2', 'guide_blog2_page'];

    /**
     * جلب وتجهيز بيانات المقال الثاني في الدليل مترجمة ومجهزة بالكامل مع توحيد الصور عبر جميع اللغات.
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
                'timeline_title' => 'Ihr Weg nach Deutschland Schritt für Schritt mit BCS',
                'notes_title'    => 'Was bietet Ihnen Beethoven City Services für Studierende?',
            ],
            'en' => [
                'why_title'      => 'Why Study in Germany?',
                'timeline_title' => 'Your Step-by-Step Journey to Germany with BCS',
                'notes_title'    => 'What Does Beethoven City Services Offer Students?',
            ],
            'ar' => [
                'why_title'      => 'لماذا الدراسة في ألمانيا؟',
                'timeline_title' => 'رحلتك إلى ألمانيا خطوة بخطوة مع BCS',
                'notes_title'    => 'ماذا تقدم لك بيتهوفن سيتي للخدمات الطلابية؟',
            ],
        ];
        $fallbackLabels = $defaultsByLang[$activeLang];

        $decodedRoot = self::loadRawPayload();
        $normalizedRoot = self::normalizeStructure($decodedRoot);

        $langSection = [];
        foreach ($fallbackOrder as $code) {
            if (isset($normalizedRoot[$code]) && is_array($normalizedRoot[$code])) {
                $langSection = $normalizedRoot[$code];
                break;
            }
        }
        if (empty($langSection) && !empty($normalizedRoot)) {
            $langSection = $normalizedRoot;
        }

        // 1. توحيد صورة الغلاف وموضعها عبر جميع اللغات
        $sharedHeroImg = self::resolveSharedHeroImg($normalizedRoot, $fallbackOrder);
        if ($sharedHeroImg === '') {
            $sharedHeroImg = 'assets/img/home/image(0).jpg';
        }

        $sharedHeroPos = self::resolveSharedHeroPos($normalizedRoot, $fallbackOrder);
        if ($sharedHeroPos === '') {
            $sharedHeroPos = 'center center';
        }

        // 2. توحيد صور بطاقات "لماذا الدراسة" عبر جميع اللغات
        $sharedWhyImgs = self::resolveSharedIndexedAssets(
            $normalizedRoot,
            'shared_why_img',
            ['why_cards', 'why_items'],
            'img',
            $fallbackOrder
        );

        $whyCards = is_array($langSection['why_cards'] ?? null)
            ? array_values($langSection['why_cards'])
            : (is_array($langSection['why_items'] ?? null) ? array_values($langSection['why_items']) : []);

        $maxWhyCount = max(count($whyCards), count($sharedWhyImgs));
        if (empty($whyCards) && !empty($sharedWhyImgs)) {
            foreach ($sharedWhyImgs as $idx => $sImg) {
                $whyCards[$idx] = ['title' => '', 'text' => '', 'img' => $sImg];
            }
        }

        for ($idx = 0; $idx < $maxWhyCount; $idx++) {
            if (!isset($whyCards[$idx]) || !is_array($whyCards[$idx])) {
                $whyCards[$idx] = [];
            }
            $unifiedImg = trim((string)($sharedWhyImgs[$idx] ?? ($whyCards[$idx]['img'] ?? '')));
            if ($unifiedImg !== '') {
                $whyCards[$idx]['img'] = $unifiedImg;
            }
        }

        // 3. توحيد أيقونات خطوات الرحلة عبر جميع اللغات
        $sharedStepImgs = self::resolveSharedIndexedAssets(
            $normalizedRoot,
            'shared_steps_img',
            ['timeline_steps', 'timeline', 'steps'],
            'icon',
            $fallbackOrder
        );

        $timelineSteps = is_array($langSection['timeline_steps'] ?? null)
            ? array_values($langSection['timeline_steps'])
            : (is_array($langSection['timeline'] ?? null) ? array_values($langSection['timeline']) : []);

        foreach ($timelineSteps as $idx => &$step) {
            if (!is_array($step)) {
                continue;
            }
            $stepNum = (int)$idx + 1;
            $unifiedStepIcon = trim((string)($sharedStepImgs[$idx] ?? ($step['icon'] ?? '')));
            $step['icon'] = $unifiedStepIcon !== ''
                ? $unifiedStepIcon
                : 'assets/img/vector/Grouptime' . $stepNum . '.png';

            if (empty($step['num_img'])) {
                $step['num_img'] = 'assets/img/vector/Group' . $stepNum . '.png';
            }
            if (empty($step['dot_class'])) {
                $step['dot_class'] = 'bg-blue';
            }
        }
        unset($step);

        $notesItems = is_array($langSection['services_advice_points'] ?? null)
            ? array_values($langSection['services_advice_points'])
            : (is_array($langSection['notes_items'] ?? null)
                ? array_values($langSection['notes_items'])
                : (is_array($langSection['notes'] ?? null) ? array_values($langSection['notes']) : []));

        $resolvedNotesTitle = (isset($langSection['services_advice_title']) && trim((string)$langSection['services_advice_title']) !== '')
            ? (string)$langSection['services_advice_title']
            : ((isset($langSection['notes_title']) && trim((string)$langSection['notes_title']) !== '')
                ? (string)$langSection['notes_title']
                : $fallbackLabels['notes_title']);

        $resolvedWhyTitle = (isset($langSection['why_title']) && trim((string)$langSection['why_title']) !== '')
            ? (string)$langSection['why_title']
            : $fallbackLabels['why_title'];

        $resolvedTimelineTitle = (isset($langSection['timeline_title']) && trim((string)$langSection['timeline_title']) !== '')
            ? (string)$langSection['timeline_title']
            : $fallbackLabels['timeline_title'];

        $result = $langSection;
        $result['active_lang'] = $activeLang;
        $result['page_breadcrumb'] = (string)($langSection['page_breadcrumb'] ?? '');
        $result['page_breadcrumb_url'] = (string)($langSection['page_breadcrumb_url'] ?? '#');
        $result['hero_img'] = $sharedHeroImg;
        $result['hero_position'] = $sharedHeroPos;
        $result['main_title'] = (string)($langSection['main_title'] ?? '');
        $result['main_desc'] = (string)($langSection['main_desc'] ?? '');
        $result['services_advice_title'] = $resolvedNotesTitle;
        $result['services_advice_points'] = $notesItems;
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
        $result['shared_steps_img'] = $sharedStepImgs;

        foreach (self::SUPPORTED_LANGS as $langCode) {
            $branch = (isset($normalizedRoot[$langCode]) && is_array($normalizedRoot[$langCode]))
                ? $normalizedRoot[$langCode]
                : [];
            $branch['hero_img'] = $sharedHeroImg;
            $branch['hero_position'] = $sharedHeroPos;
            $result[$langCode] = $branch;
        }

        return $result;
    }

    /**
     * جلب البيانات الخام الكاملة للمقال الثاني في الدليل (بمختلف اللغات والمفاتيح المشتركة).
     */
    public static function getRawGuideData(): array
    {
        $rawData = self::loadRawPayload();
        return self::normalizeStructure($rawData);
    }

    /**
     * جلب بيانات المقال المهيأة للغة محددة مع تراجع قياسي.
     */
    public static function getLocalizedGuideData(string $lang = 'de'): array
    {
        return self::getGuideData($lang);
    }

    private static function loadRawPayload(): array
    {
        if (class_exists(SiteModel::class) && method_exists(SiteModel::class, 'getSettings')) {
            $settings = SiteModel::getSettings();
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
        }

        return self::fetchFromPagesTable();
    }

    private static function resolveSharedHeroImg(array $data, array $langOrder): string
    {
        $candidate = trim((string)($data['shared_hero_img'] ?? ($data['hero_img'] ?? '')));
        if ($candidate !== '') {
            return $candidate;
        }
        foreach ($langOrder as $lang) {
            $branchImg = trim((string)($data[$lang]['hero_img'] ?? ''));
            if ($branchImg !== '') {
                return $branchImg;
            }
        }
        return '';
    }

    private static function resolveSharedHeroPos(array $data, array $langOrder): string
    {
        $candidate = trim((string)($data['shared_hero_position'] ?? ($data['hero_position'] ?? '')));
        if ($candidate !== '') {
            return $candidate;
        }
        foreach ($langOrder as $lang) {
            $branchPos = trim((string)($data[$lang]['hero_position'] ?? ''));
            if ($branchPos !== '') {
                return $branchPos;
            }
        }
        return 'center center';
    }

    /**
     * يجمع ويُوحّد الصور المفهرسة (مثل صور بطاقات why أو أيقونات timeline) عبر اللغات والمفاتيح المشتركة.
     */
    private static function resolveSharedIndexedAssets(
        array $data,
        string $sharedKey,
        array $listKeys,
        string $itemField,
        array $langOrder
    ): array {
        $sharedList = is_array($data[$sharedKey] ?? null) ? array_values($data[$sharedKey]) : [];
        $maxCount = count($sharedList);

        foreach ($langOrder as $lang) {
            $branch = is_array($data[$lang] ?? null) ? $data[$lang] : [];
            foreach ($listKeys as $listKey) {
                if (isset($branch[$listKey]) && is_array($branch[$listKey])) {
                    $maxCount = max($maxCount, count($branch[$listKey]));
                    break;
                }
            }
        }

        $unified = [];
        for ($i = 0; $i < $maxCount; $i++) {
            $val = trim((string)($sharedList[$i] ?? ''));
            if ($val === '') {
                foreach ($langOrder as $lang) {
                    $branch = is_array($data[$lang] ?? null) ? $data[$lang] : [];
                    foreach ($listKeys as $listKey) {
                        if (!isset($branch[$listKey]) || !is_array($branch[$listKey])) {
                            continue;
                        }
                        $items = array_values($branch[$listKey]);
                        $candidate = trim((string)($items[$i][$itemField] ?? ''));
                        if ($candidate !== '') {
                            $val = $candidate;
                            break 2;
                        }
                    }
                }
            }
            if ($val !== '') {
                $unified[$i] = $val;
            }
        }

        return $unified;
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
            error_log('GuideBlogTwoModel DB fallback error: ' . $e->getMessage());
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

        $heroImg = self::resolveSharedHeroImg($data, self::SUPPORTED_LANGS);
        $heroPos = self::resolveSharedHeroPos($data, self::SUPPORTED_LANGS);

        $data['shared_hero_img'] = $heroImg;
        $data['shared_hero_position'] = $heroPos;
        $data['shared_why_img'] = self::resolveSharedIndexedAssets(
            $data,
            'shared_why_img',
            ['why_cards', 'why_items'],
            'img',
            self::SUPPORTED_LANGS
        );
        $data['shared_steps_img'] = self::resolveSharedIndexedAssets(
            $data,
            'shared_steps_img',
            ['timeline_steps', 'timeline', 'steps'],
            'icon',
            self::SUPPORTED_LANGS
        );

        return $data;
    }
}
