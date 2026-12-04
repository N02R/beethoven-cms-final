<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Blog 2 Admin Modals (Gold Standard Security, Multilingual & AJAX)
 * متطابق مع قواعد السكربت والستايل في admin_guide_blog1_modals.php ومخصّص لأقسام المقال الثاني.
 */

if (!defined('ALLOWED_ACCESS')) {
    http_response_code(403);
    exit('Access Denied');
}

if (empty($is_admin) || $is_admin !== true) {
    return;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$supported_langs = ['de', 'en', 'ar'];
$rawLang = (string)($_SESSION['site_lang'] ?? ($current_lang ?? ($_GET['lang'] ?? 'de')));
$current_lang = in_array(strtolower(trim($rawLang)), $supported_langs, true)
    ? strtolower(trim($rawLang))
    : 'de';

$is_rtl      = ($current_lang === 'ar');
$modal_dir   = $is_rtl ? 'rtl' : 'ltr';
$modal_align = $is_rtl ? 'text-end' : 'text-start';

$lang_file = __DIR__ . '/../../Lang/' . $current_lang . '.php';
if (!is_file($lang_file)) {
    $lang_file = __DIR__ . '/../../lang/' . $current_lang . '.php';
}
$lang = is_file($lang_file) ? require $lang_file : [];
if (!is_array($lang)) {
    $lang = [];
}

if (class_exists('\App\Core\Security') && method_exists('\App\Core\Security', 'generateCsrfToken')) {
    $csrf_token = (string)\App\Core\Security::generateCsrfToken();
} elseif (empty($csrf_token) || !is_string($csrf_token)) {
    if (!empty($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])) {
        $csrf_token = $_SESSION['csrf_token'];
    } else {
        $csrf_token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $csrf_token;
    }
}

$normalizeModalAssetUrl = static function (string $url): string {
    $clean = trim($url);
    if ($clean === '' || preg_match('/^(https?:\/\/|\/)/i', $clean)) {
        return $clean;
    }
    return '/' . ltrim($clean, './');
};

$resolveModalImageUrl = static function (?string $primary, ?string $fallback = null) use ($normalizeModalAssetUrl): string {
    if (!function_exists('get_image_url')) {
        $target = ($primary !== null && trim($primary) !== '') ? trim($primary) : (string)($fallback ?? '');
        return $normalizeModalAssetUrl($target);
    }
    $resolved = ($fallback !== null)
        ? (string)get_image_url($primary, $fallback)
        : (string)get_image_url($primary);
    return $normalizeModalAssetUrl($resolved);
};

