<?php
declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\ImageUploader;
use PDO;
use Throwable;

class GuideBlog1SettingsService
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];
    private const ALLOWED_POSITIONS = [
        'center center',
        'top center',
        'bottom center',
        'left center',
        'right center',
        'top left',
        'top right',
    ];

    private string $rootPath;
    private ImageUploader $imageUploader;
    private array $filesToDelete = [];

    public function __construct(string $rootPath, ImageUploader $imageUploader)
    {
        $resolvedRoot = realpath($rootPath);
        $this->rootPath = $resolvedRoot !== false ? $resolvedRoot : rtrim($rootPath, '/\\');
        $this->imageUploader = $imageUploader;
    }

    public function handleAction(string $action, PDO $pdo, array $currentSettings): bool
    {
        $isBlog1 = str_starts_with($action, 'update_guide_blog1_');
        $isBlog2 = str_starts_with($action, 'update_guide_blog2_');
        $isBlog3 = str_starts_with($action, 'update_guide_blog3_');

        if (!$isBlog1 && !$isBlog2 && !$isBlog3) {
            return false;
        }

        if (!$this->isAuthorizedAdmin()) {
            return false;
        }

        $this->filesToDelete = [];
        $pageKey = $isBlog1 ? 'guide_blog1' : ($isBlog2 ? 'guide_blog2' : 'guide_blog3');
        $prefix = $isBlog1 ? 'update_guide_blog1_' : ($isBlog2 ? 'update_guide_blog2_' : 'update_guide_blog3_');
        $section = substr($action, strlen($prefix));
        $targetLang = $this->resolveTargetLang(['targetLang', 'page_lang', 'lang']);

        try {
            $allLangs = $this->fetchPageData($pdo, $pageKey, $currentSettings);
            foreach (self::SUPPORTED_LANGS as $langCode) {
                if (!isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                    $allLangs[$langCode] = [];
                }
            }

            $pageData = $allLangs[$targetLang];

            $unifiedHeroImg = null;
            $unifiedHeroPos = null;

            $sharedWhyImgs = is_array($allLangs['shared_why_img'] ?? null)
                ? $allLangs['shared_why_img']
                : [];

            $sharedStepImgs = is_array($allLangs['shared_steps_img'] ?? null)
                ? $allLangs['shared_steps_img']
                : [];

            switch ($section) {
                case 'breadcrumb':
                    $pageData['page_breadcrumb'] = trim((string)($_POST['page_breadcrumb'] ?? ($pageData['page_breadcrumb'] ?? '')));
                    $pageData['page_breadcrumb_url'] = $this->sanitizeLinkUrl((string)($_POST['page_breadcrumb_url'] ?? ($pageData['page_breadcrumb_url'] ?? '#')));
                    $allLangs[$targetLang] = $pageData;
                    break;

                case 'hero':
                    $dbOldImg = $this->extractExistingHeroImg($allLangs, $targetLang, 'assets/img/home/image(0).jpg');
                    $submittedOldImg = $this->normalizeUploadPath((string)($_POST['old_guide_hero_img'] ?? ($_POST['old_hero_img'] ?? $dbOldImg)));
                    $heroImg = $this->handleImageField('guide_hero_img', $submittedOldImg, $dbOldImg);
                    if ($heroImg === '') {
                        $heroImg = 'assets/img/home/image(0).jpg';
                    }

                    $postedPos = trim((string)($_POST['hero_position'] ?? ($allLangs['shared_hero_position'] ?? ($pageData['hero_position'] ?? 'center center'))));
                    if (!in_array($postedPos, self::ALLOWED_POSITIONS, true)) {
                        $postedPos = 'center center';
                    }

                    $pageData['hero_img'] = $heroImg;
                    $pageData['hero_position'] = $postedPos;
                    $allLangs[$targetLang] = $pageData;

                    $unifiedHeroImg = $heroImg;
                    $unifiedHeroPos = $postedPos;
                    $this->syncPageHeroAcrossLangs($allLangs, $unifiedHeroImg, $unifiedHeroPos);
                    $this->queueOrphanedPageHeroForDeletion($allLangs);
                    break;

                case 'main':
                    $pageData['main_title'] = trim((string)($_POST['main_title'] ?? ($pageData['main_title'] ?? '')));
                    $pageData['main_desc'] = trim((string)($_POST['main_desc'] ?? ($pageData['main_desc'] ?? '')));
                    $allLangs[$targetLang] = $pageData;
                    break;

                case 'notes':
                    $notesTitle = trim((string)($_POST['notes_title'] ?? ($_POST['services_advice_title'] ?? ($pageData['notes_title'] ?? ($pageData['services_advice_title'] ?? '')))));
                    $pageData['notes_title'] = $notesTitle;
                    $pageData['services_advice_title'] = $notesTitle;

                    $notesInput = is_array($_POST['notes'] ?? null)
                        ? $_POST['notes']
                        : (is_array($_POST['services_advice_points'] ?? null) ? $_POST['services_advice_points'] : []);
                    $sanitizedNotes = [];

                    foreach ($notesInput as $note) {
                        if (is_string($note)) {
                            $trimmed = trim($note);
                            if ($trimmed !== '') {
                                $sanitizedNotes[] = ['title' => $trimmed, 'text' => ''];
                            }
                            continue;
                        }
                        if (!is_array($note)) {
                            continue;
                        }
                        $titleVal = trim((string)($note['title'] ?? ''));
                        $textVal = trim((string)($note['text'] ?? ($note['desc'] ?? '')));
                        $subItems = [];

                        if (!empty($note['sub_items']) && is_array($note['sub_items'])) {
                            $subItems = array_values(array_filter(
                                array_map(static fn($sub): string => trim((string)$sub), $note['sub_items']),
                                static fn(string $val): bool => $val !== ''
                            ));
                        }

                        if ($titleVal !== '' || $textVal !== '' || !empty($subItems)) {
                            $entry = [
                                'title' => $titleVal,
                                'text'  => $textVal,
                            ];
                            if (!empty($subItems)) {
                                $entry['sub_items'] = $subItems;
                            }
                            $sanitizedNotes[] = $entry;
                        }
                    }

                    $pageData['notes_items'] = $sanitizedNotes;
                    $pageData['services_advice_points'] = $sanitizedNotes;
                    $allLangs[$targetLang] = $pageData;
                    break;

                case 'services':
                    $servicesTitle = trim((string)($_POST['services_advice_title'] ?? ($_POST['notes_title'] ?? ($pageData['services_advice_title'] ?? ($pageData['notes_title'] ?? '')))));
                    $pageData['services_advice_title'] = $servicesTitle;
                    $pageData['notes_title'] = $servicesTitle;

                    $servicesInput = is_array($_POST['services_advice_points'] ?? null)
                        ? $_POST['services_advice_points']
                        : (is_array($_POST['notes'] ?? null) ? $_POST['notes'] : []);
                    $sanitizedServices = [];

                    foreach ($servicesInput as $point) {
                        if (is_string($point)) {
                            $trimmed = trim($point);
                            if ($trimmed !== '') {
                                $sanitizedServices[] = ['title' => $trimmed, 'text' => ''];
                            }
                            continue;
                        }
                        if (!is_array($point)) {
                            continue;
                        }
                        $titleVal = trim((string)($point['title'] ?? ''));
                        $textVal = trim((string)($point['text'] ?? ($point['desc'] ?? '')));
                        if ($titleVal !== '' || $textVal !== '') {
                            $sanitizedServices[] = [
                                'title' => $titleVal,
                                'text'  => $textVal,
                            ];
                        }
                    }

                    $pageData['services_advice_points'] = $sanitizedServices;
                    $pageData['notes_items'] = $sanitizedServices;
                    $allLangs[$targetLang] = $pageData;
                    break;

                case 'why':
                    $pageData['why_title'] = trim((string)($_POST['why_title'] ?? ($pageData['why_title'] ?? '')));
                    $pageData['why_desc'] = trim((string)($_POST['why_desc'] ?? ($pageData['why_desc'] ?? '')));

                    $whyCardsInput = is_array($_POST['why_cards'] ?? null) ? array_values($_POST['why_cards']) : [];
                    $existingCards = is_array($pageData['why_cards'] ?? null) ? array_values($pageData['why_cards']) : [];
                    $sanitizedCards = [];
                    $updatedSharedWhyImgs = [];

                    foreach ($whyCardsInput as $index => $card) {
                        if (!is_array($card)) {
                            continue;
                        }
                        $dbCardImg = $this->normalizeUploadPath((string)(
                            $existingCards[$index]['img']
                            ?? ($sharedWhyImgs[$index] ?? 'assets/img/education/edu-services1.png')
                        ));
                        $submittedOldImg = $this->normalizeUploadPath((string)($card['old_img'] ?? ($card['img'] ?? $dbCardImg)));
                        $cardImg = $this->handleImageField('why_img_' . $index, $submittedOldImg, $dbCardImg);
                        if ($cardImg === '') {
                            $cardImg = 'assets/img/education/edu-services1.png';
                        }

                        $updatedSharedWhyImgs[$index] = $cardImg;

                        $cardItem = [
                            'title' => trim((string)($card['title'] ?? '')),
                            'text'  => trim((string)($card['text'] ?? '')),
                            'img'   => $cardImg,
                        ];
                        if (isset($card['url']) && trim((string)$card['url']) !== '') {
                            $cardItem['url'] = $this->sanitizeLinkUrl((string)$card['url']);
                        }
                        $sanitizedCards[] = $cardItem;
                    }

                    $pageData['why_cards'] = $sanitizedCards;
                    $allLangs[$targetLang] = $pageData;
                    $allLangs['shared_why_img'] = $updatedSharedWhyImgs;

                    $this->syncSharedWhyImagesAcrossLangs($allLangs, $updatedSharedWhyImgs, $targetLang);
                    $this->filterRetainedFilesFromDeletion($allLangs);
                    break;

                case 'timeline':
                    $pageData['timeline_title'] = trim((string)($_POST['timeline_title'] ?? ($pageData['timeline_title'] ?? '')));
                    $pageData['timeline_desc'] = trim((string)($_POST['timeline_desc'] ?? ($pageData['timeline_desc'] ?? '')));

                    $stepsInput = is_array($_POST['timeline'] ?? null) ? array_values($_POST['timeline']) : [];
                    $existingSteps = is_array($pageData['timeline_steps'] ?? null) ? array_values($pageData['timeline_steps']) : [];
                    $sanitizedSteps = [];
                    $updatedSharedStepImgs = [];

                    foreach ($stepsInput as $index => $step) {
                        if (!is_array($step)) {
                            continue;
                        }
                        $stepNum = (int)$index + 1;
                        $defaultIcon = 'assets/img/vector/Grouptime' . $stepNum . '.png';
                        $dbStepIcon = $this->normalizeUploadPath((string)(
                            $existingSteps[$index]['icon']
                            ?? ($sharedStepImgs[$index] ?? $defaultIcon)
                        ));
                        $submittedOldIcon = $this->normalizeUploadPath((string)($step['old_icon'] ?? ($step['icon'] ?? $dbStepIcon)));
                        $stepIcon = $this->handleImageField('timeline_icon_' . $index, $submittedOldIcon, $dbStepIcon);
                        if ($stepIcon === '') {
                            $stepIcon = $defaultIcon;
                        }

                        $updatedSharedStepImgs[$index] = $stepIcon;

                        $dotClass = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($step['dot_class'] ?? ($existingSteps[$index]['dot_class'] ?? 'bg-blue')));
                        $stepItem = [
                            'title'     => trim((string)($step['title'] ?? '')),
                            'subtitle'  => trim((string)($step['subtitle'] ?? '')),
                            'desc'      => trim((string)($step['desc'] ?? '')),
                            'icon'      => $stepIcon,
                            'dot_class' => $dotClass !== '' ? $dotClass : 'bg-blue',
                        ];

                        $numImg = $this->normalizeUploadPath((string)($step['num_img'] ?? ($existingSteps[$index]['num_img'] ?? ('assets/img/vector/Group' . $stepNum . '.png'))));
                        if ($numImg !== '') {
                            $stepItem['num_img'] = $numImg;
                        }

                        $sanitizedSteps[] = $stepItem;
                    }

                    $pageData['timeline_steps'] = $sanitizedSteps;
                    $allLangs[$targetLang] = $pageData;
                    $allLangs['shared_steps_img'] = $updatedSharedStepImgs;

                    $this->syncSharedStepImagesAcrossLangs($allLangs, $updatedSharedStepImgs, $targetLang);
                    $this->filterRetainedFilesFromDeletion($allLangs);
                    break;

                default:
                    return false;
            }

            $this->savePageData($pdo, $pageKey, $allLangs);
            $this->flushDeletedFiles();

            return true;
        } catch (Throwable $e) {
            error_log('GuideBlog1SettingsService Error: ' . $e->getMessage());
            throw $e;
        }
    }

    private function syncSharedWhyImagesAcrossLangs(array &$allLangs, array $sharedWhyImgs, string $sourceLang): void
    {
        foreach (self::SUPPORTED_LANGS as $langCode) {
            if ($langCode === $sourceLang) {
                continue;
            }
            if (!isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                $allLangs[$langCode] = [];
            }
            $branchCards = is_array($allLangs[$langCode]['why_cards'] ?? null)
                ? array_values($allLangs[$langCode]['why_cards'])
                : [];

            foreach ($sharedWhyImgs as $idx => $imgPath) {
                if (!isset($branchCards[$idx]) || !is_array($branchCards[$idx])) {
                    $branchCards[$idx] = [
                        'title' => '',
                        'text'  => '',
                        'img'   => $imgPath,
                    ];
                } else {
                    $branchCards[$idx]['img'] = $imgPath;
                }
            }

            if (!empty($sharedWhyImgs) && count($branchCards) > count($sharedWhyImgs)) {
                $branchCards = array_slice($branchCards, 0, count($sharedWhyImgs));
            }

            $allLangs[$langCode]['why_cards'] = $branchCards;
        }
    }

    private function syncSharedStepImagesAcrossLangs(array &$allLangs, array $sharedStepImgs, string $sourceLang): void
    {
        foreach (self::SUPPORTED_LANGS as $langCode) {
            if ($langCode === $sourceLang) {
                continue;
            }
            if (!isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                $allLangs[$langCode] = [];
            }
            $branchSteps = is_array($allLangs[$langCode]['timeline_steps'] ?? null)
                ? array_values($allLangs[$langCode]['timeline_steps'])
                : [];

            foreach ($sharedStepImgs as $idx => $iconPath) {
                if (!isset($branchSteps[$idx]) || !is_array($branchSteps[$idx])) {
                    $stepNum = (int)$idx + 1;
                    $branchSteps[$idx] = [
                        'title'     => '',
                        'subtitle'  => '',
                        'desc'      => '',
                        'icon'      => $iconPath,
                        'dot_class' => 'bg-blue',
                        'num_img'   => 'assets/img/vector/Group' . $stepNum . '.png',
                    ];
                } else {
                    $branchSteps[$idx]['icon'] = $iconPath;
                }
            }

            if (!empty($sharedStepImgs) && count($branchSteps) > count($sharedStepImgs)) {
                $branchSteps = array_slice($branchSteps, 0, count($sharedStepImgs));
            }

            $allLangs[$langCode]['timeline_steps'] = $branchSteps;
        }
    }

    private function filterRetainedFilesFromDeletion(array $allLangs): void
    {
        $retained = [];
        $walker = static function (mixed $node) use (&$walker, &$retained): void {
            if (is_string($node)) {
                $clean = ltrim(trim($node), '/');
                if ($clean !== '') {
                    $retained[$clean] = true;
                }
                return;
            }
            if (is_array($node)) {
                foreach ($node as $v) {
                    $walker($v);
                }
            }
        };
        $walker($allLangs);

        $this->filesToDelete = array_values(array_filter(
            array_unique($this->filesToDelete),
            static fn(string $path): bool => !isset($retained[ltrim($path, '/')])
        ));
    }

    private function fetchPageData(PDO $pdo, string $pageKey, array $currentSettings): array
    {
        $stmtFetch = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmtFetch->execute(['k' => $pageKey]);
        $dbRaw = $stmtFetch->fetchColumn();

        if (is_string($dbRaw) && trim($dbRaw) !== '') {
            $decoded = json_decode($dbRaw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        $fallbackKey = $pageKey . '_page';
        $fallbackRaw = $currentSettings[$fallbackKey] ?? ($currentSettings[$pageKey] ?? null);
        if (is_string($fallbackRaw) && trim($fallbackRaw) !== '') {
            $decodedFallback = json_decode($fallbackRaw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFallback)) {
                return $decodedFallback;
            }
        } elseif (is_array($fallbackRaw)) {
            return $fallbackRaw;
        }

        return [];
    }

    private function savePageData(PDO $pdo, string $pageKey, array $data): void
    {
        $jsonVal = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = $pdo->prepare(
            'INSERT INTO pages (page_key, page_data)
             VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE page_data = :v_update'
        );
        $stmt->execute([
            'k'        => $pageKey,
            'v'        => $jsonVal,
            'v_update' => $jsonVal,
        ]);
    }

    private function handleImageField(string $fileInputKey, string $submittedOldPath, string $dbOldPath): string
    {
        $safeOld = trim($submittedOldPath !== '' ? $submittedOldPath : $dbOldPath);
        if (
            isset($_FILES[$fileInputKey]) &&
            is_array($_FILES[$fileInputKey]) &&
            (int)($_FILES[$fileInputKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
        ) {
            $tmpName = (string)($_FILES[$fileInputKey]['tmp_name'] ?? '');
            if ($tmpName !== '' && is_file($tmpName)) {
                $uploaded = trim((string)$this->imageUploader->processAndUploadFile($tmpName));
                if ($uploaded !== '') {
                    if ($dbOldPath !== '' && str_starts_with(ltrim($dbOldPath, '/'), 'assets/uploads/')) {
                        $this->filesToDelete[] = ltrim($dbOldPath, '/');
                    }
                    return str_starts_with($uploaded, 'assets/uploads/')
                        ? $uploaded
                        : 'assets/uploads/' . ltrim($uploaded, '/');
                }
            }
        }
        return $safeOld;
    }

    private function extractExistingHeroImg(array $allLangs, string $targetLang, string $defaultImg): string
    {
        foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
            if (!empty($allLangs[$rootKey]) && is_string($allLangs[$rootKey]) && trim($allLangs[$rootKey]) !== '') {
                return $this->normalizeUploadPath((string)$allLangs[$rootKey]);
            }
        }
        if (!empty($allLangs[$targetLang]['hero_img']) && is_string($allLangs[$targetLang]['hero_img'])) {
            return $this->normalizeUploadPath((string)$allLangs[$targetLang]['hero_img']);
        }
        foreach (self::SUPPORTED_LANGS as $langCode) {
            if (!empty($allLangs[$langCode]['hero_img']) && is_string($allLangs[$langCode]['hero_img'])) {
                return $this->normalizeUploadPath((string)$allLangs[$langCode]['hero_img']);
            }
        }
        return $defaultImg;
    }

    private function syncPageHeroAcrossLangs(array &$allLangs, string $heroImg, ?string $heroPos): void
    {
        $allLangs['shared_hero_img'] = $heroImg;
        $allLangs['hero_img'] = $heroImg;
        if ($heroPos !== null && $heroPos !== '') {
            $allLangs['shared_hero_position'] = $heroPos;
            $allLangs['hero_position'] = $heroPos;
        }

        foreach (self::SUPPORTED_LANGS as $langCode) {
            if (!isset($allLangs[$langCode]) || !is_array($allLangs[$langCode])) {
                $allLangs[$langCode] = [];
            }
            $allLangs[$langCode]['hero_img'] = $heroImg;
            if ($heroPos !== null && $heroPos !== '') {
                $allLangs[$langCode]['hero_position'] = $heroPos;
            }
        }
    }

    private function queueOrphanedPageHeroForDeletion(array $allLangs): void
    {
        $this->filterRetainedFilesFromDeletion($allLangs);
    }

    private function flushDeletedFiles(): void
    {
        foreach (array_unique($this->filesToDelete) as $relativePath) {
            $cleanPath = ltrim($this->normalizeUploadPath($relativePath), '/');
            if ($cleanPath !== '' && str_starts_with($cleanPath, 'assets/uploads/')) {
                $this->imageUploader->deleteOldImage(basename($cleanPath));
            }
        }
        $this->filesToDelete = [];
    }

    private function isAuthorizedAdmin(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
        $role = (string)($_SESSION['role'] ?? '');
        if (!$isLoggedIn || !in_array($role, ['admin', 'super_admin'], true)) {
            return false;
        }

        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        $requestToken = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if ($sessionToken !== '' && $requestToken !== '') {
            return hash_equals($sessionToken, $requestToken);
        }

        return false;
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

    private function normalizeUploadPath(string $path): string
    {
        $clean = trim($path);
        if ($clean === '') {
            return '';
        }
        if (preg_match('/^(https?:\/\/|javascript:|data:|vbscript:|file:)/i', $clean)) {
            return $clean;
        }
        $clean = ltrim($clean, './');
        $clean = preg_replace('/^public\//i', '', $clean) ?? $clean;
        return ltrim($clean, '/');
    }

    private function sanitizeLinkUrl(string $url): string
    {
        $clean = trim($url);
        return ($clean === '' || preg_match('/^(javascript|data|vbscript|file):/i', $clean)) ? '#' : $clean;
    }
}
