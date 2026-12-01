<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Arrival Service Admin Modals (Gold Standard Security, Multilingual & AJAX)
 * متطابق بالكامل مع المعيار الهندسي المعتمد في admin_edu_modals.php مع توحيد صورة الهيرو عبر اللغات.
 */

if (!defined('ALLOWED_ACCESS')) {
    http_response_code(403);
    exit('Access Denied');
}

$supported_langs = ['de', 'en', 'ar'];
$rawLang = (string)($_SESSION['site_lang'] ?? ($_GET['lang'] ?? 'de'));
$current_lang = in_array(strtolower(trim($rawLang)), $supported_langs, true)
    ? strtolower(trim($rawLang))
    : 'de';

$is_rtl      = ($current_lang === 'ar');
$modal_dir   = $is_rtl ? 'rtl' : 'ltr';
$modal_align = $is_rtl ? 'text-end' : 'text-start';

$lang_file = __DIR__ . '/../../../Lang/' . $current_lang . '.php';
if (!is_file($lang_file)) {
    $lang_file = __DIR__ . '/../../../lang/' . $current_lang . '.php';
}
$lang = is_file($lang_file) ? require $lang_file : [];
if (!is_array($lang)) {
    $lang = [];
}

$activeCsrfToken = \App\Core\Security::generateCsrfToken();

// نصوص واجهة المودلات للغات الثلاث
$modalI18n = [
    'de' => [
        'save_success'       => 'Änderungen erfolgreich gespeichert. Seite wird neu geladen...',
        'save_error'         => 'Speichern fehlgeschlagen: ',
        'invalid_resp'       => 'Unerwartete Serverantwort.',
        'network_error'      => 'Netzwerkfehler. Bitte versuchen Sie es später erneut.',
        'success_title'      => 'Erfolgreich!',
        'error_title'        => 'Fehler!',
        'warning_title'      => 'Hinweis',
        'delete_item'        => 'Löschen',
        'bc_title'           => 'Breadcrumb bearbeiten',
        'bc_name_lbl'        => 'Seitenname im Pfad',
        'bc_url_lbl'         => 'Seiten-URL',
        'hero_title'         => 'Hero-Bild bearbeiten',
        'hero_file_lbl'      => 'Neues Bild hochladen',
        'main_sec_title'     => 'Haupttitel & Beschreibung bearbeiten',
        'main_title_lbl'     => 'Haupttitel',
        'main_desc_lbl'      => 'Ausführliche Beschreibung',
        'tips_sec_title'     => 'Tipps & Empfehlungen bearbeiten',
        'tips_title_lbl'     => 'Abschnittstitel',
        'tips_desc_lbl'      => 'Abschnittsbeschreibung',
        'tips_item_lbl'      => 'Tipp-Text',
        'add_tip_btn'        => 'Tipp hinzufügen',
        'notes_sec_title'    => 'Wichtige Hinweise bearbeiten',
        'notes_title_lbl'    => 'Hinweistitel',
        'notes_item_lbl'     => 'Hinweis-Text',
        'add_note_btn'       => 'Hinweis hinzufügen',
    ],
    'en' => [
        'save_success'       => 'Changes saved successfully. Reloading page...',
        'save_error'         => 'Failed to save changes: ',
        'invalid_resp'       => 'Unexpected server response.',
        'network_error'      => 'Network connection error. Please try again later.',
        'success_title'      => 'Success!',
        'error_title'        => 'Error!',
        'warning_title'      => 'Notice',
        'delete_item'        => 'Delete',
        'bc_title'           => 'Edit Breadcrumb',
        'bc_name_lbl'        => 'Page Name in Path',
        'bc_url_lbl'         => 'Page URL',
        'hero_title'         => 'Edit Hero Image',
        'hero_file_lbl'      => 'Upload New Image',
        'main_sec_title'     => 'Edit Main Title & Description',
        'main_title_lbl'     => 'Main Title',
        'main_desc_lbl'      => 'Detailed Description',
        'tips_sec_title'     => 'Edit Tips & Recommendations',
        'tips_title_lbl'     => 'Section Title',
        'tips_desc_lbl'      => 'Section Description',
        'tips_item_lbl'      => 'Tip Text',
        'add_tip_btn'        => 'Add Tip',
        'notes_sec_title'    => 'Edit Important Notes',
        'notes_title_lbl'    => 'Notes Title',
        'notes_item_lbl'     => 'Note Text',
        'add_note_btn'       => 'Add Note',
    ],
    'ar' => [
        'save_success'       => 'تم حفظ التعديلات بنجاح، جاري تحديث الصفحة...',
        'save_error'         => 'عذراً، لم يتم الحفظ: ',
        'invalid_resp'       => 'استجابة غير متوقعة من الخادم.',
        'network_error'      => 'حدث خطأ في الاتصال بالشبكة، يرجى المحاولة لاحقاً.',
        'success_title'      => 'تم بنجاح!',
        'error_title'        => 'عذراً، حدث خطأ!',
        'warning_title'      => 'تنبيه هام',
        'delete_item'        => 'حذف',
        'bc_title'           => 'تعديل مسار التنقل ',
        'bc_name_lbl'        => 'اسم الصفحة في المسار',
        'bc_url_lbl'         => 'رابط الصفحة (URL)',
        'hero_title'         => 'تعديل صورة الهيرو الرئيسية',
        'hero_file_lbl'      => 'رفع صورة جديدة',
        'main_sec_title'     => 'تعديل العنوان والوصف الرئيسي',
        'main_title_lbl'     => 'العنوان الرئيسي',
        'main_desc_lbl'      => 'الوصف التفصيلي',
        'tips_sec_title'     => 'تعديل التوصيات والنصائح',
        'tips_title_lbl'     => 'عنوان قسم النصائح',
        'tips_desc_lbl'      => 'وصف قسم النصائح',
        'tips_item_lbl'      => 'نص النصيحة',
        'add_tip_btn'        => 'إضافة نصيحة جديدة',
        'notes_sec_title'    => 'تعديل الملاحظات الهامة',
        'notes_title_lbl'    => 'عنوان الملاحظات',
        'notes_item_lbl'     => 'نص الملاحظة',
        'add_note_btn'       => 'إضافة ملاحظة جديدة',
    ],
];
$mTxt = $modalI18n[$current_lang];