$modalI18n = [
    'de' => [
        'save_success'   => 'Änderungen erfolgreich gespeichert. Seite wird neu geladen...',
        'save_error'     => 'Speichern fehlgeschlagen: ',
        'invalid_resp'   => 'Unerwartete Serverantwort.',
        'network_error'  => 'Netzwerkfehler. Bitte versuchen Sie es später erneut.',
        'success_title'  => 'Erfolgreich!',
        'error_title'    => 'Fehler!',
        'warning_title'  => 'Hinweis',
        'max_steps_warn' => 'Es können maximal 6 Schritte in der Zeitleiste hinzugefügt werden.',
        'hero_modal_ttl' => 'Titelbild bearbeiten',
        'hero_img_lbl'   => 'Titelbild (Hero Image)',
        'hero_pos_lbl'   => 'Bildposition (Background Position)',
        'main_modal_ttl' => 'Haupttitel & Beschreibung bearbeiten',
        'main_title_lbl' => 'Haupttitel',
        'main_desc_lbl'  => 'Hauptbeschreibung',
        'notes_modal_ttl'=> 'Leistungen & Hinweise bearbeiten',
        'notes_ttl_lbl'  => 'Bereichstitel Leistungen',
        'note_item_ttl'  => 'Leistungstitel',
        'note_item_txt'  => 'Leistungsbeschreibung',
        'note_add_btn'   => 'Leistung hinzufügen',
        'why_modal_ttl'  => 'Warum Studium & Arbeit in Deutschland? bearbeiten',
        'sec_title_lbl'  => 'Bereichstitel',
        'sec_desc_lbl'   => 'Bereichsbeschreibung',
        'card_title_lbl' => 'Kartentitel',
        'card_text_lbl'  => 'Kurzbeschreibung',
        'card_img_lbl'   => 'Symbol / Bild',
        'why_add_btn'    => 'Karte hinzufügen',
        'tl_modal_ttl'   => 'Schritte der Zeitleiste (Timeline) bearbeiten',
        'step_title_lbl' => 'Schrittname',
        'step_sub_lbl'   => 'Untertitel',
        'step_desc_lbl'  => 'Beschreibung',
        'step_order_lbl' => 'Reihenfolge',
        'step_icon_lbl'  => 'Symbol',
        'tl_add_btn'     => 'Schritt hinzufügen',
        'delete_item'    => 'Löschen',
        'save_changes'   => 'Änderungen speichern',
        'cancel'         => 'Abbrechen',
    ],
    'en' => [
        'save_success'   => 'Changes saved successfully. Reloading page...',
        'save_error'     => 'Failed to save changes: ',
        'invalid_resp'   => 'Unexpected server response.',
        'network_error'  => 'Network connection error. Please try again later.',
        'success_title'  => 'Success!',
        'error_title'    => 'Error!',
        'warning_title'  => 'Notice',
        'max_steps_warn' => 'You cannot add more than 6 steps to the timeline.',
        'hero_modal_ttl' => 'Edit Hero Image',
        'hero_img_lbl'   => 'Hero Image',
        'hero_pos_lbl'   => 'Background Position',
        'main_modal_ttl' => 'Edit Main Title & Description',
        'main_title_lbl' => 'Main Title',
        'main_desc_lbl'  => 'Main Description',
        'notes_modal_ttl'=> 'Edit Services & Advice Points',
        'notes_ttl_lbl'  => 'Services Section Title',
        'note_item_ttl'  => 'Service Title',
        'note_item_txt'  => 'Service Description',
        'note_add_btn'   => 'Add Service Item',
        'why_modal_ttl'  => 'Edit Why Study & Work in Germany?',
        'sec_title_lbl'  => 'Section Title',
        'sec_desc_lbl'   => 'Section Description',
        'card_title_lbl' => 'Card Title',
        'card_text_lbl'  => 'Short Description',
        'card_img_lbl'   => 'Icon / Image',
        'why_add_btn'    => 'Add Card',
        'tl_modal_ttl'   => 'Edit Journey Timeline Steps',
        'step_title_lbl' => 'Step Title',
        'step_sub_lbl'   => 'Subtitle',
        'step_desc_lbl'  => 'Description',
        'step_order_lbl' => 'Order',
        'step_icon_lbl'  => 'Icon',
        'tl_add_btn'     => 'Add Step',
        'delete_item'    => 'Delete',
        'save_changes'   => 'Save Changes',
        'cancel'         => 'Cancel',
    ],
    'ar' => [
        'save_success'   => 'تم حفظ التعديلات بنجاح، جاري تحديث الصفحة...',
        'save_error'     => 'عذراً، لم يتم الحفظ: ',
        'invalid_resp'   => 'استجابة غير متوقعة من الخادم.',
        'network_error'  => 'حدث خطأ في الاتصال بالشبكة، يرجى المحاولة لاحقاً.',
        'success_title'  => 'تم بنجاح!',
        'error_title'    => 'عذراً، حدث خطأ!',
        'warning_title'  => 'تنبيه هام',
        'max_steps_warn' => 'عذراً، لا يمكن إضافة أكثر من 6 عناصر في خط الزمن (Timeline).',
        'hero_modal_ttl' => 'تعديل صورة الغلاف الرئيسية',
        'hero_img_lbl'   => 'صورة الغلاف (Hero Image)',
        'hero_pos_lbl'   => 'موضع الصورة (Background Position)',
        'main_modal_ttl' => 'تعديل العنوان الرئيسي والوصف',
        'main_title_lbl' => 'العنوان الرئيسي (Main Title)',
        'main_desc_lbl'  => 'الوصف الرئيسي (Main Description)',
        'notes_modal_ttl'=> 'تعديل قسم خدمات بيتهوفن سيتي',
        'notes_ttl_lbl'  => 'عنوان قسم الخدمات',
        'note_item_ttl'  => 'عنوان الخدمة',
        'note_item_txt'  => 'وصف الخدمة',
        'note_add_btn'   => 'إضافة خدمة جديدة',
        'why_modal_ttl'  => 'تعديل قسم لماذا الدراسة والعمل في ألمانيا؟',
        'sec_title_lbl'  => 'عنوان القسم',
        'sec_desc_lbl'   => 'وصف القسم',
        'card_title_lbl' => 'عنوان البطاقة',
        'card_text_lbl'  => 'محتوى البطاقة',
        'card_img_lbl'   => 'أيقونة البطاقة',
        'why_add_btn'    => 'إضافة بطاقة جديدة',
        'tl_modal_ttl'   => 'تعديل خطوات الرحلة (Timeline)',
        'step_title_lbl' => 'عنوان الخطوة',
        'step_sub_lbl'   => 'العنوان الفرعي',
        'step_desc_lbl'  => 'الوصف التفصيلي',
        'step_order_lbl' => 'الترتيب',
        'step_icon_lbl'  => 'أيقونة الخطوة',
        'tl_add_btn'     => 'إضافة خطوة جديدة',
        'delete_item'    => 'حذف',
        'save_changes'   => 'حفظ التغييرات',
        'cancel'         => 'إلغاء',
    ],
];
$mTxt = $modalI18n[$current_lang];

