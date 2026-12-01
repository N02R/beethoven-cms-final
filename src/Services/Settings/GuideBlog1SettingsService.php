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

        $settingKey = $isBlog1 ? 'guide_blog1_page' : ($isBlog2 ? 'guide_blog2_page' : 'guide_blog3_page');
        $prefix = $isBlog1 ? 'update_guide_blog1_' : ($isBlog2 ? 'update_guide_blog2_' : 'update_guide_blog3_');
        $section = substr($action, strlen($prefix));

        $targetLang = $this->resolveTargetLang();
        $rawGuideData = $this->decodeSettingsJson($currentSettings[$settingKey] ?? null);
        $normalizedRoot = $this->normalizeMultilingualRoot($rawGuideData);
        $langData = is_array($normalizedRoot[$targetLang] ?? null) ? $normalizedRoot[$targetLang] : [];

        $sharedHeroImg = trim((string)($normalizedRoot['shared_hero_img'] ?? ($normalizedRoot['hero_img'] ?? ($langData['hero_img'] ?? ''))));
        $sharedHeroPos = trim((string)($normalizedRoot['shared_hero_position'] ?? ($normalizedRoot['hero_position'] ?? ($langData['hero_position'] ?? 'center center'))));
        if (!in_array($sharedHeroPos, self::ALLOWED_POSITIONS, true)) {
            $sharedHeroPos = 'center center';
        }

        $sharedWhyImgs = is_array($normalizedRoot['shared_why_img'] ?? null)
            ? $normalizedRoot['shared_why_img']
            : [];

        switch ($section) {
            case 'breadcrumb':
                $langData['page_breadcrumb'] = trim((string)($_POST['page_breadcrumb'] ?? ''));
                $langData['page_breadcrumb_url'] = $this->sanitizeUrl((string)($_POST['page_breadcrumb_url'] ?? '#'));
                break;

            case 'hero':
                $oldHero = $this->normalizeUploadPath((string)($_POST['old_guide_hero_img'] ?? $sharedHeroImg));
                $heroImg = $oldHero;

                if (isset($_FILES['guide_hero_img']) && (int)($_FILES['guide_hero_img']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $uploadedPath = $this->uploadImageFile((string)($_FILES['guide_hero_img']['tmp_name'] ?? ''));
                    if ($uploadedPath !== '') {
                        if ($oldHero !== '' && $oldHero !== $uploadedPath) {
                            $this->deleteOldImageFile($oldHero);
                        }
                        $heroImg = $uploadedPath;
                    }
                }

                $postedPos = trim((string)($_POST['hero_position'] ?? $sharedHeroPos));
                if (in_array($postedPos, self::ALLOWED_POSITIONS, true)) {
                    $sharedHeroPos = $postedPos;
                }

                $sharedHeroImg = $heroImg;
                $langData['hero_img'] = $heroImg;
                $langData['hero_position'] = $sharedHeroPos;
                $normalizedRoot['shared_hero_img'] = $sharedHeroImg;
                $normalizedRoot['shared_hero_position'] = $sharedHeroPos;
                $normalizedRoot['hero_img'] = $sharedHeroImg;
                $normalizedRoot['hero_position'] = $sharedHeroPos;
                break;

            case 'main':
                $langData['main_title'] = trim((string)($_POST['main_title'] ?? ''));
                $langData['main_desc'] = trim((string)($_POST['main_desc'] ?? ''));
                break;

            case 'notes':
                $langData['notes_title'] = trim((string)($_POST['notes_title'] ?? ''));
                $notesInput = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
                $sanitizedNotes = [];
                foreach ($notesInput as $note) {
                    if (!is_array($note)) {
                        continue;
                    }
                    $entry = [
                        'title' => trim((string)($note['title'] ?? '')),
                        'text'  => trim((string)($note['text'] ?? '')),
                    ];
                    if (!empty($note['sub_items']) && is_array($note['sub_items'])) {
                        $entry['sub_items'] = array_values(array_map(
                            static fn($sub): string => trim((string)$sub),
                            $note['sub_items']
                        ));
                    }
                    $sanitizedNotes[] = $entry;
                }
                $langData['notes_items'] = $sanitizedNotes;
                break;

            case 'services':
                $langData['services_advice_title'] = trim((string)($_POST['services_advice_title'] ?? ''));
                $servicesInput = is_array($_POST['services_advice_points'] ?? null) ? $_POST['services_advice_points'] : [];
                $langData['services_advice_points'] = array_values(array_map(
                    static fn($point): string => trim((string)$point),
                    $servicesInput
                ));
                break;

            case 'why':
                $langData['why_title'] = trim((string)($_POST['why_title'] ?? ''));
                $langData['why_desc'] = trim((string)($_POST['why_desc'] ?? ''));

                $whyCardsInput = is_array($_POST['why_cards'] ?? null) ? array_values($_POST['why_cards']) : [];
                $sanitizedCards = [];

                foreach ($whyCardsInput as $index => $card) {
                    if (!is_array($card)) {
                        continue;
                    }
                    $oldImg = $this->normalizeUploadPath((string)($card['old_img'] ?? ($card['img'] ?? ($sharedWhyImgs[$index] ?? ''))));
                    $cardImg = $oldImg;
                    $fileKey = 'why_img_' . $index;

                    if (isset($_FILES[$fileKey]) && (int)($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $uploadedPath = $this->uploadImageFile((string)($_FILES[$fileKey]['tmp_name'] ?? ''));
                        if ($uploadedPath !== '') {
                            if ($oldImg !== '' && $oldImg !== $uploadedPath) {
                                $this->deleteOldImageFile($oldImg);
                            }
                            $cardImg = $uploadedPath;
                        }
                    }

                    $sharedWhyImgs[$index] = $cardImg;

                    $cardItem = [
                        'title' => trim((string)($card['title'] ?? '')),
                        'text'  => trim((string)($card['text'] ?? '')),
                        'img'   => $cardImg,
                    ];
                    if (isset($card['url']) && trim((string)$card['url']) !== '') {
                        $cardItem['url'] = $this->sanitizeUrl((string)$card['url']);
                    }
                    $sanitizedCards[] = $cardItem;
                }

                $langData['why_cards'] = $sanitizedCards;
                $normalizedRoot['shared_why_img'] = array_values($sharedWhyImgs);
                break;

            case 'timeline':
                $langData['timeline_title'] = trim((string)($_POST['timeline_title'] ?? ''));
                $langData['timeline_desc'] = trim((string)($_POST['timeline_desc'] ?? ''));

                $stepsInput = is_array($_POST['timeline'] ?? null) ? array_values($_POST['timeline']) : [];
                $sanitizedSteps = [];

                foreach ($stepsInput as $index => $step) {
                    if (!is_array($step)) {
                        continue;
                    }
                    $oldIcon = $this->normalizeUploadPath((string)($step['old_icon'] ?? ($step['icon'] ?? '')));
                    $stepIcon = $oldIcon;
                    $fileKey = 'timeline_icon_' . $index;

                    if (isset($_FILES[$fileKey]) && (int)($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $uploadedPath = $this->uploadImageFile((string)($_FILES[$fileKey]['tmp_name'] ?? ''));
                        if ($uploadedPath !== '') {
                            if ($oldIcon !== '' && $oldIcon !== $uploadedPath) {
                                $this->deleteOldImageFile($oldIcon);
                            }
                            $stepIcon = $uploadedPath;
                        }
                    }

                    $dotClass = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($step['dot_class'] ?? 'bg-blue'));
                    $stepItem = [
                        'title'     => trim((string)($step['title'] ?? '')),
                        'subtitle'  => trim((string)($step['subtitle'] ?? '')),
                        'desc'      => trim((string)($step['desc'] ?? '')),
                        'icon'      => $stepIcon,
                        'dot_class' => $dotClass !== '' ? $dotClass : 'bg-blue',
                    ];
                    if (!empty($step['num_img'])) {
                        $stepItem['num_img'] = $this->normalizeUploadPath((string)$step['num_img']);
                    }
                    $sanitizedSteps[] = $stepItem;
                }

                $langData['timeline_steps'] = $sanitizedSteps;
                break;

            default:
                return false;
        }

        if ($sharedHeroImg !== '') {
            $langData['hero_img'] = $sharedHeroImg;
            $normalizedRoot['shared_hero_img'] = $sharedHeroImg;
            $normalizedRoot['hero_img'] = $sharedHeroImg;
        }
        $langData['hero_position'] = $sharedHeroPos;
        $normalizedRoot['shared_hero_position'] = $sharedHeroPos;
        $normalizedRoot['hero_position'] = $sharedHeroPos;

        $normalizedRoot[$targetLang] = $langData;

        $jsonVal = json_encode($normalizedRoot, JSON_UNESCAPED_UNICODE);
        if (!is_string($jsonVal)) {
            return false;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO global_settings (setting_key, setting_value) VALUES (:key, :v)
             ON DUPLICATE KEY UPDATE setting_value = :v_update'
        );

        return $stmt->execute([
            'key'      => $settingKey,
            'v'        => $jsonVal,
            'v_update' => $jsonVal,
        ]);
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

        return true;
    }

    private function resolveTargetLang(): string
    {
        $rawLang = strtolower(trim((string)($_POST['lang'] ?? ($_SESSION['site_lang'] ?? 'de'))));
        if (in_array($rawLang, self::SUPPORTED_LANGS, true)) {
            return $rawLang;
        }
        return 'de';
    }

    private function decodeSettingsJson(mixed $value): array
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

    private function normalizeMultilingualRoot(array $data): array
    {
        $hasLangBranch = false;
        foreach (self::SUPPORTED_LANGS as $lang) {
            if (isset($data[$lang]) && is_array($data[$lang])) {
                $hasLangBranch = true;
                break;
            }
        }

        if (!$hasLangBranch && !empty($data)) {
            $base = $data;
            $data = [];
            foreach (self::SUPPORTED_LANGS as $lang) {
                $data[$lang] = $base;
            }
        }

        foreach (self::SUPPORTED_LANGS as $lang) {
            if (!isset($data[$lang]) || !is_array($data[$lang])) {
                $data[$lang] = [];
            }
        }

        if (!isset($data['shared_why_img']) || !is_array($data['shared_why_img'])) {
            $data['shared_why_img'] = [];
        }

        return $data;
    }

    private function uploadImageFile(string $tmpName): string
    {
        if ($tmpName === '' || !is_file($tmpName)) {
            return '';
        }

        try {
            $uploaded = (string)$this->imageUploader->processAndUploadFile($tmpName);
            $uploaded = trim($uploaded);
            if ($uploaded === '') {
                return '';
            }
            if (str_starts_with($uploaded, 'assets/uploads/')) {
                return $uploaded;
            }
            return 'assets/uploads/' . ltrim($uploaded, '/');
        } catch (Throwable $e) {
            error_log('GuideBlog1SettingsService image upload failed: ' . $e->getMessage());
            return '';
        }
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

    private function sanitizeUrl(string $url): string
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

    private function deleteOldImageFile(string $imagePath): void
    {
        $cleanPath = ltrim($this->normalizeUploadPath($imagePath), '/');
        if ($cleanPath === '' || !str_starts_with($cleanPath, 'assets/uploads/')) {
            return;
        }

        $uploadsRoot = realpath($this->rootPath . '/public/assets/uploads');
        $targetFile = realpath($this->rootPath . '/public/' . $cleanPath);

        if ($uploadsRoot === false || $targetFile === false) {
            return;
        }

        $prefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (str_starts_with($targetFile, $prefix) && is_file($targetFile)) {
            @unlink($targetFile);
        }
    }
}
