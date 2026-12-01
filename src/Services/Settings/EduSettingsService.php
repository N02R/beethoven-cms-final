<?php
declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\ImageUploader;
use PDO;
use Throwable;

class EduSettingsService
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const DEFAULT_HERO_IMG = 'assets/img/education/eduhero.png';

    /**
     * خريطة ربط مفاتيح الصفحات في جدول pages بـ slugs وعناوين الخدمات في edu_services / job_services
     */
    private const PAGE_SERVICE_SLUGS = [
        'arrival_page'             => ['arrival', 'ankunft', 'flughafen'],
        'bachelor_package_page'    => ['bachelor', 'bachelor-package'],
        'check_page'               => ['check', 'zeugnis'],
        'courses_page'             => ['courses', 'vorbereitung'],
        'coverletter_page'         => ['coverletter', 'anschreiben'],
        'cv_page'                  => ['cv', 'lebenslauf'],
        'englishlang_page'         => ['englishlang', 'english'],
        'financial_page'           => ['financial', 'finanzierung'],
        'foundation_page'          => ['foundation', 'studienkolleg'],
        'general_page'             => ['general', 'visa', 'visum'],
        'germanlang_page'          => ['germanlang', 'german'],
        'health_page'              => ['health', 'krankenversicherung'],
        'living_page'              => ['living', 'lebenshaltungskosten'],
        'medical_packages_page'    => ['medical', 'medizin'],
        'job_agreements_page'      => ['job-agreements', 'agreements'],
        'medical_specialties_page' => ['medical-specialties', 'specialties'],
        'motivation_page'          => ['motivitionletter', 'motivationletter', 'motivationsschreiben'],
        'offers_page'              => ['offers', 'angebote'],
        'pricelist_page'           => ['services-cost', 'pricelist', 'preisliste'],
        'vocational_page'          => ['vocational', 'ausbildung'],
    ];

    private string $rootPath;
    private ImageUploader $imageUploader;

    /** @var string[] قائمة الملفات القديمة المراد حذفها بعد نجاح الحفظ في قاعدة البيانات */
    private array $filesToDelete = [];

    public function __construct(string $rootPath, ImageUploader $imageUploader)
    {
        $this->rootPath = rtrim($rootPath, '/\\');
        $this->imageUploader = $imageUploader;
    }

    public function handleAction(string $action, PDO $pdo, array $currentSettings): bool
    {
        $allowedActions = [
            'update_edu_hero',
            'update_edu_why',
            'update_edu_programs',
            'update_edu_timeline',
            'update_edu_services',
        ];

        if (!in_array($action, $allowedActions, true)) {
            return false;
        }

        $this->filesToDelete = [];
        $targetLang = $this->resolveTargetLang(['targetLang', 'edu_lang', 'lang']);

        // 1. تحديث هيرو التعليم والدراسة (Edu Hero) متعدد اللغات مع توحيد shared_img
        if ($action === 'update_edu_hero') {
            $allLangs = $this->fetchSetting($pdo, 'edu_hero', $currentSettings);
            $currentLangData = is_array($allLangs[$targetLang] ?? null)
                ? $allLangs[$targetLang]
                : (is_array($allLangs['de'] ?? null) ? $allLangs['de'] : []);

            $postedHero = is_array($_POST['edu_hero'][$targetLang] ?? null)
                ? $_POST['edu_hero'][$targetLang]
                : (is_array($_POST['edu_hero'] ?? null) ? $_POST['edu_hero'] : $_POST);

            $existingSharedImg = $this->sanitizeImagePath((string)($allLangs['shared_img'] ?? ''));
            $currentLangImg = $this->sanitizeImagePath((string)($currentLangData['img'] ?? ''));
            $dbOldImg = $existingSharedImg !== ''
                ? $existingSharedImg
                : ($currentLangImg !== '' ? $currentLangImg : self::DEFAULT_HERO_IMG);

            $submittedOldImg = (string)($postedHero['old_img'] ?? ($_POST['old_edu_hero_img'] ?? $dbOldImg));
            $heroImg = $this->handleImageField(['edu_hero_img'], $submittedOldImg, $dbOldImg);
            if ($heroImg === '') {
                $heroImg = self::DEFAULT_HERO_IMG;
            }

            $allLangs['shared_img'] = $heroImg;
            $allLangs[$targetLang] = [
                'title'    => trim((string)($postedHero['title'] ?? ($postedHero['edu_hero_title'] ?? ($currentLangData['title'] ?? '')))),
                'desc'     => trim((string)($postedHero['desc'] ?? ($postedHero['edu_hero_desc'] ?? ($currentLangData['desc'] ?? '')))),
                'btn_text' => trim((string)($postedHero['btn_text'] ?? ($postedHero['edu_hero_btn_text'] ?? ($currentLangData['btn_text'] ?? '')))),
                'btn_url'  => $this->sanitizeLinkUrl((string)($postedHero['btn_url'] ?? ($postedHero['edu_hero_btn_url'] ?? ($currentLangData['btn_url'] ?? '#')))),
                'img'      => $heroImg,
            ];

            foreach (self::SUPPORTED_LANGS as $langCode) {
                if ($langCode !== $targetLang) {
                    if (!isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                        $allLangs[$langCode] = [];
                    }
                    $allLangs[$langCode]['img'] = $heroImg;
                }
            }

            $this->queueOrphanedSingleImageForDeletion($allLangs, 'img');
            $this->saveSetting($pdo, 'edu_hero', $allLangs);
        }

        // 2. تحديث لماذا الدراسة في ألمانيا (Edu Why) متعدد اللغات مع توحيد shared_items_img
        elseif ($action === 'update_edu_why') {
            $allLangs = $this->fetchSetting($pdo, 'edu_why', $currentSettings);
            $currentLangData = is_array($allLangs[$targetLang] ?? null)
                ? $allLangs[$targetLang]
                : (is_array($allLangs['de'] ?? null) ? $allLangs['de'] : []);

            $existingTitle = (string)($currentLangData['title'] ?? '');
            $existingDesc  = (string)($currentLangData['desc'] ?? '');
            $existingItems = is_array($currentLangData['items'] ?? null) ? array_values($currentLangData['items']) : [];
            $existingSharedImgs = is_array($allLangs['shared_items_img'] ?? null) ? $allLangs['shared_items_img'] : [];

            $postedWhy = is_array($_POST['edu_why'][$targetLang] ?? null)
                ? $_POST['edu_why'][$targetLang]
                : (is_array($_POST['edu_why'] ?? null) ? $_POST['edu_why'] : $_POST);

            $eduWhyTitle = trim((string)($postedWhy['title'] ?? ($postedWhy['edu_why_title'] ?? $existingTitle)));
            $eduWhyDesc  = isset($postedWhy['desc'])
                ? trim((string)$postedWhy['desc'])
                : trim((string)($postedWhy['edu_why_desc'] ?? $existingDesc));

            $rawItems = $postedWhy['items'] ?? [];
            $finalItems = [];
            $sharedItemsImg = [];

            if (is_array($rawItems)) {
                $idxCounter = 0;
                foreach ($rawItems as $rawKey => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $origKey = is_numeric($rawKey) ? (string)(int)$rawKey : (string)$idxCounter;
                    $dbOldImg = $this->sanitizeImagePath((string)(
                        $existingSharedImgs[$idxCounter]
                        ?? ($existingItems[$idxCounter]['img'] ?? '')
                    ));
                    $oldImg   = (string)($item['old_img'] ?? ($item['img'] ?? $dbOldImg));
                    $img      = $this->handleImageField([
                        'edu_why_img_' . $idxCounter,
                        'edu_why_img_' . $origKey,
                    ], $oldImg, $dbOldImg);

                    $sharedItemsImg[] = $img;
                    $finalItems[] = [
                        'title' => trim((string)($item['title'] ?? '')),
                        'desc'  => trim((string)($item['desc'] ?? '')),
                        'img'   => $img,
                    ];
                    $idxCounter++;
                }
            }

            $allLangs['shared_items_img'] = $sharedItemsImg;
            $allLangs[$targetLang] = [
                'title' => $eduWhyTitle,
                'desc'  => $eduWhyDesc,
                'items' => $finalItems,
            ];

            $this->syncSharedArrayToOtherLangs($allLangs, $targetLang, 'items', 'img', $sharedItemsImg);
            $this->queueOrphanedListImagesForDeletion($allLangs, 'items', 'img', $sharedItemsImg);
            $this->saveSetting($pdo, 'edu_why', $allLangs);
        }

        // 3. تحديث برامج الدراسة في ألمانيا (Edu Programs) متعدد اللغات مع توحيد shared_items_img
        elseif ($action === 'update_edu_programs') {
            $allLangs = $this->fetchSetting($pdo, 'edu_programs', $currentSettings);
            $currentLangData = is_array($allLangs[$targetLang] ?? null)
                ? $allLangs[$targetLang]
                : (is_array($allLangs['de'] ?? null) ? $allLangs['de'] : []);

            $existingTitle = (string)($currentLangData['title'] ?? '');
            $existingDesc  = (string)($currentLangData['desc'] ?? '');
            $existingItems = is_array($currentLangData['items'] ?? null) ? array_values($currentLangData['items']) : [];
            $existingSharedImgs = is_array($allLangs['shared_items_img'] ?? null) ? $allLangs['shared_items_img'] : [];

            $postedPrograms = is_array($_POST['edu_programs'][$targetLang] ?? null)
                ? $_POST['edu_programs'][$targetLang]
                : (is_array($_POST['edu_programs'] ?? null) ? $_POST['edu_programs'] : $_POST);

            $eduProgTitle = trim((string)($postedPrograms['title'] ?? ($postedPrograms['edu_program_title'] ?? $existingTitle)));
            $eduProgDesc  = isset($postedPrograms['desc'])
                ? trim((string)$postedPrograms['desc'])
                : trim((string)($postedPrograms['edu_program_desc'] ?? $existingDesc));

            $rawPrograms = $postedPrograms['items'] ?? ($postedPrograms['programs'] ?? []);
            $finalPrograms = [];
            $sharedItemsImg = [];

            if (is_array($rawPrograms)) {
                $idxCounter = 0;
                foreach ($rawPrograms as $rawKey => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $origKey = is_numeric($rawKey) ? (string)(int)$rawKey : (string)$idxCounter;
                    $dbOldImg = $this->sanitizeImagePath((string)(
                        $existingSharedImgs[$idxCounter]
                        ?? ($existingItems[$idxCounter]['img'] ?? '')
                    ));
                    $oldImg   = (string)($item['old_img'] ?? ($item['img'] ?? $dbOldImg));
                    $img      = $this->handleImageField([
                        'edu_prog_img_' . $idxCounter,
                        'edu_prog_img_' . $origKey,
                    ], $oldImg, $dbOldImg);

                    $isDarkVal = $item['is_dark'] ?? false;
                    $isDark = ($isDarkVal === true || $isDarkVal === '1' || $isDarkVal === 1 || $isDarkVal === 'on');

                    $sharedItemsImg[] = $img;
                    $finalPrograms[] = [
                        'title'    => trim((string)($item['title'] ?? '')),
                        'desc'     => trim((string)($item['desc'] ?? '')),
                        'btn_text' => trim((string)($item['btn_text'] ?? '')),
                        'btn_url'  => $this->sanitizeLinkUrl((string)($item['btn_url'] ?? '#')),
                        'is_dark'  => $isDark,
                        'img'      => $img,
                    ];
                    $idxCounter++;
                }
            }

            $allLangs['shared_items_img'] = $sharedItemsImg;
            $allLangs[$targetLang] = [
                'title' => $eduProgTitle,
                'desc'  => $eduProgDesc,
                'items' => $finalPrograms,
            ];

            $this->syncSharedArrayToOtherLangs($allLangs, $targetLang, 'items', 'img', $sharedItemsImg);
            $this->queueOrphanedListImagesForDeletion($allLangs, 'items', 'img', $sharedItemsImg);
            $this->saveSetting($pdo, 'edu_programs', $allLangs);
        }

        // 4. تحديث خطوات ومسار الدراسة (Edu Timeline) متعدد اللغات مع توحيد shared_steps_img
        elseif ($action === 'update_edu_timeline') {
            $allLangs = $this->fetchSetting($pdo, 'edu_timeline', $currentSettings);
            $currentLangData = is_array($allLangs[$targetLang] ?? null)
                ? $allLangs[$targetLang]
                : (is_array($allLangs['de'] ?? null) ? $allLangs['de'] : []);

            $existingTitle = (string)($currentLangData['title'] ?? '');
            $existingDesc  = (string)($currentLangData['desc'] ?? '');
            $existingItems = is_array($currentLangData['steps'] ?? null)
                ? array_values($currentLangData['steps'])
                : (is_array($currentLangData['items'] ?? null) ? array_values($currentLangData['items']) : []);
            $existingSharedImgs = is_array($allLangs['shared_steps_img'] ?? null) ? $allLangs['shared_steps_img'] : [];

            $postedTimeline = is_array($_POST['edu_timeline'][$targetLang] ?? null)
                ? $_POST['edu_timeline'][$targetLang]
                : (is_array($_POST['edu_timeline'] ?? null) ? $_POST['edu_timeline'] : $_POST);

            $eduTimelineTitle = trim((string)($postedTimeline['title'] ?? ($postedTimeline['edu_timeline_title'] ?? $existingTitle)));
            $eduTimelineDesc  = isset($postedTimeline['desc'])
                ? trim((string)$postedTimeline['desc'])
                : trim((string)($postedTimeline['edu_timeline_desc'] ?? $existingDesc));

            $rawSteps = $postedTimeline['steps'] ?? ($postedTimeline['items'] ?? []);
            $finalSteps = [];

            if (is_array($rawSteps)) {
                $idxCounter = 0;
                foreach ($rawSteps as $rawKey => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $origKey = is_numeric($rawKey) ? (string)(int)$rawKey : (string)$idxCounter;
                    $dbOldIcon = $this->sanitizeImagePath((string)(
                        $existingSharedImgs[$idxCounter]
                        ?? ($existingItems[$idxCounter]['icon'] ?? '')
                    ));
                    $oldIcon   = (string)($item['old_icon'] ?? ($item['icon'] ?? $dbOldIcon));
                    $icon      = $this->handleImageField([
                        'edu_steps_icon_' . $idxCounter,
                        'edu_steps_icon_' . $origKey,
                    ], $oldIcon, $dbOldIcon);

                    $finalSteps[] = [
                        'title'    => trim((string)($item['title'] ?? '')),
                        'subtitle' => trim((string)($item['subtitle'] ?? '')),
                        'desc'     => trim((string)($item['desc'] ?? '')),
                        'order'    => (int)($item['order'] ?? $idxCounter),
                        'icon'     => $icon,
                    ];
                    $idxCounter++;
                }

                usort($finalSteps, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);
            }

            $sharedStepsImg = [];
            foreach ($finalSteps as $stepRow) {
                $sharedStepsImg[] = (string)($stepRow['icon'] ?? '');
            }

            $allLangs['shared_steps_img'] = $sharedStepsImg;
            $allLangs[$targetLang] = [
                'title' => $eduTimelineTitle,
                'desc'  => $eduTimelineDesc,
                'steps' => $finalSteps,
            ];

            $this->syncSharedArrayToOtherLangs($allLangs, $targetLang, 'steps', 'icon', $sharedStepsImg);
            $this->queueOrphanedListImagesForDeletion($allLangs, 'steps', 'icon', $sharedStepsImg);
            $this->saveSetting($pdo, 'edu_timeline', $allLangs);
        }

        // 5. تحديث كروت الخدمات التعليمية (Edu Services) متعدد اللغات مع توحيد shared_items_img ومزامنة صفحات الخدمات الداخلية
        elseif ($action === 'update_edu_services') {
            $allLangs = $this->fetchSetting($pdo, 'edu_services', $currentSettings);
            $currentLangData = is_array($allLangs[$targetLang] ?? null)
                ? $allLangs[$targetLang]
                : (is_array($allLangs['de'] ?? null) ? $allLangs['de'] : []);

            $existingTitle = (string)($currentLangData['title'] ?? ($currentLangData['section_title'] ?? ''));
            $existingDesc  = (string)($currentLangData['desc'] ?? ($currentLangData['section_subtitle'] ?? ''));
            $existingItems = is_array($currentLangData['items'] ?? null) ? array_values($currentLangData['items']) : [];
            $existingSharedImgs = is_array($allLangs['shared_items_img'] ?? null) ? $allLangs['shared_items_img'] : [];

            $postedServices = is_array($_POST['edu_services'][$targetLang] ?? null)
                ? $_POST['edu_services'][$targetLang]
                : (is_array($_POST['edu_services'] ?? null) ? $_POST['edu_services'] : $_POST);

            $eduServicesTitle = trim((string)($postedServices['title'] ?? ($postedServices['section_title'] ?? ($postedServices['edu_services_title'] ?? $existingTitle))));
            $eduServicesDesc  = isset($postedServices['desc'])
                ? trim((string)$postedServices['desc'])
                : (isset($postedServices['section_subtitle'])
                    ? trim((string)$postedServices['section_subtitle'])
                    : trim((string)($postedServices['edu_services_desc'] ?? $existingDesc)));

            $rawItems = $postedServices['items'] ?? [];
            $finalItems = [];
            $sharedItemsImg = [];

            if (is_array($rawItems)) {
                $idxCounter = 0;
                foreach ($rawItems as $rawKey => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $origKey = is_numeric($rawKey) ? (string)(int)$rawKey : (string)$idxCounter;
                    $cleanUrl = $this->sanitizeLinkUrl((string)($item['url'] ?? '#'));

                    // البحث عن الصورة السابقة المطابقة للرابط إن تغيّر الترتيب
                    $matchedExistingImg = '';
                    if ($cleanUrl !== '' && $cleanUrl !== '#') {
                        foreach ($existingItems as $eIdx => $eItem) {
                            if (is_array($eItem) && trim((string)($eItem['url'] ?? '')) === $cleanUrl) {
                                $matchedExistingImg = $this->sanitizeImagePath((string)(
                                    $existingSharedImgs[$eIdx] ?? ($eItem['img'] ?? '')
                                ));
                                break;
                            }
                        }
                    }

                    $dbOldImg = $matchedExistingImg !== ''
                        ? $matchedExistingImg
                        : $this->sanitizeImagePath((string)(
                            $existingSharedImgs[$idxCounter]
                            ?? ($existingItems[$idxCounter]['img'] ?? '')
                        ));

                    $oldImg = (string)($item['old_img'] ?? ($item['img'] ?? $dbOldImg));
                    $img    = $this->handleImageField([
                        'edu_service_img_' . $idxCounter,
                        'edu_service_img_' . $origKey,
                        'edu_srv_img_' . $idxCounter,
                        'edu_srv_img_' . $origKey,
                    ], $oldImg, $dbOldImg);

                    $sharedItemsImg[] = $img;
                    $finalItems[] = [
                        'title' => trim((string)($item['title'] ?? '')),
                        'url'   => $cleanUrl,
                        'img'   => $img,
                    ];
                    $idxCounter++;
                }
            }

            $allLangs['shared_items_img'] = $sharedItemsImg;
            $allLangs[$targetLang] = [
                'title'            => $eduServicesTitle,
                'desc'             => $eduServicesDesc,
                'section_title'    => $eduServicesTitle,
                'section_subtitle' => $eduServicesDesc,
                'items'            => $finalItems,
            ];

            $this->syncSharedArrayToOtherLangs($allLangs, $targetLang, 'items', 'img', $sharedItemsImg);
            $this->saveSetting($pdo, 'edu_services', $allLangs);
            $this->syncServiceHeroImageInPages($pdo, $finalItems, $sharedItemsImg);
            $this->queueOrphanedListImagesForDeletion($allLangs, 'items', 'img', $sharedItemsImg);
        }

        $this->flushDeletedFiles();

        return true;
    }

    /**
     * مزامنة صور البطاقات مع حقل hero_img في جدول pages للصفحات الداخلية المرتبطة
     */
    private function syncServiceHeroImageInPages(PDO $pdo, array $finalItems, array $sharedItemsImg): void
    {
        foreach ($finalItems as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $imgPath = $this->sanitizeImagePath((string)($sharedItemsImg[$idx] ?? ($item['img'] ?? '')));
            if ($imgPath === '') {
                continue;
            }

            $urlPath = strtolower(trim((string)($item['url'] ?? '')));
            if ($urlPath === '' || $urlPath === '#') {
                continue;
            }

            foreach (self::PAGE_SERVICE_SLUGS as $pageKey => $slugs) {
                $matched = false;
                foreach ($slugs as $slug) {
                    $needle = strtolower(trim((string)$slug));
                    if ($needle !== '' && (str_ends_with($urlPath, '/' . $needle) || $urlPath === $needle || str_contains($urlPath, $needle))) {
                        $matched = true;
                        break;
                    }
                }

                if ($matched) {
                    $this->updatePageHeroAcrossLangs($pdo, $pageKey, $imgPath);
                }
            }
        }
    }

    private function updatePageHeroAcrossLangs(PDO $pdo, string $pageKey, string $newHeroImg): void
    {
        try {
            $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
            $stmt->execute(['k' => $pageKey]);
            $raw = $stmt->fetchColumn();
            if (!is_string($raw) || $raw === '') {
                return;
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return;
            }

            $changed = false;
            foreach (self::SUPPORTED_LANGS as $langCode) {
                if (isset($decoded[$langCode]) && is_array($decoded[$langCode])) {
                    if (($decoded[$langCode]['hero_img'] ?? '') !== $newHeroImg) {
                        $decoded[$langCode]['hero_img'] = $newHeroImg;
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $jsonVal = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $upd = $pdo->prepare('UPDATE pages SET page_data = :v WHERE page_key = :k');
                $upd->execute(['v' => $jsonVal, 'k' => $pageKey]);
            }
        } catch (Throwable $e) {
            error_log('EduSettingsService Page Hero Sync Error (' . $pageKey . '): ' . $e->getMessage());
        }
    }

    private function syncSharedArrayToOtherLangs(
        array &$allLangs,
        string $targetLang,
        string $listKey,
        string $imgField,
        array $sharedImgs
    ): void {
        foreach (self::SUPPORTED_LANGS as $langCode) {
            if ($langCode === $targetLang || !isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                continue;
            }
            if (!isset($allLangs[$langCode][$listKey]) || !is_array($allLangs[$langCode][$listKey])) {
                continue;
            }
            foreach ($allLangs[$langCode][$listKey] as $idx => &$row) {
                if (!is_array($row)) {
                    continue;
                }
                if (array_key_exists($idx, $sharedImgs) && $sharedImgs[$idx] !== '') {
                    $row[$imgField] = $sharedImgs[$idx];
                }
            }
            unset($row);
        }
    }

    private function queueOrphanedSingleImageForDeletion(array $allLangs, string $imgField): void
    {
        $retained = [];
        $sharedVal = ltrim((string)($allLangs['shared_img'] ?? ''), '/');
        if ($sharedVal !== '') {
            $retained[$sharedVal] = true;
        }
        foreach (self::SUPPORTED_LANGS as $langCode) {
            $val = ltrim((string)($allLangs[$langCode][$imgField] ?? ''), '/');
            if ($val !== '') {
                $retained[$val] = true;
            }
        }

        $this->filesToDelete = array_values(array_filter(
            array_unique($this->filesToDelete),
            static fn(string $path): bool => !isset($retained[ltrim($path, '/')])
        ));
    }

    private function queueOrphanedListImagesForDeletion(
        array $allLangs,
        string $listKey,
        string $imgField,
        array $sharedImgs
    ): void {
        $retained = [];
        foreach ($sharedImgs as $imgPath) {
            $clean = ltrim((string)$imgPath, '/');
            if ($clean !== '') {
                $retained[$clean] = true;
            }
        }

        foreach (self::SUPPORTED_LANGS as $langCode) {
            $list = $allLangs[$langCode][$listKey] ?? [];
            if (!is_array($list)) {
                continue;
            }
            foreach ($list as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $clean = ltrim((string)($row[$imgField] ?? ''), '/');
                if ($clean !== '') {
                    $retained[$clean] = true;
                }
            }
        }

        $this->filesToDelete = array_values(array_filter(
            array_unique($this->filesToDelete),
            static fn(string $path): bool => !isset($retained[ltrim($path, '/')])
        ));
    }

    private function resolveTargetLang(array $postKeys): string
    {
        foreach ($postKeys as $key) {
            if (!empty($_POST[$key]) && is_string($_POST[$key])) {
                $candidate = strtolower(trim($_POST[$key]));
                if (in_array($candidate, self::SUPPORTED_LANGS, true)) {
                    return $candidate;
                }
            }
        }

        $sessionLang = strtolower(trim((string)($_SESSION['site_lang'] ?? 'de')));
        return in_array($sessionLang, self::SUPPORTED_LANGS, true) ? $sessionLang : 'de';
    }

    private function fetchSetting(PDO $pdo, string $key, array $currentSettings): array
    {
        $stmtFetch = $pdo->prepare('SELECT setting_value FROM global_settings WHERE setting_key = :k LIMIT 1');
        $stmtFetch->execute(['k' => $key]);
        $dbRaw = $stmtFetch->fetchColumn();

        if (!is_string($dbRaw) || $dbRaw === '') {
            $stmtFallback = $pdo->prepare('SELECT setting_value FROM global_settings WHERE LOWER(setting_key) = LOWER(:k) LIMIT 1');
            $stmtFallback->execute(['k' => $key]);
            $dbRaw = $stmtFallback->fetchColumn();
        }

        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if (isset($currentSettings[$key])) {
            if (is_array($currentSettings[$key])) {
                return $currentSettings[$key];
            }
            if (is_string($currentSettings[$key])) {
                $decoded = json_decode($currentSettings[$key], true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    private function saveSetting(PDO $pdo, string $key, array $data): void
    {
        $jsonVal = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = $pdo->prepare(
            'INSERT INTO global_settings (setting_key, setting_value)
             VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = :v_update'
        );
        $stmt->execute([
            'k'        => $key,
            'v'        => $jsonVal,
            'v_update' => $jsonVal,
        ]);
    }

    /**
     * @param string[] $fileInputKeys
     */
    private function handleImageField(array $fileInputKeys, string $submittedOldPath, string $dbOldPath): string
    {
        $safeOld = $this->sanitizeImagePath($submittedOldPath !== '' ? $submittedOldPath : $dbOldPath);

        foreach ($fileInputKeys as $fileInputKey) {
            if (
                isset($_FILES[$fileInputKey])
                && is_array($_FILES[$fileInputKey])
                && ($_FILES[$fileInputKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                && !empty($_FILES[$fileInputKey]['tmp_name'])
            ) {
                $filename = $this->imageUploader->processAndUploadFile((string)$_FILES[$fileInputKey]['tmp_name']);
                if ($dbOldPath !== '' && str_starts_with(ltrim($dbOldPath, '/'), 'assets/uploads/')) {
                    $this->filesToDelete[] = ltrim($dbOldPath, '/');
                }
                return 'assets/uploads/' . $filename;
            }
        }

        return $safeOld;
    }

    private function sanitizeImagePath(string $path): string
    {
        $clean = trim($path);
        if ($clean === '' || str_contains($clean, '..') || preg_match('/^(javascript|data|vbscript|file):/i', $clean)) {
            return '';
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return filter_var($clean, FILTER_VALIDATE_URL) ? $clean : '';
        }

        return ltrim($clean, '/');
    }

    private function sanitizeLinkUrl(string $url): string
    {
        $clean = trim($url);
        if ($clean === '' || $clean === '#') {
            return '#';
        }

        if (preg_match('/^(javascript|data|vbscript|file):/i', $clean)) {
            return '#';
        }

        return $clean;
    }

    private function flushDeletedFiles(): void
    {
        foreach (array_unique($this->filesToDelete) as $relativePath) {
            if (!str_starts_with($relativePath, 'assets/uploads/')) {
                continue;
            }
            $this->imageUploader->deleteOldImage(basename($relativePath));
        }
        $this->filesToDelete = [];
    }
}