$rawGuideAll = [];
if (isset($rawGuidePage) && is_array($rawGuidePage) && !empty($rawGuidePage)) {
    $rawGuideAll = $rawGuidePage;
} elseif (function_exists('get_setting')) {
    $rawSetting = get_setting('guide_blog2_page', '{}');
    $decodedSetting = is_string($rawSetting) ? json_decode($rawSetting, true) : (is_array($rawSetting) ? $rawSetting : []);
    if (is_array($decodedSetting)) {
        $rawGuideAll = $decodedSetting;
    }
}

if (empty($guide_data) || !is_array($guide_data)) {
    if (isset($rawGuideAll[$current_lang]) && is_array($rawGuideAll[$current_lang])) {
        $guide_data = $rawGuideAll[$current_lang];
    } elseif (isset($rawGuideAll['de']) && is_array($rawGuideAll['de'])) {
        $guide_data = $rawGuideAll['de'];
    } elseif (isset($rawGuideAll['en']) && is_array($rawGuideAll['en'])) {
        $guide_data = $rawGuideAll['en'];
    } elseif (isset($rawGuideAll['ar']) && is_array($rawGuideAll['ar'])) {
        $guide_data = $rawGuideAll['ar'];
    } else {
        $guide_data = [];
    }
}

$sharedWhyImgs = is_array($sharedWhyImgs ?? null)
    ? $sharedWhyImgs
    : (is_array($rawGuideAll['shared_why_img'] ?? null)
        ? $rawGuideAll['shared_why_img']
        : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []));

$sharedStepImgs = is_array($sharedStepImgs ?? null)
    ? $sharedStepImgs
    : (is_array($rawGuideAll['shared_steps_img'] ?? null)
        ? $rawGuideAll['shared_steps_img']
        : (is_array($guide_data['shared_steps_img'] ?? null) ? $guide_data['shared_steps_img'] : []));

$modalHeroImg = (string)($sharedHeroImg ?? ($rawGuideAll['shared_hero_img'] ?? ($guide_data['hero_img'] ?? '')));
$modalHeroPos = (string)($sharedHeroPos ?? ($rawGuideAll['shared_hero_position'] ?? ($guide_data['hero_position'] ?? 'center center')));

$modalMainTitle = (string)($guide_data['main_title'] ?? '');
$modalMainDesc  = (string)($guide_data['main_desc'] ?? '');

$modalServicesTitle = (string)($guide_data['services_advice_title'] ?? ($guide_data['notes_title'] ?? ''));
$modalServicesItems = is_array($guide_data['services_advice_points'] ?? null)
    ? array_values($guide_data['services_advice_points'])
    : (is_array($guide_data['notes_items'] ?? null)
        ? array_values($guide_data['notes_items'])
        : (is_array($guide_data['notes'] ?? null) ? array_values($guide_data['notes']) : []));

$positions = [
    'center center' => 'وسط (Center)',
    'top center'    => 'أعلى الوسط (Top Center)',
    'bottom center' => 'أسفل الوسط (Bottom Center)',
    'left center'   => 'يسار الوسط (Left Center)',
    'right center'  => 'يمين الوسط (Right Center)',
    'top left'      => 'أعلى اليسار (Top Left)',
    'top right'     => 'أعلى اليمين (Top Right)',
];
?>

