<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Blog 1 Admin Modals (Gold Standard Security, Multilingual & AJAX)
 * متطابق مع قواعد السكربت والستايل في admin_edu_modals.php ومخصّص لأقسام المقال الأول.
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
$rawLang = (string)($current_lang ?? ($_SESSION['site_lang'] ?? ($_GET['lang'] ?? 'de')));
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

if (empty($csrf_token) || !is_string($csrf_token)) {
    if (class_exists('\App\Core\Security') && method_exists('\App\Core\Security', 'generateCsrfToken')) {
        $csrf_token = (string)\App\Core\Security::generateCsrfToken();
    } elseif (!empty($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])) {
        $csrf_token = $_SESSION['csrf_token'];
    } else {
        $csrf_token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $csrf_token;
    }
}

$modalI18n = [
    'de' => [
        'save_success'   => 'Änderungen erfolgreich gespeichert. Seite wird neu geladen...',
        'save_error'     => 'Speichern fehlgeschlagen: ',
        'invalid_resp'   => 'Unerwartete Serverantwort.',
        'network_error'  => 'Netzwerkfehler. Bitte versuchen Sie es später erneut.',
        'success_title'  => 'Erfolgreich!',
        'error_title'    => 'Fehler!',
        'warning_title'  => 'Hinweis',
        'hero_modal_ttl' => 'Titelbild bearbeiten',
        'hero_img_lbl'   => 'Titelbild (Hero Image)',
        'hero_pos_lbl'   => 'Bildposition (Background Position)',
        'main_modal_ttl' => 'Haupttitel & Beschreibung bearbeiten',
        'main_title_lbl' => 'Haupttitel',
        'main_desc_lbl'  => 'Hauptbeschreibung',
        'notes_modal_ttl'=> 'Wichtige Hinweise bearbeiten',
        'notes_ttl_lbl'  => 'Bereichstitel Hinweise',
        'note_item_ttl'  => 'Hinweistitel',
        'note_item_txt'  => 'Hinweistext',
        'note_add_btn'   => 'Hinweis hinzufügen',
        'why_modal_ttl'  => 'Warum in Deutschland studieren? bearbeiten',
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
        'hero_modal_ttl' => 'Edit Hero Image',
        'hero_img_lbl'   => 'Hero Image',
        'hero_pos_lbl'   => 'Background Position',
        'main_modal_ttl' => 'Edit Main Title & Description',
        'main_title_lbl' => 'Main Title',
        'main_desc_lbl'  => 'Main Description',
        'notes_modal_ttl'=> 'Edit Important Notes',
        'notes_ttl_lbl'  => 'Notes Section Title',
        'note_item_ttl'  => 'Note Title',
        'note_item_txt'  => 'Note Text',
        'note_add_btn'   => 'Add Note',
        'why_modal_ttl'  => 'Edit Why Study in Germany?',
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
        'hero_modal_ttl' => 'تعديل صورة الغلاف الرئيسية',
        'hero_img_lbl'   => 'صورة الغلاف (Hero Image)',
        'hero_pos_lbl'   => 'موضع الصورة (Background Position)',
        'main_modal_ttl' => 'تعديل العنوان الرئيسي والوصف',
        'main_title_lbl' => 'العنوان الرئيسي (Main Title)',
        'main_desc_lbl'  => 'الوصف الرئيسي (Main Description)',
        'notes_modal_ttl'=> 'تعديل قسم الملاحظات الهامة',
        'notes_ttl_lbl'  => 'عنوان قسم الملاحظات',
        'note_item_ttl'  => 'عنوان الملاحظة',
        'note_item_txt'  => 'نص الملاحظة',
        'note_add_btn'   => 'إضافة ملاحظة جديدة',
        'why_modal_ttl'  => 'تعديل قسم لماذا الدراسة في ألمانيا؟',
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
        'step_icon_lbl'  => 'أيقونة الخطوة',
        'tl_add_btn'     => 'إضافة خطوة جديدة',
        'delete_item'    => 'حذف',
        'save_changes'   => 'حفظ التغييرات',
        'cancel'         => 'إلغاء',
    ],
];
$mTxt = $modalI18n[$current_lang];