/**
 * جلب البيانات الخام الكاملة لصفحة arrival_page من جدول pages مع توحيد صورة الهيرو عبر اللغات
 */
$fetchArrivalRawAndLocalized = static function (string $pageKey) use ($current_lang): array {
    $pageRawData = [];
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare("SELECT page_data FROM pages WHERE page_key = :k LIMIT 1");
        $stmt->execute(['k' => $pageKey]);
        $dbRaw = $stmt->fetchColumn();

        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $pageRawData = $decoded;
            }
        }
    } catch (\Throwable $e) {}

    if (isset($pageRawData[$current_lang]) && is_array($pageRawData[$current_lang])) {
        $branch = $pageRawData[$current_lang];
    } elseif (isset($pageRawData['de']) && is_array($pageRawData['de'])) {
        $branch = $pageRawData['de'];
    } elseif (isset($pageRawData['en']) && is_array($pageRawData['en'])) {
        $branch = $pageRawData['en'];
    } elseif (isset($pageRawData['ar']) && is_array($pageRawData['ar'])) {
        $branch = $pageRawData['ar'];
    } else {
        $branch = $pageRawData;
    }

    // استخراج صورة الهيرو الموحّدة من الجذر أو اللغة الحالية أو أي لغة متوفرة
    $unifiedHeroImg = '';
    foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
        if (!empty($pageRawData[$rootKey]) && is_string($pageRawData[$rootKey]) && trim($pageRawData[$rootKey]) !== '') {
            $unifiedHeroImg = trim($pageRawData[$rootKey]);
            break;
        }
    }
    if ($unifiedHeroImg === '' && !empty($branch['hero_img']) && is_string($branch['hero_img'])) {
        $unifiedHeroImg = trim($branch['hero_img']);
    }
    if ($unifiedHeroImg === '') {
        foreach (['de', 'en', 'ar'] as $langCode) {
            $langHero = $pageRawData[$langCode]['hero_img'] ?? '';
            if (is_string($langHero) && trim($langHero) !== '') {
                $unifiedHeroImg = trim($langHero);
                break;
            }
        }
    }

    return [
        'raw'       => $pageRawData,
        'branch'    => $branch,
        'hero_img'  => $unifiedHeroImg,
    ];
};