<!-- 1. Modal: تعديل صورة الغلاف (Hero) -->
<div class="modal fade custom-modal" id="guideHeroModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-image text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['hero_modal_ttl'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideHeroForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog2_hero">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="old_guide_hero_img" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-0" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <?php if ($modalHeroImg !== ''): ?>
                            <div class="mb-4 text-center p-3 rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                <img src="<?php echo htmlspecialchars($resolveModalImageUrl($modalHeroImg, 'assets/img/home/image(0).jpg'), ENT_QUOTES, 'UTF-8'); ?>" style="max-height: 120px; object-fit: contain; border-radius: 8px;" alt="Hero Preview">
                            </div>
                        <?php endif; ?>

                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['hero_img_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="file" class="form-control" name="guide_hero_img" accept="image/*">
                        </div>

                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['hero_pos_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <select class="form-select" name="hero_position">
                                <?php foreach ($positions as $posVal => $posLabel): ?>
                                    <option value="<?php echo htmlspecialchars($posVal, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($modalHeroPos === $posVal) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($posLabel, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideHeroForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? $mTxt['save_changes'], ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? $mTxt['cancel'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal: تعديل العنوان الرئيسي والوصف (Main Content) -->
<div class="modal fade custom-modal" id="guideMainModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-card-heading text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['main_modal_ttl'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideMainForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_guide_blog2_main">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-0" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['main_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="main_title" value="<?php echo htmlspecialchars($modalMainTitle, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['main_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <textarea class="form-control" name="main_desc" rows="4" style="height: auto; padding: 12px 16px;" required><?php echo htmlspecialchars($modalMainDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideMainForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? $mTxt['save_changes'], ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? $mTxt['cancel'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 3. Modal: تعديل خدمات بيتهوفن سيتي (Services / Advice Points) -->
<div class="modal fade custom-modal" id="guideNotesModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-journal-text text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['notes_modal_ttl'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideNotesForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_guide_blog2_services">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['notes_ttl_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="services_advice_title" value="<?php echo htmlspecialchars($modalServicesTitle, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>

                    <div id="guideNotesContainer" class="d-flex flex-column gap-3">
                        <?php foreach ($modalServicesItems as $index => $point):
                            if (empty($point) && !is_array($point)) continue;
                            $sTitle = is_array($point) ? (string)($point['title'] ?? '') : (string)$point;
                            $sDesc  = is_array($point) ? (string)($point['desc'] ?? ($point['text'] ?? '')) : '';
                        ?>
                            <div class="p-3 shadow-sm guide-note-row-item" id="note_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                <div class="row g-2 mb-3">
                                    <div class="col-12 <?php echo $modal_align; ?>">
                                        <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['note_item_ttl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                        <input type="text" class="form-control guide-note-title" name="services_advice_points[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars($sTitle, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-12 <?php echo $modal_align; ?>">
                                        <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['note_item_txt'], ENT_QUOTES, 'UTF-8'); ?></label>
                                        <textarea class="form-control guide-note-text" name="services_advice_points[<?php echo (int)$index; ?>][desc]" rows="2" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars($sDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="button" class="btn-icon-trash" onclick="removeRow('note_row_<?php echo (int)$index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn w-100 mt-3 py-3" id="addGuideNoteBtn" style="background: #ffffff; border: 2px dashed #cbd5e1; color: #2563eb; font-weight: 600; border-radius: 14px; transition: 0.2s;">
                        <i class="bi bi-plus-circle <?php echo $is_rtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($mTxt['note_add_btn'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideNotesForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? $mTxt['save_changes'], ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? $mTxt['cancel'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 4. Modal: تعديل بطاقات لماذا الدراسة والعمل (Why Cards) -->
<div class="modal fade custom-modal" id="guideWhyModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-grid text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['why_modal_ttl'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideWhyForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog2_why">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['sec_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="why_title" value="<?php echo htmlspecialchars((string)($guide_data['why_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['sec_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <textarea class="form-control" name="why_desc" rows="2" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars((string)($guide_data['why_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>

                    <div id="guideWhyContainer" class="d-flex flex-column gap-3">
                        <?php
                        $rawWhyCardsList = $guide_data['why_cards'] ?? ($guide_data['why_items'] ?? []);
                        if (!empty($rawWhyCardsList) && is_array($rawWhyCardsList)):
                        ?>
                            <?php foreach (array_values($rawWhyCardsList) as $index => $card): ?>
                                <?php
                                    if (!is_array($card)) continue;
                                    $cardImgVal  = (string)($sharedWhyImgs[$index] ?? ($card['img'] ?? ''));
                                    $cardTextVal = (string)($card['text'] ?? ($card['desc'] ?? ''));
                                ?>
                                <div class="p-3 shadow-sm guide-why-row-item" id="why_card_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-why-title" name="why_cards[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_text_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-why-text" name="why_cards[<?php echo (int)$index; ?>][text]" value="<?php echo htmlspecialchars($cardTextVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-11 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_img_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($cardImgVal !== ''): ?>
                                                    <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                                        <img src="<?php echo htmlspecialchars($resolveModalImageUrl($cardImgVal, 'assets/img/education/edu-services1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Card icon" class="rounded-2" style="width: 40px; height: 40px; object-fit: contain;">
                                                    </div>
                                                <?php endif; ?>
                                                <input type="file" class="form-control guide-why-file" name="why_img_<?php echo (int)$index; ?>" accept="image/*">
                                            </div>
                                        </div>
                                        <input type="hidden" class="guide-why-old-img" name="why_cards[<?php echo (int)$index; ?>][old_img]" value="<?php echo htmlspecialchars($cardImgVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        <div class="col-1 text-center pb-1">
                                            <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('why_card_row_<?php echo (int)$index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <button type="button" class="btn w-100 mt-3 py-3" id="addGuideWhyBtn" style="background: #ffffff; border: 2px dashed #cbd5e1; color: #2563eb; font-weight: 600; border-radius: 14px; transition: 0.2s;">
                        <i class="bi bi-plus-circle <?php echo $is_rtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($mTxt['why_add_btn'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideWhyForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? $mTxt['save_changes'], ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? $mTxt['cancel'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- 5. Modal: تعديل التايم لاين / الخطوات (Timeline) -->
<div class="modal fade custom-modal" id="guideTimelineModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">
                    <i class="bi bi-diagram-3 text-primary <?php echo $is_rtl ? 'ms-2' : 'me-2'; ?>"></i>
                    <?php echo htmlspecialchars($mTxt['tl_modal_ttl'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($current_lang); ?>)
                </h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideTimelineForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog2_timeline">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3 <?php echo $modal_align; ?>">
                            <label class="form-label small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['sec_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="timeline_title" value="<?php echo htmlspecialchars((string)($guide_data['timeline_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['sec_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <textarea class="form-control" name="timeline_desc" rows="2" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars((string)($guide_data['timeline_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>

                    <div id="guideTimelineContainer" class="d-flex flex-column gap-3">
                        <?php
                        $rawStepsList = $guide_data['timeline_steps'] ?? ($guide_data['steps'] ?? []);
                        if (!empty($rawStepsList) && is_array($rawStepsList)):
                        ?>
                            <?php foreach (array_values($rawStepsList) as $index => $step): ?>
                                <?php
                                    if (!is_array($step)) continue;
                                    $stepIconVal  = (string)($sharedStepImgs[$index] ?? ($step['icon'] ?? ''));
                                    $stepOrderVal = (string)($step['order'] ?? $index);
                                ?>
                                <div class="p-3 shadow-sm guide-timeline-row-item" id="guide_step_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-step-title" name="timeline[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_sub_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-step-subtitle" name="timeline[<?php echo (int)$index; ?>][subtitle]" value="<?php echo htmlspecialchars((string)($step['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-9 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-step-desc" name="timeline[<?php echo (int)$index; ?>][desc]" value="<?php echo htmlspecialchars((string)($step['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="col-md-3 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_order_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="number" class="form-control guide-step-order" name="timeline[<?php echo (int)$index; ?>][order]" value="<?php echo htmlspecialchars($stepOrderVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-11 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_icon_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($stepIconVal !== ''): ?>
                                                    <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                                        <img src="<?php echo htmlspecialchars($resolveModalImageUrl($stepIconVal, 'assets/img/vector/Grouptime' . ($index + 1) . '.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Step icon" class="rounded-2" style="width: 40px; height: 40px; object-fit: contain;">
                                                    </div>
                                                <?php endif; ?>
                                                <input type="file" class="form-control guide-step-file" name="timeline_icon_<?php echo (int)$index; ?>" accept="image/*">
                                            </div>
                                        </div>
                                        <input type="hidden" class="guide-step-old-icon" name="timeline[<?php echo (int)$index; ?>][old_icon]" value="<?php echo htmlspecialchars($stepIconVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        <div class="col-1 text-center pb-1">
                                            <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('guide_step_row_<?php echo (int)$index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <button type="button" class="btn w-100 mt-3 py-3" id="addGuideTimelineBtn" style="background: #ffffff; border: 2px dashed #cbd5e1; color: #2563eb; font-weight: 600; border-radius: 14px; transition: 0.2s;">
                        <i class="bi bi-plus-circle <?php echo $is_rtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($mTxt['tl_add_btn'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideTimelineForm" class="btn-premium"><?php echo htmlspecialchars($lang['save_changes'] ?? $mTxt['save_changes'], ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal"><?php echo htmlspecialchars($lang['cancel'] ?? $mTxt['cancel'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const guideModalTxt = <?php echo json_encode($mTxt, JSON_UNESCAPED_UNICODE); ?>;
    const guideActiveLang = <?php echo json_encode($current_lang, JSON_UNESCAPED_UNICODE); ?>;
    const guideCsrfToken = <?php echo json_encode($csrf_token, JSON_UNESCAPED_UNICODE); ?>;

    window.GUIDE_BLOG2_MODAL_TXT = Object.assign({}, window.GUIDE_BLOG2_MODAL_TXT || {}, guideModalTxt);
    window.GUIDE_BLOG2_ACTIVE_LANG = guideActiveLang;
    window.GUIDE_BLOG2_CSRF_TOKEN = guideCsrfToken;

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
                || window.GUIDE_BLOG2_MODAL_TXT
                || window.GUIDE_BLOG1_MODAL_TXT
                || window.EDU_MODAL_TXT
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

    function addGuideNoteRow() {
        const container = document.getElementById('guideNotesContainer');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.guide-note-row-item').length;
        const rowUid = Date.now() + '_' + nextIdx;

        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-note-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'note_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.note_item_ttl)}</label>
                    <input type="text" class="form-control guide-note-title" name="services_advice_points[${nextIdx}][title]">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.note_item_txt)}</label>
                    <textarea class="form-control guide-note-text" name="services_advice_points[${nextIdx}][desc]" rows="2" style="height: auto; padding: 12px 16px;"></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="button" class="btn-icon-trash" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(guideModalTxt.delete_item)}">
                    <i class="bi bi-trash"></i>
                </button>
            </div>`;
        container.appendChild(div);
    }

    function addGuideWhyRow() {
        const container = document.getElementById('guideWhyContainer');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.guide-why-row-item').length;
        const rowUid = Date.now() + '_' + nextIdx;

        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-why-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'why_card_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.card_title_lbl)}</label>
                    <input type="text" class="form-control guide-why-title" name="why_cards[${nextIdx}][title]">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.card_text_lbl)}</label>
                    <input type="text" class="form-control guide-why-text" name="why_cards[${nextIdx}][text]">
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.card_img_lbl)}</label>
                    <input type="file" class="form-control guide-why-file" name="why_img_${nextIdx}" accept="image/*">
                </div>
                <input type="hidden" class="guide-why-old-img" name="why_cards[${nextIdx}][old_img]" value="">
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(guideModalTxt.delete_item)}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`;
        container.appendChild(div);
    }

    function addGuideTimelineRow() {
        const container = document.getElementById('guideTimelineContainer');
        if (!container) return;

        const currentRows = container.querySelectorAll('.guide-timeline-row-item').length;
        if (currentRows >= 6) {
            window.showNotification(guideModalTxt.max_steps_warn, 'warning', guideModalTxt);
            return;
        }

        const rowUid = Date.now() + '_' + currentRows;
        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-timeline-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'guide_step_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_title_lbl)}</label>
                    <input type="text" class="form-control guide-step-title" name="timeline[${currentRows}][title]">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_sub_lbl)}</label>
                    <input type="text" class="form-control guide-step-subtitle" name="timeline[${currentRows}][subtitle]">
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-md-9">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_desc_lbl)}</label>
                    <input type="text" class="form-control guide-step-desc" name="timeline[${currentRows}][desc]">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_order_lbl)}</label>
                    <input type="number" class="form-control guide-step-order" name="timeline[${currentRows}][order]" value="${currentRows}">
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_icon_lbl)}</label>
                    <input type="file" class="form-control guide-step-file" name="timeline_icon_${currentRows}" accept="image/*">
                </div>
                <input type="hidden" class="guide-step-old-icon" name="timeline[${currentRows}][old_icon]" value="">
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(guideModalTxt.delete_item)}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`;
        container.appendChild(div);
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('addGuideNoteBtn')?.addEventListener('click', addGuideNoteRow);
        document.getElementById('addGuideWhyBtn')?.addEventListener('click', addGuideWhyRow);
        document.getElementById('addGuideTimelineBtn')?.addEventListener('click', addGuideTimelineRow);

        const guideFormIds = new Set([
            'guideHeroForm',
            'guideMainForm',
            'guideNotesForm',
            'guideWhyForm',
            'guideTimelineForm'
        ]);

        document.addEventListener('submit', async function(e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !guideFormIds.has(form.id)) {
                return;
            }

            e.preventDefault();
            e.stopImmediatePropagation();

            if (form.dataset.submitting === 'true') return;
            form.dataset.submitting = 'true';

            const submitBtn = document.querySelector(`button[form="${form.id}"][type="submit"]`)
                || form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            form.querySelectorAll('.guide-note-row-item').forEach((row, index) => {
                const titleInput = row.querySelector('.guide-note-title');
                const textInput  = row.querySelector('.guide-note-text');
                if (titleInput) titleInput.name = `services_advice_points[${index}][title]`;
                if (textInput)  textInput.name  = `services_advice_points[${index}][desc]`;
            });

            form.querySelectorAll('.guide-why-row-item').forEach((row, index) => {
                const titleInput  = row.querySelector('.guide-why-title');
                const textInput   = row.querySelector('.guide-why-text');
                const fileInput   = row.querySelector('.guide-why-file');
                const oldImgInput = row.querySelector('.guide-why-old-img');

                if (titleInput)  titleInput.name  = `why_cards[${index}][title]`;
                if (textInput)   textInput.name   = `why_cards[${index}][text]`;
                if (fileInput)   fileInput.name   = `why_img_${index}`;
                if (oldImgInput) oldImgInput.name = `why_cards[${index}][old_img]`;
            });

            form.querySelectorAll('.guide-timeline-row-item').forEach((row, index) => {
                const titleInput    = row.querySelector('.guide-step-title');
                const subtitleInput = row.querySelector('.guide-step-subtitle');
                const descInput     = row.querySelector('.guide-step-desc');
                const orderInput    = row.querySelector('.guide-step-order');
                const fileInput     = row.querySelector('.guide-step-file');
                const oldIconInput  = row.querySelector('.guide-step-old-icon');

                if (titleInput)    titleInput.name    = `timeline[${index}][title]`;
                if (subtitleInput) subtitleInput.name = `timeline[${index}][subtitle]`;
                if (descInput)     descInput.name     = `timeline[${index}][desc]`;
                if (orderInput)    orderInput.name    = `timeline[${index}][order]`;
                if (fileInput)     fileInput.name     = `timeline_icon_${index}`;
                if (oldIconInput)  oldIconInput.name  = `timeline[${index}][old_icon]`;
            });

            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || formData.get('csrf_token')
                || guideCsrfToken;

            formData.set('csrf_token', csrfToken);
            if (!formData.get('lang')) {
                formData.set('lang', guideActiveLang);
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
                    window.showNotification(guideModalTxt.invalid_resp, 'danger', guideModalTxt);
                    form.dataset.submitting = 'false';
                    if (submitBtn) submitBtn.disabled = false;
                    return;
                }

                if (data.success || data.status === 'success') {
                    window.showNotification(guideModalTxt.save_success, 'success', guideModalTxt);
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    window.showNotification(guideModalTxt.save_error + (data.message || ''), 'danger', guideModalTxt);
                    form.dataset.submitting = 'false';
                    if (submitBtn) submitBtn.disabled = false;
                }
            } catch (err) {
                console.error('Fetch Error:', err);
                window.showNotification(guideModalTxt.network_error, 'danger', guideModalTxt);
                form.dataset.submitting = 'false';
                if (submitBtn) submitBtn.disabled = false;
            }
        }, true);
    });
})();
</script>
