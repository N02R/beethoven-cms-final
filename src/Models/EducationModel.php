<?php
declare(strict_types=1);

namespace App\Models;

class EducationModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];

    /**
     * جلب وتجهيز بيانات أقسام صفحة التعليم مترجمة ومجهزة بالكامل وفق المعيار الهندسي المعتمد
     */
    public static function getEducationData(?string $lang = null): array
    {
        $candidateLang = strtolower(trim((string)($lang ?? ($_SESSION['site_lang'] ?? (function_exists('get_current_lang') ? get_current_lang() : 'de')))));
        $activeLang = in_array($candidateLang, self::SUPPORTED_LANGS, true) ? $candidateLang : 'de';
        $fallbackOrder = array_values(array_unique([$activeLang, 'de', 'en', 'ar']));

        $defaultsByLang = [
            'de' => [
                'why_title'      => 'Warum in Deutschland studieren?',
                'timeline_title' => 'Schritte zum Studium in Deutschland',
                'services_title' => 'Bildungsdienstleistungen',
            ],
            'en' => [
                'why_title'      => 'Why Study in Germany?',
                'timeline_title' => 'Steps to Study in Germany',
                'services_title' => 'Education Services',
            ],
            'ar' => [
                'why_title'      => 'لماذا الدراسة في ألمانيا؟',
                'timeline_title' => 'خطوات الدراسة في ألمانيا',
                'services_title' => 'خدمات التعليم',
            ],
        ];
        $fallbackLabels = $defaultsByLang[$activeLang];

        $settings = SiteModel::getSettings();

        // استخراج المصفوفة الخام الكاملة للقسم للاحتفاظ بالحقول المشتركة
        $getRawDecoded = static function (string $key) use ($settings): array {
            if (!isset($settings[$key])) {
                return [];
            }
            $raw = $settings[$key];
            $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
            return is_array($decoded) ? $decoded : [];
        };

        // دالة موحدة لاستخراج القسم باللغة المطلوبة من الكاش المركزي مع تراجع آمن
        $getLangData = static function (string $key, array $default = []) use ($getRawDecoded, $fallbackOrder): array {
            $decoded = $getRawDecoded($key);
            if (empty($decoded)) {
                return $default;
            }

            foreach ($fallbackOrder as $code) {
                if (isset($decoded[$code]) && is_array($decoded[$code])) {
                    return $decoded[$code];
                }
            }

            return $decoded;
        };

        // 1. قسم الهيرو (Edu Hero)
        $edu_hero_full = $getRawDecoded('edu_hero');
        $edu_hero = $getLangData('edu_hero', []);
        $sharedHeroImg = (string)($edu_hero_full['shared_img'] ?? ($edu_hero['shared_img'] ?? ''));
        if ($sharedHeroImg !== '' && empty($edu_hero['img'])) {
            $edu_hero['img'] = $sharedHeroImg;
        }

        // 2. قسم لماذا الدراسة (Edu Why)
        $edu_why_full = $getRawDecoded('edu_why');
        $edu_why_raw  = $getLangData('edu_why', []);
        $sharedWhyImgs = is_array($edu_why_full['shared_items_img'] ?? null)
            ? $edu_why_full['shared_items_img']
            : (is_array($edu_why_raw['shared_items_img'] ?? null) ? $edu_why_raw['shared_items_img'] : []);

        $why_items = is_array($edu_why_raw['items'] ?? null) ? array_values($edu_why_raw['items']) : [];
        foreach ($why_items as $idx => &$item) {
            if (is_array($item) && empty($item['img']) && isset($sharedWhyImgs[$idx]) && is_string($sharedWhyImgs[$idx]) && $sharedWhyImgs[$idx] !== '') {
                $item['img'] = $sharedWhyImgs[$idx];
            }
        }
        unset($item);

        $edu_why = [
            'title' => (isset($edu_why_raw['title']) && trim((string)$edu_why_raw['title']) !== '')
                ? (string)$edu_why_raw['title']
                : $fallbackLabels['why_title'],
            'desc'  => (string)($edu_why_raw['desc'] ?? ''),
            'items' => $why_items,
        ];

        // 3. قسم الخطوات الزمنية (Edu Timeline)
        $edu_timeline_full = $getRawDecoded('edu_timeline');
        $edu_timeline_raw  = $getLangData('edu_timeline', []);
        $sharedStepImgs = is_array($edu_timeline_full['shared_steps_img'] ?? null)
            ? $edu_timeline_full['shared_steps_img']
            : (is_array($edu_timeline_full['shared_items_img'] ?? null)
                ? $edu_timeline_full['shared_items_img']
                : (is_array($edu_timeline_raw['shared_steps_img'] ?? null) ? $edu_timeline_raw['shared_steps_img'] : []));

        $rawSteps = is_array($edu_timeline_raw['steps'] ?? null)
            ? $edu_timeline_raw['steps']
            : (is_array($edu_timeline_raw['items'] ?? null) ? $edu_timeline_raw['items'] : []);

        $timeline_steps = [];
        foreach (array_values($rawSteps) as $idx => $step) {
            if (!is_array($step)) {
                continue;
            }
            if (empty($step['icon']) && isset($sharedStepImgs[$idx]) && is_string($sharedStepImgs[$idx]) && $sharedStepImgs[$idx] !== '') {
                $step['icon'] = $sharedStepImgs[$idx];
            }
            $timeline_steps[] = $step;
        }

        usort($timeline_steps, static function (mixed $a, mixed $b): int {
            $orderA = is_array($a) ? (int)($a['order'] ?? 0) : 0;
            $orderB = is_array($b) ? (int)($b['order'] ?? 0) : 0;
            return $orderA <=> $orderB;
        });

        $edu_timeline = [
            'title' => (isset($edu_timeline_raw['title']) && trim((string)$edu_timeline_raw['title']) !== '')
                ? (string)$edu_timeline_raw['title']
                : $fallbackLabels['timeline_title'],
            'desc'  => (string)($edu_timeline_raw['desc'] ?? ''),
            'steps' => $timeline_steps,
            'items' => $timeline_steps,
        ];

        // 4. قسم خدمات التعليم (Edu Services) مع الحفاظ على shared_items_img عند توفرها
        $edu_services_full = $getRawDecoded('edu_services');
        $edu_services_raw  = $getLangData('edu_services', []);
        $services_items    = is_array($edu_services_raw['items'] ?? null) ? array_values($edu_services_raw['items']) : [];
        $shared_items_img  = is_array($edu_services_full['shared_items_img'] ?? null)
            ? $edu_services_full['shared_items_img']
            : (is_array($edu_services_raw['shared_items_img'] ?? null) ? $edu_services_raw['shared_items_img'] : []);

        foreach ($services_items as $idx => &$sItem) {
            if (is_array($sItem) && empty($sItem['img']) && isset($shared_items_img[$idx]) && is_string($shared_items_img[$idx]) && $shared_items_img[$idx] !== '') {
                $sItem['img'] = $shared_items_img[$idx];
            }
        }
        unset($sItem);

        $resolvedSrvTitle = (string)($edu_services_raw['title'] ?? ($edu_services_raw['section_title'] ?? ''));
        if (trim($resolvedSrvTitle) === '') {
            $resolvedSrvTitle = $fallbackLabels['services_title'];
        }

        $resolvedSrvDesc = (string)($edu_services_raw['desc'] ?? ($edu_services_raw['section_subtitle'] ?? ''));

        $edu_services = [
            'title'            => $resolvedSrvTitle,
            'section_title'    => $resolvedSrvTitle,
            'desc'             => $resolvedSrvDesc,
            'section_subtitle' => $resolvedSrvDesc,
            'items'            => $services_items,
            'shared_items_img' => $shared_items_img,
        ];

        return [
            'edu_hero'             => $edu_hero,
            'edu_why'              => $edu_why,
            'edu_why_section'      => $edu_why,
            'edu_why_title'        => $edu_why['title'],
            'edu_why_desc'         => $edu_why['desc'],
            'edu_why_items'        => $edu_why['items'],
            'edu_timeline'         => $edu_timeline,
            'edu_timeline_section' => $edu_timeline,
            'edu_timeline_title'   => $edu_timeline['title'],
            'edu_timeline_desc'    => $edu_timeline['desc'],
            'edu_timeline_steps'   => $edu_timeline['steps'],
            'edu_services'         => $edu_services,
            'edu_services_section' => $edu_services,
            'edu_services_title'   => $edu_services['title'],
            'edu_services_desc'    => $edu_services['desc'],
            'edu_services_items'   => $edu_services['items'],
        ];
    }
}
