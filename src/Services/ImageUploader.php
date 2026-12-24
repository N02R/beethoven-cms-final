<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use Throwable;
use RuntimeException;
use InvalidArgumentException;

class ImageUploader
{
    private string $uploadDir;
    private int $maxFileSize;
    private int $maxWidth;
    private int $maxHeight;
    private int $maxSourcePixels;
    private int $webpQuality;

    private array $allowedMimeTypes = [
        'image/jpeg'  => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png'   => 'png',
        'image/webp'  => 'webp',
    ];

    public function __construct(
        ?string $uploadDir = null,
        int $maxFileSize = 5 * 1024 * 1024,
        int $maxWidth = 1920,
        int $maxHeight = 1920,
        int $webpQuality = 85,
        int $maxSourcePixels = 25000000
    ) {
        if (
            $maxFileSize <= 0
            || $maxWidth <= 0
            || $maxHeight <= 0
            || $maxSourcePixels <= 0
            || $webpQuality < 0
            || $webpQuality > 100
        ) {
            throw new InvalidArgumentException(
                'إعدادات معالجة الصور غير صالحة.'
            );
        }

        $defaultDir = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'uploads';

        $targetDir = $uploadDir ?? $defaultDir;

        $this->uploadDir = rtrim(
            $targetDir,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

        $this->maxFileSize = $maxFileSize;
        $this->maxWidth = $maxWidth;
        $this->maxHeight = $maxHeight;
        $this->webpQuality = $webpQuality;
        $this->maxSourcePixels = $maxSourcePixels;

        if (!is_dir($this->uploadDir)) {
            if (
                !mkdir($this->uploadDir, 0755, true)
                && !is_dir($this->uploadDir)
            ) {
                throw new RuntimeException(
                    'فشل في إنشاء مجلد رفع الصور.'
                );
            }
        }

        if (!is_writable($this->uploadDir)) {
            throw new RuntimeException(
                'مجلد رفع الصور غير قابل للكتابة.'
            );
        }
    }

    /**
     * رفع ومعالجة ملف من مصفوفة $_FILES.
     */
    public function upload(
        array $file,
        ?string $oldFilename = null
    ): string {
        $this->validateUploadError(
            (int)($file['error'] ?? UPLOAD_ERR_NO_FILE)
        );

        $this->validateFileSize(
            (int)($file['size'] ?? 0)
        );

        $this->validateFileExtension(
            (string)($file['name'] ?? '')
        );

        $tmpPath = $file['tmp_name'] ?? '';

        if (!is_string($tmpPath) || $tmpPath === '') {
            throw new InvalidArgumentException(
                'مسار الملف المؤقت غير صالح.'
            );
        }

        return $this->processAndUploadFile(
            $tmpPath,
            $oldFilename
        );
    }

    /**
     * التحقق من الملف المرفوع ومعالجته وتحويله إلى WebP.
     *
     * يقبل فقط الملفات التي رفعها PHP عبر HTTP.
     */
    public function processAndUploadFile(
        string $tmpPath,
        ?string $oldFilename = null
    ): string {
        if (
            $tmpPath === ''
            || !is_file($tmpPath)
            || !is_uploaded_file($tmpPath)
        ) {
            throw new InvalidArgumentException(
                'الملف المرفوع غير صالح أو ليس ملف رفع HTTP موثوقاً.'
            );
        }

        // التحقق من الحجم الفعلي للملف.
        $actualSize = @filesize($tmpPath);

        if ($actualSize === false) {
            throw new InvalidArgumentException(
                'تعذر قراءة حجم الملف المرفوع.'
            );
        }

        $this->validateFileSize($actualSize);

        // التحقق من MIME وبنية الصورة وأبعادها.
        $detectedMime = $this->detectAndValidateMime(
            $tmpPath
        );

        // إنشاء اسم عشوائي آمن.
        $finalFilename = $this->generateSecureFilename();

        $destinationPath = $this->uploadDir . $finalFilename;

        while (file_exists($destinationPath)) {
            $finalFilename = $this->generateSecureFilename();
            $destinationPath = $this->uploadDir . $finalFilename;
        }

        try {
            // معالجة الصورة وتحويلها إلى WebP.
            $this->processAndConvertToWebP(
                $tmpPath,
                $destinationPath,
                $detectedMime
            );

            // قراءة حجم الصورة الناتجة.
            $convertedSize = @filesize($destinationPath);

            if (
                $convertedSize === false
                || $convertedSize <= 0
            ) {
                throw new RuntimeException(
                    'تعذر التحقق من حجم الصورة الناتجة.'
                );
            }

            // تسجيل الصورة في قاعدة البيانات.
            // إذا فشل التسجيل، تفشل العملية بالكامل.
            $this->saveToDatabase(
                $finalFilename,
                $convertedSize
            );

            // حذف الصورة القديمة بعد نجاح العملية الجديدة.
            if (!empty($oldFilename)) {
                $this->deleteOldImage($oldFilename);
            }

            return $finalFilename;

        } catch (Throwable $e) {

            // تنظيف الملف الجديد إذا فشلت العملية.
            if (is_file($destinationPath)) {
                @unlink($destinationPath);
            }

            error_log(
                'Image Upload Error: ' . $e->getMessage()
            );

            throw new RuntimeException(
                'فشلت معالجة الصورة وحفظها.',
                0,
                $e
            );
        }
    }

    /**
     * حذف الصورة القديمة من مجلد الرفع وقاعدة البيانات.
     */
    public function deleteOldImage(string $filename): void
    {
        $cleanName = basename($filename);

        if (
            $cleanName === ''
            || $cleanName === '.'
            || $cleanName === '..'
        ) {
            return;
        }

        $filePath = $this->uploadDir . $cleanName;

        if (is_file($filePath)) {
            if (!@unlink($filePath)) {
                error_log(
                    'Failed to delete old image file: ' . $cleanName
                );
                return;
            }
        }

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare(
                'DELETE FROM uploaded_images
                 WHERE filename = :filename'
            );

            $stmt->execute([
                'filename' => $cleanName,
            ]);

        } catch (Throwable $e) {
            error_log(
                'Failed to delete old image record: '
                . $e->getMessage()
            );
        }
    }