$arrivalBundle = $fetchArrivalRawAndLocalized('arrival_page');
$curArrivalData = $arrivalBundle['branch'];

$resolvedHeroFallback = (isset($hero_img) && is_string($hero_img) && trim($hero_img) !== '')
    ? trim($hero_img)
    : ($arrivalBundle['hero_img'] !== '' ? $arrivalBundle['hero_img'] : (string)($arrival_data['hero_img'] ?? ''));

$modalBcUrl       = (string)($curArrivalData['page_breadcrumb_url'] ?? ($arrival_data['page_breadcrumb_url'] ?? '#'));
$modalBcText      = (string)($curArrivalData['page_breadcrumb'] ?? ($arrival_data['page_breadcrumb'] ?? ''));
$modalHeroImg     = $resolvedHeroFallback;
$modalMainTitle   = (string)($curArrivalData['main_title'] ?? ($arrival_data['main_title'] ?? ''));
$modalMainDesc    = (string)($curArrivalData['main_desc'] ?? ($arrival_data['main_desc'] ?? ''));
$modalAdviceTitle = (string)($curArrivalData['advice_title'] ?? ($arrival_data['advice_title'] ?? ''));
$modalAdviceDesc  = (string)($curArrivalData['advice_desc'] ?? ($arrival_data['advice_desc'] ?? ''));
$modalTipsArr     = is_array($curArrivalData['tips'] ?? null) ? $curArrivalData['tips'] : ($arrival_data['tips'] ?? []);
$modalNoteTitle   = (string)($curArrivalData['note_title'] ?? ($arrival_data['note_title'] ?? ''));
$modalNotesArr    = is_array($curArrivalData['notes'] ?? null) ? $curArrivalData['notes'] : ($arrival_data['notes'] ?? []);
?>