$guide_data = is_array($guide_data ?? null) ? $guide_data : [];
$sharedWhyImgs = is_array($sharedWhyImgs ?? null)
    ? $sharedWhyImgs
    : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []);

$modalHeroImg = (string)($sharedHeroImg ?? ($guide_data['hero_img'] ?? ''));
$modalHeroPos = (string)($sharedHeroPos ?? ($guide_data['hero_position'] ?? 'center center'));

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
    <div class="modal-dialog modal-lg">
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
                    <input type="hidden" name="action" value="update_guide_blog1_hero">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3">
                            <div class="col-12 <?php echo $modal_align; ?>">
                                <label class="small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['hero_img_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($modalHeroImg !== ''): ?>
                                        <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                            <img src="<?php echo htmlspecialchars(get_image_url($modalHeroImg, 'assets/img/home/image(0).jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Hero" class="rounded-2" style="width: 40px; height: 40px; object-fit: cover;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" name="guide_hero_img" accept="image/*">
                                </div>
                                <input type="hidden" name="old_guide_hero_img" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-12 <?php echo $modal_align; ?>">
                                <label class="small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['hero_pos_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <select class="form-select" name="hero_position">
                                    <?php foreach ($positions as $posVal => $posLabel): ?>
                                        <option value="<?php echo htmlspecialchars($posVal, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($modalHeroPos === $posVal) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($posLabel, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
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
    <div class="modal-dialog modal-lg">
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
                    <input type="hidden" name="action" value="update_guide_blog1_main">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3">
                            <div class="col-12 <?php echo $modal_align; ?>">
                                <label class="small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['main_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <input type="text" class="form-control" name="main_title" value="<?php echo htmlspecialchars((string)($guide_data['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-12 <?php echo $modal_align; ?>">
                                <label class="small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['main_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <textarea class="form-control" name="main_desc" rows="4" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars((string)($guide_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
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

<!-- 3. Modal: تعديل الملاحظات (Notes) -->
<div class="modal fade custom-modal" id="guideNotesModal" tabindex="-1" aria-hidden="true" dir="<?php echo $modal_dir; ?>">
    <div class="modal-dialog modal-lg">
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
                    <input type="hidden" name="action" value="update_guide_blog1_notes">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="targetLang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-0 <?php echo $modal_align; ?>">
                            <label class="form-label small fw-bold mb-1 text-secondary"><?php echo htmlspecialchars($mTxt['notes_ttl_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                            <input type="text" class="form-control" name="notes_title" value="<?php echo htmlspecialchars((string)($guide_data['notes_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>

                    <div id="guideNotesContainer" class="d-flex flex-column gap-3">
                        <?php if (!empty($guide_data['notes_items']) && is_array($guide_data['notes_items'])): ?>
                            <?php foreach (array_values($guide_data['notes_items']) as $index => $item): ?>
                                <?php if (!is_array($item)) continue; ?>
                                <div class="p-3 shadow-sm guide-note-row-item" id="note_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                    <div class="row g-2 mb-3">
                                        <div class="col-12 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['note_item_ttl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-note-title" name="notes[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="col-12 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['note_item_txt'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <textarea class="form-control guide-note-text" name="notes[<?php echo (int)$index; ?>][text]" rows="2" style="height: auto; padding: 12px 16px;"><?php echo htmlspecialchars((string)($item['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('note_row_<?php echo (int)$index; ?>')" title="<?php echo htmlspecialchars($mTxt['delete_item'], ENT_QUOTES, 'UTF-8'); ?>"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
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

<!-- 4. Modal: تعديل بطاقات لماذا الدراسة (Why Cards) -->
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
                    <input type="hidden" name="action" value="update_guide_blog1_why">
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
                        <?php if (!empty($guide_data['why_cards']) && is_array($guide_data['why_cards'])): ?>
                            <?php foreach (array_values($guide_data['why_cards']) as $index => $card): ?>
                                <?php
                                    if (!is_array($card)) continue;
                                    $cardImgVal = (string)($card['img'] ?? ($sharedWhyImgs[$index] ?? ''));
                                ?>
                                <div class="p-3 shadow-sm guide-why-row-item" id="why_card_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_title_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-why-title" name="why_cards[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="col-md-6 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_text_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-why-text" name="why_cards[<?php echo (int)$index; ?>][text]" value="<?php echo htmlspecialchars((string)($card['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-11 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['card_img_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($cardImgVal !== ''): ?>
                                                    <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                                        <img src="<?php echo htmlspecialchars(get_image_url($cardImgVal, 'assets/img/education/edu-services1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Card icon" class="rounded-2" style="width: 40px; height: 40px; object-fit: contain;">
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
                    <input type="hidden" name="action" value="update_guide_blog1_timeline">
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
                        <?php if (!empty($guide_data['timeline_steps']) && is_array($guide_data['timeline_steps'])): ?>
                            <?php foreach (array_values($guide_data['timeline_steps']) as $index => $step): ?>
                                <?php
                                    if (!is_array($step)) continue;
                                    $stepIconVal = (string)($step['icon'] ?? '');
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
                                        <div class="col-12 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_desc_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <input type="text" class="form-control guide-step-desc" name="timeline[<?php echo (int)$index; ?>][desc]" value="<?php echo htmlspecialchars((string)($step['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-11 <?php echo $modal_align; ?>">
                                            <label class="form-label fw-semibold small text-secondary"><?php echo htmlspecialchars($mTxt['step_icon_lbl'], ENT_QUOTES, 'UTF-8'); ?></label>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($stepIconVal !== ''): ?>
                                                    <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                                        <img src="<?php echo htmlspecialchars(get_image_url($stepIconVal, 'assets/img/vector/Grouptime' . ($index + 1) . '.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Step icon" class="rounded-2" style="width: 40px; height: 40px; object-fit: contain;">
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

    window.GUIDE_BLOG1_MODAL_TXT = Object.assign({}, window.GUIDE_BLOG1_MODAL_TXT || {}, guideModalTxt);
    window.GUIDE_BLOG1_ACTIVE_LANG = guideActiveLang;
    window.GUIDE_BLOG1_CSRF_TOKEN = guideCsrfToken;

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
                    <input type="text" class="form-control guide-note-title" name="notes[${nextIdx}][title]">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.note_item_txt)}</label>
                    <textarea class="form-control guide-note-text" name="notes[${nextIdx}][text]" rows="2" style="height: auto; padding: 12px 16px;"></textarea>
                </div>
            </div>
            <div class="text-end">
                <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${escapeHtml(div.id)}')" title="${escapeHtml(guideModalTxt.delete_item)}">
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
        const nextIdx = container.querySelectorAll('.guide-timeline-row-item').length;
        const rowUid = Date.now() + '_' + nextIdx;

        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-timeline-row-item mb-3';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'guide_step_row_' + rowUid;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_title_lbl)}</label>
                    <input type="text" class="form-control guide-step-title" name="timeline[${nextIdx}][title]">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_sub_lbl)}</label>
                    <input type="text" class="form-control guide-step-subtitle" name="timeline[${nextIdx}][subtitle]">
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_desc_lbl)}</label>
                    <input type="text" class="form-control guide-step-desc" name="timeline[${nextIdx}][desc]">
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">${escapeHtml(guideModalTxt.step_icon_lbl)}</label>
                    <input type="file" class="form-control guide-step-file" name="timeline_icon_${nextIdx}" accept="image/*">
                </div>
                <input type="hidden" class="guide-step-old-icon" name="timeline[${nextIdx}][old_icon]" value="">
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
                if (titleInput) titleInput.name = `notes[${index}][title]`;
                if (textInput)  textInput.name  = `notes[${index}][text]`;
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
                const fileInput     = row.querySelector('.guide-step-file');
                const oldIconInput  = row.querySelector('.guide-step-old-icon');

                if (titleInput)    titleInput.name    = `timeline[${index}][title]`;
                if (subtitleInput) subtitleInput.name = `timeline[${index}][subtitle]`;
                if (descInput)     descInput.name     = `timeline[${index}][desc]`;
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