    /**
     * التحقق من أخطاء رفع الملفات.
     */
    private function validateUploadError(int $error): void
    {
        if ($error === UPLOAD_ERR_OK) {
            return;
        }

        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE =>
                'حجم الملف المرفوع يتجاوز الحد المسموح به.',

            UPLOAD_ERR_PARTIAL =>
                'تم رفع جزء من الملف فقط.',

            UPLOAD_ERR_NO_FILE =>
                'لم يتم إرفاق أي ملف.',

            UPLOAD_ERR_NO_TMP_DIR =>
                'المجلد المؤقت للسيرفر مفقود.',

            UPLOAD_ERR_CANT_WRITE =>
                'فشل في كتابة الملف على القرص.',

            UPLOAD_ERR_EXTENSION =>
                'تم إيقاف رفع الملف بواسطة إضافة PHP.',

            default =>
                'حدث خطأ غير معروف أثناء رفع الملف.',
        };

        throw new InvalidArgumentException($message);
    }

    /**
     * التحقق من حجم الملف.
     */
    private function validateFileSize(int $size): void
    {
        if (
            $size <= 0
            || $size > $this->maxFileSize
        ) {
            throw new InvalidArgumentException(
                'حجم الملف غير صالح أو يتجاوز الحد المسموح (5MB).'
            );
        }
    }

    /**
     * التحقق من امتداد الملف.
     */
    private function validateFileExtension(string $filename): void
    {
        $ext = strtolower(
            pathinfo($filename, PATHINFO_EXTENSION)
        );

        if (
            !in_array(
                $ext,
                ['jpg', 'jpeg', 'png', 'webp'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'امتداد الملف غير مسموح به.'
            );
        }
    }

    /**
     * التحقق من MIME وبنية الصورة وأبعادها.
     */
    private function detectAndValidateMime(
        string $tmpPath
    ): string {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file($tmpPath);

        if (
            !is_string($mimeType)
            || !array_key_exists(
                $mimeType,
                $this->allowedMimeTypes
            )
        ) {
            throw new InvalidArgumentException(
                'نوع الملف غير مدعوم أو تم اكتشاف محتوى غير آمن.'
            );
        }

        $imageInfo = @getimagesize($tmpPath);

        if ($imageInfo === false) {
            throw new InvalidArgumentException(
                'الملف المرفوع ليس صورة صالحة أو تالف.'
            );
        }

        // مطابقة نوع الصورة الفعلي مع MIME المكتشف.
        $expectedImageTypes = [
            'image/jpeg'  => IMAGETYPE_JPEG,
            'image/pjpeg' => IMAGETYPE_JPEG,
            'image/png'   => IMAGETYPE_PNG,
            'image/webp'  => IMAGETYPE_WEBP,
        ];

        if (
            !isset($imageInfo[2])
            || $imageInfo[2] !== $expectedImageTypes[$mimeType]
        ) {
            throw new InvalidArgumentException(
                'نوع محتوى الصورة لا يتطابق مع نوع الملف المكتشف.'
            );
        }

        [$width, $height] = $imageInfo;

        if (
            $width <= 0
            || $height <= 0
            || ($width * $height) > $this->maxSourcePixels
        ) {
            throw new InvalidArgumentException(
                'أبعاد الصورة كبيرة جداً أو غير صالحة للمعالجة.'
            );
        }

        return $mimeType;
    }

    /**
     * توليد اسم عشوائي آمن للصورة.
     */
    private function generateSecureFilename(): string
    {
        return bin2hex(random_bytes(32)) . '.webp';
    }

    /**
     * معالجة الصورة وتحويلها إلى WebP.
     */
    private function processAndConvertToWebP(
        string $sourcePath,
        string $destinationPath,
        string $mimeType
    ): void {
        $imageInfo = @getimagesize($sourcePath);

        if ($imageInfo === false) {
            throw new InvalidArgumentException(
                'الملف المرفوع ليس صورة صالحة أو تالف.'
            );
        }

        [$width, $height] = $imageInfo;

        $image = null;

        // JPEG.
        if (
            $mimeType === 'image/jpeg'
            || $mimeType === 'image/pjpeg'
        ) {
            $image = @imagecreatefromjpeg($sourcePath);

            // تصحيح اتجاه JPEG اعتماداً على EXIF.
            if (
                $image !== false
                && $image !== null
                && function_exists('exif_read_data')
            ) {
                $exif = @exif_read_data($sourcePath);

                $orientation = (int)(
                    $exif['Orientation'] ?? 1
                );

                $rotatedImage = match ($orientation) {
                    3 => @imagerotate($image, 180, 0),
                    6 => @imagerotate($image, -90, 0),
                    8 => @imagerotate($image, 90, 0),
                    default => false,
                };

                if ($rotatedImage !== false) {
                    imagedestroy($image);
                    $image = $rotatedImage;
                }

                $width = imagesx($image);
                $height = imagesy($image);
            }

        // PNG.
        } elseif ($mimeType === 'image/png') {

            $image = @imagecreatefrompng($sourcePath);

        // WebP.
        } elseif ($mimeType === 'image/webp') {

            $image = @imagecreatefromwebp($sourcePath);
        }

        if (!$image) {
            throw new RuntimeException(
                'فشل في تحميل الصورة أو أن تنسيق الملف غير مدعوم.'
            );
        }

        try {
            // تحويل Palette إلى TrueColor.
            if (!imageistruecolor($image)) {
                if (!imagepalettetotruecolor($image)) {
                    throw new RuntimeException(
                        'فشل تحويل الصورة إلى TrueColor.'
                    );
                }
            }

            // المحافظة على الشفافية.
            if (
                $mimeType === 'image/png'
                || $mimeType === 'image/webp'
            ) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            // تصغير الصورة عند تجاوز الحدود.
            if (
                $width > $this->maxWidth
                || $height > $this->maxHeight
            ) {
                $ratio = min(
                    $this->maxWidth / $width,
                    $this->maxHeight / $height
                );

                $newWidth = max(
                    1,
                    (int)round($width * $ratio)
                );

                $newHeight = max(
                    1,
                    (int)round($height * $ratio)
                );

                $resizedImage = imagecreatetruecolor(
                    $newWidth,
                    $newHeight
                );

                if (!$resizedImage) {
                    throw new RuntimeException(
                        'فشل تخصيص الذاكرة لتغيير أبعاد الصورة.'
                    );
                }

                if (
                    $mimeType === 'image/png'
                    || $mimeType === 'image/webp'
                ) {
                    imagealphablending(
                        $resizedImage,
                        false
                    );

                    imagesavealpha(
                        $resizedImage,
                        true
                    );

                    $transparent = imagecolorallocatealpha(
                        $resizedImage,
                        255,
                        255,
                        255,
                        127
                    );

                    imagefilledrectangle(
                        $resizedImage,
                        0,
                        0,
                        $newWidth,
                        $newHeight,
                        $transparent
                    );
                }

                $resampled = imagecopyresampled(
                    $resizedImage,
                    $image,
                    0,
                    0,
                    0,
                    0,
                    $newWidth,
                    $newHeight,
                    $width,
                    $height
                );

                if (!$resampled) {
                    imagedestroy($resizedImage);

                    throw new RuntimeException(
                        'فشل تغيير أبعاد الصورة.'
                    );
                }

                imagedestroy($image);

                $image = $resizedImage;
            }

            // حفظ الصورة بصيغة WebP.
            $saved = imagewebp(
                $image,
                $destinationPath,
                $this->webpQuality
            );

            if (!$saved) {
                throw new RuntimeException(
                    'فشل حفظ صورة WebP.'
                );
            }

        } finally {
            if ($image instanceof \GdImage) {
                imagedestroy($image);
            }
        }
    }

    /**
     * تسجيل الصورة وبياناتها الوصفية في قاعدة البيانات.
     */
    private function saveToDatabase(
        string $filename,
        int $fileSize
    ): void {
        try {
            $pdo = Database::getConnection();

            $filePath = 'assets/uploads/' . $filename;

            $stmt = $pdo->prepare(
                'INSERT INTO uploaded_images
                    (filename, file_path, mime_type, file_size, uploaded_by, created_at)
                 VALUES
                    (:filename, :file_path, :mime_type, :file_size, NULL, NOW())'
            );

            $stmt->execute([
                'filename'  => $filename,
                'file_path' => $filePath,
                'mime_type' => 'image/webp',
                'file_size' => $fileSize,
            ]);

        } catch (Throwable $e) {

            error_log(
                'Failed to save uploaded image record: '
                . $e->getMessage()
            );

            throw new RuntimeException(
                'تعذر تسجيل بيانات الصورة في قاعدة البيانات.',
                0,
                $e
            );
        }
    }
}