<!-- 1. Breadcrumb Edit Modal -->
<div class="modal fade custom-modal" id="arrivalBreadcrumbModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-signpost-split text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['bc_title'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="arrivalBreadcrumbForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_arrival_breadcrumb">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-0" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['bc_name_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="arrival_data[<?php echo $current_lang; ?>][page_breadcrumb]" value="<?php echo htmlspecialchars($modalBcText, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['bc_url_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="arrival_data[<?php echo $current_lang; ?>][page_breadcrumb_url]" value="<?php echo htmlspecialchars($modalBcUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="arrivalBreadcrumbForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? 'Save Changes', ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Hero Image Edit Modal (موحّد لجميع اللغات) -->
<div class="modal fade custom-modal" id="arrivalHeroModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-image text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['hero_title'], ENT_QUOTES, 'UTF-8'); ?> (ALL: DE / EN / AR)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="arrivalHeroForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_arrival_hero">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="syncAllLangs" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="old_arrival_hero_img" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="arrival_data[<?php echo $current_lang; ?>][old_hero_img]" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php foreach ($supported_langs as $langItem): ?>
                        <input type="hidden" name="arrival_data[<?php echo $langItem; ?>][old_hero_img]" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endforeach; ?>

                    <div class="p-4 shadow-sm mb-0" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <?php if ($modalHeroImg !== ''): ?>
                            <div class="mb-4 text-center p-3 rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                <img src="<?php echo htmlspecialchars(get_image_url($modalHeroImg), ENT_QUOTES, 'UTF-8'); ?>" style="max-height: 120px; object-fit: contain; border-radius: 8px;" alt="Hero Preview">
                            </div>
                        <?php endif; ?>

                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['hero_file_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="file" class="form-control" name="arrival_hero_img" accept="image/*">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="arrivalHeroForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? 'Save Changes', ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 3. Main Title & Description Edit Modal -->
<div class="modal fade custom-modal" id="arrivalMainTitleModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-card-heading text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['main_sec_title'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="arrivalMainTitleForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_arrival_main">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-0" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['main_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="arrival_data[<?php echo $current_lang; ?>][main_title]" value="<?php echo htmlspecialchars($modalMainTitle, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['main_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <textarea class="form-control" name="arrival_data[<?php echo $current_lang; ?>][main_desc]" rows="5" style="height: auto; padding: 12px 16px;" required><?php echo htmlspecialchars($modalMainDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="arrivalMainTitleForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? 'Save Changes', ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 4. Tips & Advice Edit Modal (تفاعلي عبر صفوف مستقلة) -->
<div class="modal fade custom-modal" id="arrivalTipsModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-check2-circle text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['tips_sec_title'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="arrivalTipsForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_arrival_tips">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['tips_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="arrival_data[<?php echo $current_lang; ?>][advice_title]" value="<?php echo htmlspecialchars($modalAdviceTitle, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['tips_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <textarea class="form-control" name="arrival_data[<?php echo $current_lang; ?>][advice_desc]" rows="3" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars($modalAdviceDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>

                    <div id="arrivalTipsContainer" class="d-flex flex-column gap-3">
                        <?php foreach ((is_array($modalTipsArr) ? $modalTipsArr : []) as $index => $tipText): ?>
                            <div class="p-3 shadow-sm arrival-tip-row-item" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;" id="tip_row_<?php echo $index; ?>">
                                <div class="row g-2 align-items-end">
                                    <div class="col-11 <?php echo $modal_align; ?>">
                                        <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['tips_item_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                        <input type="text" class="form-control arrival-tip-input" name="arrival_data[<?php echo $current_lang; ?>][tips][<?php echo $index; ?>]" value="<?php echo htmlspecialchars((string)$tipText, ENT_QUOTES, 'UTF-8'); ?>" required>
                                    </div>
                                    <div class="col-1 text-center pb-1">
                                        <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('tip_row_<?php echo $index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn w-100 mt-3 py-3" id="addArrivalTipBtn" style="background: #ffffff; border: 2px dashed #cbd5e1; color: #2563eb; font-weight: 600; border-radius: 14px; transition: 0.2s;">
                        <i class="bi bi-plus-circle <?php echo $is_rtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($mTxt['add_tip_btn'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="arrivalTipsForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? 'Save Changes', ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 5. Important Notes Edit Modal (تفاعلي عبر صفوف مستقلة) -->
<div class="modal fade custom-modal" id="arrivalNotesModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-star-fill text-warning <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['notes_sec_title'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="arrivalNotesForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_arrival_notes">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['notes_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="arrival_data[<?php echo $current_lang; ?>][note_title]" value="<?php echo htmlspecialchars($modalNoteTitle, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div id="arrivalNotesContainer" class="d-flex flex-column gap-3">
                        <?php foreach ((is_array($modalNotesArr) ? $modalNotesArr : []) as $index => $noteText): ?>
                            <div class="p-3 shadow-sm arrival-note-row-item" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;" id="note_row_<?php echo $index; ?>">
                                <div class="row g-2 align-items-end">
                                    <div class="col-11 <?php echo $modal_align; ?>">
                                        <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['notes_item_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                        <input type="text" class="form-control arrival-note-input" name="arrival_data[<?php echo $current_lang; ?>][notes][<?php echo $index; ?>]" value="<?php echo htmlspecialchars((string)$noteText, ENT_QUOTES, 'UTF-8'); ?>" required>
                                    </div>
                                    <div class="col-1 text-center pb-1">
                                        <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('note_row_<?php echo $index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn w-100 mt-3 py-3" id="addArrivalNoteBtn" style="background: #ffffff; border: 2px dashed #cbd5e1; color: #2563eb; font-weight: 600; border-radius: 14px; transition: 0.2s;">
                        <i class="bi bi-plus-circle <?php echo $is_rtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($mTxt['add_note_btn'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="arrivalNotesForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? 'Save Changes', ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? 'Cancel', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Dynamic JS Engine (Gold Standard AJAX & Dynamic Rows) -->
<script>
(() => {
    const arrivalModalTxt = <?php echo json_encode($mTxt, JSON_UNESCAPED_UNICODE); ?>;
    const arrivalActiveLang = <?php echo json_encode($current_lang, JSON_UNESCAPED_UNICODE); ?>;
    const arrivalCsrfToken = <?php echo json_encode($activeCsrfToken, JSON_UNESCAPED_UNICODE); ?>;
    const arrivalSupportedLangs = ['de', 'en', 'ar'];

    window.ARRIVAL_MODAL_TXT = Object.assign({}, window.ARRIVAL_MODAL_TXT || {}, arrivalModalTxt);
    window.ARRIVAL_ACTIVE_LANG = arrivalActiveLang;
    window.ARRIVAL_CSRF_TOKEN = arrivalCsrfToken;

    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    if (typeof window.removeRow !== 'function') {
        window.removeRow = function(id) {
            const el = document.getElementById(id);
            if (el) el.remove();
        };
    }

    if (typeof window.showNotification !== 'function') {
        window.showNotification = function(message, type = 'success', txtObj = null) {
            const activeTxt = txtObj
                || window.ARRIVAL_MODAL_TXT
                || window.EDU_MODAL_TXT
                || window.JOB_MODAL_TXT
                || { success_title: 'OK', error_title: 'Error', warning_title: 'Notice' };

            const existingAlert = document.getElementById('customNotificationAlert');
            if (existingAlert) existingAlert.remove();

            let bgClass = 'alert-success';
            let icon = 'bi-check-circle-fill';
            let title = activeTxt.success_title;

            if (type === 'danger') {
                bgClass = 'alert-danger';
                icon = 'bi-x-circle-fill';
                title = activeTxt.error_title;
            } else if (type === 'warning') {
                bgClass = 'alert-warning';
                icon = 'bi-exclamation-triangle-fill';
                title = activeTxt.warning_title;
            }

            const alertDiv = document.createElement('div');
            alertDiv.id = 'customNotificationAlert';
            alertDiv.className = `alert ${bgClass} alert-dismissible fade show shadow-lg position-fixed`;
            alertDiv.style.cssText = 'top: 30px; left: 50%; transform: translateX(-50%); z-index: 99999; min-width: 340px; border-radius: 12px; border: none;';

            alertDiv.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <i class="bi ${escapeHtml(icon)} fs-4"></i>
                    <div>
                        <strong>${escapeHtml(title)}</strong>
                        <div class="small">${escapeHtml(message)}</div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;

            document.body.appendChild(alertDiv);

            setTimeout(() => {
                if (alertDiv) {
                    alertDiv.classList.remove('show');
                    setTimeout(() => alertDiv.remove(), 300);
                }
            }, 4000);
        };
    }

    function addArrivalTipRow() {
        const container = document.getElementById('arrivalTipsContainer');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.arrival-tip-row-item').length;
        const rowUid = Date.now() + '_' + nextIdx;

        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm arrival-tip-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'tip_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(arrivalModalTxt.tips_item_lbl)}</label>
                    <input type="text" class="form-control arrival-tip-input" name="arrival_data[${escapeHtml(arrivalActiveLang)}][tips][${nextIdx}]" value="" required>
                </div>
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(arrivalModalTxt.delete_item)}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`;
        container.appendChild(div);
    }

    function addArrivalNoteRow() {
        const container = document.getElementById('arrivalNotesContainer');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.arrival-note-row-item').length;
        const rowUid = Date.now() + '_' + nextIdx;

        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm arrival-note-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'note_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(arrivalModalTxt.notes_item_lbl)}</label>
                    <input type="text" class="form-control arrival-note-input" name="arrival_data[${escapeHtml(arrivalActiveLang)}][notes][${nextIdx}]" value="" required>
                </div>
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(arrivalModalTxt.delete_item)}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`;
        container.appendChild(div);
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('addArrivalTipBtn')?.addEventListener('click', addArrivalTipRow);
        document.getElementById('addArrivalNoteBtn')?.addEventListener('click', addArrivalNoteRow);

        const arrivalFormIds = new Set([
            'arrivalBreadcrumbForm',
            'arrivalHeroForm',
            'arrivalMainTitleForm',
            'arrivalTipsForm',
            'arrivalNotesForm'
        ]);

        document.addEventListener('submit', async function(e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !arrivalFormIds.has(form.id)) {
                return;
            }

            e.preventDefault();
            e.stopImmediatePropagation();

            if (form.dataset.submitting === 'true') return;
            form.dataset.submitting = 'true';

            const submitBtn = document.querySelector(`button[form="${form.id}"][type="submit"]`)
                || form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            const targetLang = form.querySelector('input[name="targetLang"]')?.value || arrivalActiveLang;

            // 1. إعادة ترقيم صفوف النصائح (Tips)
            form.querySelectorAll('.arrival-tip-row-item').forEach((row, index) => {
                const input = row.querySelector('.arrival-tip-input');
                if (input) {
                    input.name = `arrival_data[${targetLang}][tips][${index}]`;
                }
            });

            // 2. إعادة ترقيم صفوف الملاحظات (Notes)
            form.querySelectorAll('.arrival-note-row-item').forEach((row, index) => {
                const input = row.querySelector('.arrival-note-input');
                if (input) {
                    input.name = `arrival_data[${targetLang}][notes][${index}]`;
                }
            });

            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || formData.get('csrf_token')
                || arrivalCsrfToken;

            formData.set('csrf_token', csrfToken);

            // عند تحديث صورة الهيرو، نضمن إرسال syncAllLangs وتوحيد old_hero_img لجميع اللغات
            if (form.id === 'arrivalHeroForm') {
                formData.set('syncAllLangs', '1');
                const currentOldImg = String(
                    formData.get('old_arrival_hero_img')
                    || formData.get(`arrival_data[${targetLang}][old_hero_img]`)
                    || ''
                );
                if (currentOldImg !== '') {
                    formData.set('old_arrival_hero_img', currentOldImg);
                    arrivalSupportedLangs.forEach((langCode) => {
                        formData.set(`arrival_data[${langCode}][old_hero_img]`, currentOldImg);
                    });
                }
            }

            try {
                const response = await fetch('/admin/settings/save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const rawText = await response.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (parseErr) {
                    console.error('Raw Server Response:', rawText);
                    window.showNotification(arrivalModalTxt.invalid_resp, 'danger', arrivalModalTxt);
                    form.dataset.submitting = 'false';
                    if (submitBtn) submitBtn.disabled = false;
                    return;
                }

                if (data.success || data.status === 'success') {
                    window.showNotification(arrivalModalTxt.save_success, 'success', arrivalModalTxt);
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    window.showNotification(arrivalModalTxt.save_error + (data.message || ''), 'danger', arrivalModalTxt);
                    form.dataset.submitting = 'false';
                    if (submitBtn) submitBtn.disabled = false;
                }
            } catch (err) {
                console.error('Fetch Error:', err);
                window.showNotification(arrivalModalTxt.network_error, 'danger', arrivalModalTxt);
                form.dataset.submitting = 'false';
                if (submitBtn) submitBtn.disabled = false;
            }
        }, true);
    });
})();
</script>
