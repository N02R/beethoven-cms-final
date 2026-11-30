<?php
declare(strict_types=1);

namespace App\Models;

class JobModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];

    /**
     * جلب وتجهيز بيانات أقسام صفحة التدريب والتوظيف مترجمة ومجهزة بالكامل وفق المعيار الهندسي المعتمد
     */
    public static function getJobData(?string $lang = null): array
    {
        $candidateLang = strtolower(trim((string)($lang ?? ($_SESSION['site_lang'] ?? (function_exists('get_current_lang') ? get_current_lang() : 'de')))));
        $activeLang = in_array($candidateLang, self::SUPPORTED_LANGS, true) ? $candidateLang : 'de';
        $fallbackOrder = array_values(array_unique([$activeLang, 'de', 'en', 'ar']));

        $defaultsByLang = [
            'de' => [
                'why_title'      => 'Warum Ausbildung und Arbeit in Deutschland?',
                'prog_title'     => 'Ausbildungs- und Arbeitsprogramme',
                'timeline_title' => 'Schritte zur Ausbildung und Arbeit in Deutschland',
                'services_title' => 'Arbeits- & Ausbildungsservices',
            ],
            'en' => [
                'why_title'      => 'Why Training & Employment in Germany?',
                'prog_title'     => 'Vocational Training & Employment Programs',
                'timeline_title' => 'Steps to Employment & Training in Germany',
                'services_title' => 'Employment Services',
            ],
            'ar' => [
                'why_title'      => 'لماذا التدريب والتوظيف في ألمانيا؟',
                'prog_title'     => 'برامج التدريب المهني والتوظيف',
                'timeline_title' => 'خطوات التوظيف والتدريب في ألمانيا',
                'services_title' => 'خدمات التوظيف',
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

        // 1. قسم الهيرو (Job Hero)
        $job_hero_full = $getRawDecoded('job_hero');
        $job_hero = $getLangData('job_hero', []);
        $sharedHeroImg = (string)($job_hero_full['shared_img'] ?? ($job_hero['shared_img'] ?? ''));
        if ($sharedHeroImg !== '' && empty($job_hero['img'])) {
            $job_hero['img'] = $sharedHeroImg;
        }

        // 2. قسم لماذا التدريب والتوظيف (Job Why)
        $job_why_full = $getRawDecoded('job_why');
        $job_why_raw  = $getLangData('job_why', []);
        $sharedWhyImgs = is_array($job_why_full['shared_items_img'] ?? null)
            ? $job_why_full['shared_items_img']
            : (is_array($job_why_raw['shared_items_img'] ?? null) ? $job_why_raw['shared_items_img'] : []);

        $why_items = is_array($job_why_raw['items'] ?? null) ? array_values($job_why_raw['items']) : [];
        foreach ($why_items as $idx => &$wItem) {
            if (is_array($wItem) && empty($wItem['img']) && isset($sharedWhyImgs[$idx]) && is_string($sharedWhyImgs[$idx]) && $sharedWhyImgs[$idx] !== '') {
                $wItem['img'] = $sharedWhyImgs[$idx];
            }
        }
        unset($wItem);

        $job_why = [
            'title' => (isset($job_why_raw['title']) && trim((string)$job_why_raw['title']) !== '')
                ? (string)$job_why_raw['title']
                : $fallbackLabels['why_title'],
            'desc'  => (string)($job_why_raw['desc'] ?? ''),
            'items' => $why_items,
        ];

        // 3. قسم البرامج وأنواع التدريب (Job Programs)
        $job_programs_full = $getRawDecoded('job_programs');
        $job_programs_raw  = $getLangData('job_programs', []);
        $sharedProgImgs = is_array($job_programs_full['shared_items_img'] ?? null)
            ? $job_programs_full['shared_items_img']
            : (is_array($job_programs_raw['shared_items_img'] ?? null) ? $job_programs_raw['shared_items_img'] : []);

        $program_items = is_array($job_programs_raw['items'] ?? null) ? array_values($job_programs_raw['items']) : [];
        foreach ($program_items as $idx => &$pItem) {
            if (is_array($pItem) && empty($pItem['img']) && isset($sharedProgImgs[$idx]) && is_string($sharedProgImgs[$idx]) && $sharedProgImgs[$idx] !== '') {
                $pItem['img'] = $sharedProgImgs[$idx];
            }
        }
        unset($pItem);

        $job_programs = [
            'title' => (isset($job_programs_raw['title']) && trim((string)$job_programs_raw['title']) !== '')
                ? (string)$job_programs_raw['title']
                : $fallbackLabels['prog_title'],
            'desc'  => (string)($job_programs_raw['desc'] ?? ''),
            'items' => $program_items,
        ];

        // 4. قسم خطوات التوظيف (Job Timeline)
        $job_timeline_full = $getRawDecoded('job_timeline');
        $job_timeline_raw  = $getLangData('job_timeline', []);
        $sharedStepImgs = is_array($job_timeline_full['shared_steps_img'] ?? null)
            ? $job_timeline_full['shared_steps_img']
            : (is_array($job_timeline_full['shared_items_img'] ?? null)
                ? $job_timeline_full['shared_items_img']
                : (is_array($job_timeline_raw['shared_steps_img'] ?? null) ? $job_timeline_raw['shared_steps_img'] : []));

        $rawSteps = is_array($job_timeline_raw['steps'] ?? null)
            ? $job_timeline_raw['steps']
            : (is_array($job_timeline_raw['items'] ?? null) ? $job_timeline_raw['items'] : []);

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

        $job_timeline = [
            'title' => (isset($job_timeline_raw['title']) && trim((string)$job_timeline_raw['title']) !== '')
                ? (string)$job_timeline_raw['title']
                : $fallbackLabels['timeline_title'],
            'desc'  => (string)($job_timeline_raw['desc'] ?? ''),
            'steps' => $timeline_steps,
            'items' => $timeline_steps,
        ];

        // 5. قسم خدمات التوظيف (Job Services) مع الحفاظ على shared_items_img عند توفرها
        $job_services_full = $getRawDecoded('job_services');
        $job_services_raw  = $getLangData('job_services', []);
        $services_items    = is_array($job_services_raw['items'] ?? null) ? array_values($job_services_raw['items']) : [];
        $shared_items_img  = is_array($job_services_full['shared_items_img'] ?? null)
            ? $job_services_full['shared_items_img']
            : (is_array($job_services_raw['shared_items_img'] ?? null) ? $job_services_raw['shared_items_img'] : []);

        foreach ($services_items as $idx => &$sItem) {
            if (is_array($sItem) && empty($sItem['img']) && isset($shared_items_img[$idx]) && is_string($shared_items_img[$idx]) && $shared_items_img[$idx] !== '') {
                $sItem['img'] = $shared_items_img[$idx];
            }
        }
        unset($sItem);

        $resolvedSrvTitle = (string)($job_services_raw['title'] ?? ($job_services_raw['section_title'] ?? ''));
        if (trim($resolvedSrvTitle) === '') {
            $resolvedSrvTitle = $fallbackLabels['services_title'];
        }

        $resolvedSrvDesc = (string)($job_services_raw['desc'] ?? ($job_services_raw['section_subtitle'] ?? ''));

        $job_services = [
            'title'            => $resolvedSrvTitle,
            'section_title'    => $resolvedSrvTitle,
            'desc'             => $resolvedSrvDesc,
            'section_subtitle' => $resolvedSrvDesc,
            'items'            => $services_items,
            'shared_items_img' => $shared_items_img,
        ];

        return [
            'job_hero'             => $job_hero,
            'job_why'              => $job_why,
            'job_why_section'      => $job_why,
            'job_why_title'        => $job_why['title'],
            'job_why_desc'         => $job_why['desc'],
            'job_why_items'        => $job_why['items'],
            'job_programs'         => $job_programs,
            'job_programs_section' => $job_programs,
            'job_program_title'    => $job_programs['title'],
            'job_program_desc'     => $job_programs['desc'],
            'job_program_types'    => $job_programs['items'],
            'job_timeline'         => $job_timeline,
            'job_timeline_section' => $job_timeline,
            'job_timeline_title'   => $job_timeline['title'],
            'job_timeline_desc'    => $job_timeline['desc'],
            'job_timeline_steps'   => $job_timeline['steps'],
            'job_services'         => $job_services,
            'job_services_section' => $job_services,
            'job_services_title'   => $job_services['title'],
            'job_services_desc'    => $job_services['desc'],
            'job_services_items'   => $job_services['items'],
        ];
    }
}
