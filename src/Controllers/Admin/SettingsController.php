<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Config\Database;
use App\Core\Security;
use App\Services\ImageUploader;
use App\Services\Settings\AboutSettingsService;
use App\Services\Settings\ContactSettingsService;
use App\Services\Settings\EduSettingsService;
use App\Services\Settings\FooterSettingsService;
use App\Services\Settings\GuideBlog1SettingsService;
use App\Services\Settings\HeaderSettingsService;
use App\Services\Settings\HomeSettingsService;
use App\Services\Settings\JobSettingsService;
use App\Services\Settings\PageContentSettingsService;
use InvalidArgumentException;
use JsonException;
use PDO;
use RuntimeException;
use Throwable;

class SettingsController
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];

    public function save(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->respond(405, false, 'Method not allowed.');
        }

        // التحقق من CSRF
        $headers = function_exists('getallheaders')
            ? getallheaders()
            : [];

        $headers = is_array($headers)
            ? array_change_key_case($headers, CASE_LOWER)
            : [];

        $token = (string)(
            $headers['x-csrf-token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_POST['csrf_token']
            ?? ''
        );

        if (!Security::verifyCsrfToken($token)) {
            $this->respond(
                403,
                false,
                'انتهت صلاحية جلسة الأمان (CSRF Token)، يرجى تحديث الصفحة.'
            );
        }

        try {
            $pdo = Database::getConnection();
        } catch (Throwable $e) {
            error_log(
                'Settings DB Connection Error: ' . $e->getMessage()
            );

            $this->respond(
                500,
                false,
                'تعذر الاتصال بقاعدة البيانات.'
            );
        }

        $resolvedRoot = realpath(__DIR__ . '/../../../');

        $rootPath = $resolvedRoot !== false
            ? $resolvedRoot
            : dirname(__DIR__, 3);

        $uploadDir = $rootPath . '/public/assets/uploads/';

        try {
            if (
                !is_dir($uploadDir)
                && !mkdir($uploadDir, 0775, true)
                && !is_dir($uploadDir)
            ) {
                throw new RuntimeException(
                    'Unable to create uploads directory.'
                );
            }

            $imageUploader = new ImageUploader($uploadDir);
        } catch (Throwable $e) {
            error_log(
                'Settings ImageUploader Initialization Error: '
                . $e->getMessage()
            );

            $this->respond(
                500,
                false,
                'تعذر تجهيز خدمة رفع الصور.'
            );
        }

        // الاحتفاظ باسم الصورة الجديدة لتنظيفها عند فشل الحفظ.
        $newAdImageFilename = null;

        // الصورة القديمة لا تحذف إلا بعد نجاح المعاملة.
        $oldAdImageToDelete = null;

        try {
            $action = trim((string)($_POST['action'] ?? ''));

            if ($action === '') {
                $this->respond(
                    400,
                    false,
                    'Missing action parameter.'
                );
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO global_settings
                    (setting_key, setting_value)
                 VALUES
                    (:k, :v)
                 ON DUPLICATE KEY UPDATE
                    setting_value = :v_update'
            );

            $currentSettingsStmt = $pdo->query(
                'SELECT setting_key, setting_value
                 FROM global_settings'
            );

            $currentSettings = $currentSettingsStmt->fetchAll(
                PDO::FETCH_KEY_PAIR
            ) ?: [];

            // خريطة الخدمات (Service Registry)
            $services = [
                new HeaderSettingsService($rootPath, $imageUploader),
                new PageContentSettingsService($rootPath, $imageUploader),
                new AboutSettingsService($rootPath, $imageUploader),
                new EduSettingsService($rootPath, $imageUploader),
                new JobSettingsService($rootPath, $imageUploader),
                new ContactSettingsService($rootPath, $imageUploader),
                new GuideBlog1SettingsService($rootPath, $imageUploader),
                new HomeSettingsService($rootPath, $imageUploader),
                new FooterSettingsService($rootPath, $imageUploader),
            ];

            $handled = false;

            foreach ($services as $service) {
                if (
                    $service->handleAction(
                        $action,
                        $pdo,
                        $currentSettings
                    )
                ) {
                    $handled = true;
                    break;
                }
            }

            if ($handled) {
                $pdo->commit();

                $this->respond(
                    200,
                    true,
                    'تم حفظ التغييرات وتحديث البيانات والصور بنجاح.'
                );
            }

            // معالجة الإجراءات العامة
            if ($action === 'update_languages') {
                $rawLangs = $_POST['lang'] ?? [];
                $cleanLangs = [];

                if (!is_array($rawLangs)) {
                    throw new InvalidArgumentException(
                        'Invalid language data.'
                    );
                }

                foreach ($rawLangs as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $code = strtolower(
                        trim((string)($item['code'] ?? ''))
                    );

                    $name = trim((string)($item['name'] ?? ''));

                    if (
                        !preg_match('/^[a-z]{2,5}$/', $code)
                        || $name === ''
                    ) {
                        continue;
                    }

                    $cleanLangs[] = [
                        'code' => $code,
                        'name' => $name,
                        'active' => (
                            isset($item['active'])
                            && (string)$item['active'] === '1'
                        )
                    ];
                }

                $jsonVal = json_encode(
                    $cleanLangs,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                );

                $stmt->execute([
                    'k' => 'languages',
                    'v' => $jsonVal,
                    'v_update' => $jsonVal
                ]);

            } elseif ($action === 'update_announcement') {

                $requestedLang = strtolower(
                    trim((string)(
                        $_POST['announcement_lang']
                        ?? $_SESSION['site_lang']
                        ?? 'de'
                    ))
                );

                $targetLang = in_array(
                    $requestedLang,
                    self::SUPPORTED_LANGS,
                    true
                ) ? $requestedLang : 'de';

                // قراءة الإعلانات الحالية
                $rawAnnouncementSetting =
                    $currentSettings['announcement'] ?? '';

                if ($rawAnnouncementSetting === '') {
                    $announcements = [];
                } elseif (is_string($rawAnnouncementSetting)) {
                    $announcements = json_decode(
                        $rawAnnouncementSetting,
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    if (!is_array($announcements)) {
                        throw new RuntimeException(
                            'Invalid announcement settings structure.'
                        );
                    }
                } else {
                    throw new RuntimeException(
                        'Invalid announcement settings value.'
                    );
                }

                // ترحيل البيانات القديمة غير المقسمة حسب اللغة
                if (
                    isset($announcements['status'])
                    && !isset($announcements['de'])
                    && !isset($announcements['en'])
                    && !isset($announcements['ar'])
                ) {
                    $legacyData = $announcements;
                    $announcements = [
                        $targetLang => $legacyData
                    ];
                }

                // مسار الصورة القديمة من قاعدة البيانات فقط
                $oldAdImage = (string)(
                    $announcements[$targetLang]['image_path']
                    ?? 'assets/img/default-ad.png'
                );

                $adImage = $oldAdImage;

                // معالجة رفع الصورة الجديدة
                if (isset($_FILES['ad_image'])) {
                    if (!is_array($_FILES['ad_image'])) {
                        throw new InvalidArgumentException(
                            'Invalid uploaded file data.'
                        );
                    }

                    $uploadError = (int)(
                        $_FILES['ad_image']['error']
                        ?? UPLOAD_ERR_NO_FILE
                    );

                    if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                        if ($uploadError !== UPLOAD_ERR_OK) {
                            throw new InvalidArgumentException(
                                'Image upload failed with error code: '
                                . $uploadError
                            );
                        }

                        $tmpName = (string)(
                            $_FILES['ad_image']['tmp_name'] ?? ''
                        );

                        $newAdImageFilename =
                            $imageUploader->processAndUploadFile(
                                $tmpName
                            );

                        $adImage = 'assets/uploads/'
                            . $newAdImageFilename;

                        // تسجيل الصورة القديمة للحذف بعد نجاح الحفظ.
                        if (
                            str_starts_with(
                                $oldAdImage,
                                'assets/uploads/'
                            )
                            && $oldAdImage !== $adImage
                        ) {
                            $oldAdImageToDelete = $oldAdImage;
                        }
                    }
                }

                // حالة الإعلان
                $status = in_array(
                    (string)($_POST['status'] ?? ''),
                    ['Draft', 'Published'],
                    true
                )
                    ? (string)$_POST['status']
                    : 'Draft';

                // نوع الإعلان
                $type = in_array(
                    (string)($_POST['type'] ?? ''),
                    ['text', 'image'],
                    true
                )
                    ? (string)$_POST['type']
                    : 'text';

                // ألوان الإعلان
                $bgColor = preg_match(
                    '/^#[0-9a-fA-F]{6}$/',
                    (string)($_POST['bg_color'] ?? '')
                )
                    ? (string)$_POST['bg_color']
                    : '#f1f5f9';

                $txtColor = preg_match(
                    '/^#[0-9a-fA-F]{6}$/',
                    (string)($_POST['text_color'] ?? '')
                )
                    ? (string)$_POST['text_color']
                    : '#1e293b';

                // حجم الخط
                $fontSize = max(
                    10,
                    min(48, (int)($_POST['font_size'] ?? 16))
                );

                // التحقق من التواريخ
                $startDate = $this->validateDate(
                    trim((string)($_POST['start_date'] ?? ''))
                );

                $endDate = $this->validateDate(
                    trim((string)($_POST['end_date'] ?? ''))
                );

                if (
                    $startDate !== ''
                    && $endDate !== ''
                    && $startDate > $endDate
                ) {
                    throw new InvalidArgumentException(
                        'تاريخ نهاية الإعلان يجب ألا يسبق تاريخ بدايته.'
                    );
                }

                // التحقق من رابط الإعلان
                $rawLink = trim(
                    (string)($_POST['link'] ?? '')
                );

                $safeLink = $this->validateAnnouncementLink(
                    $rawLink
                );

                // بيانات الإعلان
                $adData = [
                    'status' => $status,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'type' => $type,
                    'announcement_text' => trim(
                        (string)(
                            $_POST['announcement_text'] ?? ''
                        )
                    ),
                    'bg_color' => $bgColor,
                    'text_color' => $txtColor,
                    'font_size' => (string)$fontSize,
                    'link' => $safeLink,
                    'image_path' => $adImage
                ];

                $announcements[$targetLang] = $adData;

                $announcements['shared_start_date'] = $startDate;
                $announcements['shared_end_date'] = $endDate;

                foreach (self::SUPPORTED_LANGS as $langKey) {
                    if (
                        isset($announcements[$langKey])
                        && is_array($announcements[$langKey])
                    ) {
                        $announcements[$langKey]['start_date'] =
                            $startDate;

                        $announcements[$langKey]['end_date'] =
                            $endDate;
                    }
                }

                $jsonVal = json_encode(
                    $announcements,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                );

                $stmt->execute([
                    'k' => 'announcement',
                    'v' => $jsonVal,
                    'v_update' => $jsonVal
                ]);

            } else {
                throw new InvalidArgumentException(
                    'Unknown settings action.'
                );
            }

            // تثبيت التغييرات في قاعدة البيانات أولاً
            $pdo->commit();

            // حذف الصورة القديمة بعد نجاح الحفظ فقط
            if ($oldAdImageToDelete !== null) {
                $oldFilename = basename(
                    $oldAdImageToDelete
                );

                if (
                    $oldAdImageToDelete
                    === 'assets/uploads/' . $oldFilename
                ) {
                    $imageUploader->deleteOldImage(
                        $oldFilename
                    );
                }
            }

            $this->respond(
                200,
                true,
                'تم حفظ التغييرات وتحديث الصور بصيغة WebP بنجاح.'
            );

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                try {
                    $pdo->rollBack();
                } catch (Throwable $rollbackError) {
                    error_log(
                        'Settings Rollback Error: '
                        . $rollbackError->getMessage()
                    );
                }
            }

            // تنظيف الصورة الجديدة إذا فشلت عملية الحفظ
            if (
                $newAdImageFilename !== null
                && $newAdImageFilename !== ''
            ) {
                $imageUploader->deleteOldImage(
                    $newAdImageFilename
                );
            }

            error_log(
                'Settings Save Error: ' . $e->getMessage()
            );

            http_response_code(500);

            $isProd = (
                ($_ENV['APP_ENV'] ?? 'production')
                === 'production'
            );

            $msg = $isProd
                ? 'حدث خطأ داخلي أثناء حفظ الإعدادات.'
                : $e->getMessage();

            echo json_encode([
                'success' => false,
                'message' => $msg,
                'error' => $msg
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }
    }

    /**
     * التحقق من تاريخ بصيغة YYYY-MM-DD.
     */
    private function validateDate(string $date): string
    {
        if ($date === '') {
            return '';
        }

        $parsed = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        $errors = \DateTimeImmutable::getLastErrors();

        if (
            $parsed === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'صيغة تاريخ الإعلان غير صحيحة.'
            );
        }

        return $date;
    }

    /**
     * التحقق من رابط الإعلان.
     */
    private function validateAnnouncementLink(
        string $link
    ): string {
        if ($link === '') {
            return '';
        }

        // منع محارف التحكم والروابط ذات البروتوكولات الخطرة
        if (
            preg_match('/[\x00-\x20\x7F]/', $link)
            || str_contains($link, '\\')
        ) {
            throw new InvalidArgumentException(
                'رابط الإعلان غير صالح.'
            );
        }

        // السماح بروابط HTTP و HTTPS فقط عند استخدام بروتوكول
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $link)) {
            $scheme = strtolower(
                (string)parse_url($link, PHP_URL_SCHEME)
            );

            if (
                !in_array($scheme, ['http', 'https'], true)
                || !filter_var($link, FILTER_VALIDATE_URL)
            ) {
                throw new InvalidArgumentException(
                    'يُسمح بروابط HTTP و HTTPS فقط.'
                );
            }

            return $link;
        }

        // منع الروابط التي تبدأ بـ // أو تحتوي على صيغة غير آمنة
        if (str_starts_with($link, '//')) {
            throw new InvalidArgumentException(
                'رابط الإعلان غير صالح.'
            );
        }

        // السماح بالمسارات الداخلية والروابط النسبية
        return $link;
    }

    /**
     * إرسال استجابة JSON موحدة.
     */
    private function respond(
        int $statusCode,
        bool $success,
        string $message
    ): never {
        http_response_code($statusCode);

        echo json_encode(
            [
                'success' => $success,
                'message' => $message,
                'error' => $success ? null : $message
            ],
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }
}