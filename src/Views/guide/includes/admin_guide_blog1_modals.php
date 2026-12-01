<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Blog 1 Admin Modals (Gold Standard MVC & Security Hardened)
 * يُضمّن فقط عندما يكون المستخدم مشرفاً مسجلاً ($is_admin === true).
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
$current_lang = $current_lang ?? (function_exists('get_current_lang') ? get_current_lang() : ($_SESSION['site_lang'] ?? 'de'));
if (!in_array($current_lang, $supported_langs, true)) {
    $current_lang = 'de';
}
$current_dir = $current_dir ?? (($current_lang === 'ar') ? 'rtl' : 'ltr');

$guide_data = is_array($guide_data ?? null) ? $guide_data : [];
$sharedWhyImgs = is_array($sharedWhyImgs ?? null)
    ? $sharedWhyImgs
    : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []);

$modalHeroImg = (string)($sharedHeroImg ?? ($guide_data['hero_img'] ?? ''));
$modalHeroPos = (string)($sharedHeroPos ?? ($guide_data['hero_position'] ?? 'center center'));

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

$resolveModalImg = static function (?string $path, string $fallback = ''): string {
    $raw = trim((string)($path ?? ''));
    if ($raw === '') {
        return $fallback !== '' && function_exists('get_image_url') ? get_image_url($fallback) : $fallback;
    }
    if (function_exists('get_image_url')) {
        return get_image_url($raw, $fallback);
    }
    return $raw;
};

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
<div class="modal fade custom-modal" id="guideHeroModal" tabindex="-1" aria-hidden="true" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-image text-primary"></i> تعديل صورة الغلاف الرئيسية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideHeroForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog1_hero">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">صورة الغلاف (Hero Image)</label>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($modalHeroImg !== ''): ?>
                                        <div class="p-1 bg-light rounded-3 border d-flex align-items-center justify-content-center" style="flex-shrink: 0;">
                                            <img src="<?php echo htmlspecialchars($resolveModalImg($modalHeroImg, 'assets/img/home/image(0).jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Hero" class="rounded-2" style="width: 40px; height: 40px; object-fit: cover;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" name="guide_hero_img" accept="image/*">
                                </div>
                                <input type="hidden" name="old_guide_hero_img" value="<?php echo htmlspecialchars($modalHeroImg, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">موضع الصورة (Background Position)</label>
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
                <button type="submit" form="guideHeroForm" class="btn-premium">حفظ التغييرات</button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal: تعديل العنوان الرئيسي والوصف (Main Content) -->
<div class="modal fade custom-modal" id="guideMainModal" tabindex="-1" aria-hidden="true" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-card-heading text-primary"></i> تعديل العنوان الرئيسي والوصف</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideMainForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_guide_blog1_main">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">العنوان الرئيسي (Main Title)</label>
                                <input type="text" class="form-control" name="main_title" value="<?php echo htmlspecialchars((string)($guide_data['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">الوصف الرئيسي (Main Description)</label>
                                <textarea class="form-control" name="main_desc" rows="4" style="height: auto;"><?php echo htmlspecialchars((string)($guide_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideMainForm" class="btn-premium">حفظ التغييرات</button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<!-- 3. Modal: تعديل الملاحظات (Notes) -->
<div class="modal fade custom-modal" id="guideNotesModal" tabindex="-1" aria-hidden="true" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-journal-text text-primary"></i> تعديل قسم الملاحظات الهامة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideNotesForm" class="admin-settings-form">
                    <input type="hidden" name="action" value="update_guide_blog1_notes">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="mb-3">
                            <label class="small fw-bold mb-1 text-secondary">عنوان قسم الملاحظات</label>
                            <input type="text" class="form-control" name="notes_title" value="<?php echo htmlspecialchars((string)($guide_data['notes_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <hr class="my-4">

                        <label class="small fw-bold mb-2 text-secondary">عناصر الملاحظات</label>
                        <div id="guideNotesContainer" class="d-flex flex-column gap-3">
                            <?php if (!empty($guide_data['notes_items']) && is_array($guide_data['notes_items'])): ?>
                                <?php foreach (array_values($guide_data['notes_items']) as $index => $item): ?>
                                    <?php if (!is_array($item)) continue; ?>
                                    <div class="p-3 shadow-sm guide-note-row-item" id="note_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                        <div class="row g-2 mb-3">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-secondary">عنوان الملاحظة</label>
                                                <input type="text" class="form-control guide-note-title" name="notes[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="عنوان الملاحظة">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-secondary">نص الملاحظة</label>
                                                <textarea class="form-control guide-note-text" name="notes[<?php echo (int)$index; ?>][text]" rows="2" style="height: auto;" placeholder="النص"><?php echo htmlspecialchars((string)($item['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('note_row_<?php echo (int)$index; ?>')" title="حذف الملاحظة"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100 py-2 rounded-3 fw-bold" onclick="addGuideNoteRow()">
                                <i class="bi bi-plus-circle me-1"></i> إضافة ملاحظة جديدة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideNotesForm" class="btn-premium">حفظ التغييرات</button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<!-- 4. Modal: تعديل بطاقات لماذا الدراسة (Why Cards) -->
<div class="modal fade custom-modal" id="guideWhyModal" tabindex="-1" aria-hidden="true" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-grid text-primary"></i> تعديل قسم لماذا الدراسة في ألمانيا؟</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideWhyForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog1_why">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">عنوان القسم</label>
                                <input type="text" class="form-control" name="why_title" value="<?php echo htmlspecialchars((string)($guide_data['why_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">وصف القسم</label>
                                <textarea class="form-control" name="why_desc" rows="3" style="height: auto;"><?php echo htmlspecialchars((string)($guide_data['why_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <label class="small fw-bold mb-2 text-secondary">بطاقات الميزات</label>
                        <div id="guideWhyContainer" class="d-flex flex-column gap-3">
                            <?php if (!empty($guide_data['why_cards']) && is_array($guide_data['why_cards'])): ?>
                                <?php foreach (array_values($guide_data['why_cards']) as $index => $card): ?>
                                    <?php
                                        if (!is_array($card)) continue;
                                        $cardImgVal = (string)($card['img'] ?? ($sharedWhyImgs[$index] ?? ''));
                                    ?>
                                    <div class="p-3 shadow-sm guide-why-row-item" id="why_card_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small text-secondary">عنوان البطاقة</label>
                                                <input type="text" class="form-control guide-why-title" name="why_cards[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="العنوان">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small text-secondary">محتوى البطاقة</label>
                                                <input type="text" class="form-control guide-why-text" name="why_cards[<?php echo (int)$index; ?>][text]" value="<?php echo htmlspecialchars((string)($card['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="الوصف">
                                            </div>
                                        </div>
                                        <div class="row g-2 align-items-end">
                                            <div class="col-11">
                                                <label class="form-label fw-semibold small text-secondary">أيقونة البطاقة</label>
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <?php if ($cardImgVal !== ''): ?>
                                                        <img src="<?php echo htmlspecialchars($resolveModalImg($cardImgVal, 'assets/img/education/edu-services1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Card icon" class="rounded" style="width: 30px; height: 30px; object-fit: cover;">
                                                    <?php endif; ?>
                                                    <input type="file" class="form-control guide-why-file" name="why_img_<?php echo (int)$index; ?>" accept="image/*">
                                                </div>
                                            </div>
                                            <input type="hidden" class="guide-why-old-img" name="why_cards[<?php echo (int)$index; ?>][old_img]" value="<?php echo htmlspecialchars($cardImgVal, ENT_QUOTES, 'UTF-8'); ?>">
                                            <div class="col-1 text-center pb-1">
                                                <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('why_card_row_<?php echo (int)$index; ?>')" title="حذف"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100 py-2 rounded-3 fw-bold" onclick="addGuideWhyCardRow()">
                                <i class="bi bi-plus-circle me-1"></i> إضافة بطاقة جديدة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideWhyForm" class="btn-premium">حفظ التغييرات</button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<!-- 5. Modal: تعديل التايم لاين / الخطوات (Timeline) -->
<div class="modal fade custom-modal" id="guideTimelineModal" tabindex="-1" aria-hidden="true" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-list-ol text-primary"></i> تعديل خطوات الرحلة (Timeline)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="guideTimelineForm" class="admin-settings-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_guide_blog1_timeline">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="p-4 shadow-sm mb-4" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;">
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">عنوان القسم</label>
                                <input type="text" class="form-control" name="timeline_title" value="<?php echo htmlspecialchars((string)($guide_data['timeline_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold mb-1 text-secondary">وصف القسم</label>
                                <textarea class="form-control" name="timeline_desc" rows="3" style="height: auto;"><?php echo htmlspecialchars((string)($guide_data['timeline_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <label class="small fw-bold mb-2 text-secondary">الخطوات</label>
                        <div id="guideTimelineContainer" class="d-flex flex-column gap-3">
                            <?php if (!empty($guide_data['timeline_steps']) && is_array($guide_data['timeline_steps'])): ?>
                                <?php foreach (array_values($guide_data['timeline_steps']) as $index => $step): ?>
                                    <?php
                                        if (!is_array($step)) continue;
                                        $stepIconVal = (string)($step['icon'] ?? '');
                                    ?>
                                    <div class="p-3 shadow-sm guide-timeline-row-item" id="guide_step_row_<?php echo (int)$index; ?>" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small text-secondary">عنوان الخطوة</label>
                                                <input type="text" class="form-control guide-step-title" name="timeline[<?php echo (int)$index; ?>][title]" value="<?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="العنوان">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small text-secondary">العنوان الفرعي</label>
                                                <input type="text" class="form-control guide-step-subtitle" name="timeline[<?php echo (int)$index; ?>][subtitle]" value="<?php echo htmlspecialchars((string)($step['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="فرعي">
                                            </div>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-secondary">الوصف التفصيلي</label>
                                                <input type="text" class="form-control guide-step-desc" name="timeline[<?php echo (int)$index; ?>][desc]" value="<?php echo htmlspecialchars((string)($step['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="الوصف">
                                            </div>
                                        </div>
                                        <div class="row g-2 align-items-end">
                                            <div class="col-11">
                                                <label class="form-label fw-semibold small text-secondary">أيقونة الخطوة</label>
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <?php if ($stepIconVal !== ''): ?>
                                                        <img src="<?php echo htmlspecialchars($resolveModalImg($stepIconVal, 'assets/img/vector/Grouptime1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Step icon" class="rounded" style="width: 30px; height: 30px; object-fit: cover;">
                                                    <?php endif; ?>
                                                    <input type="file" class="form-control guide-step-file" name="timeline_icon_<?php echo (int)$index; ?>" accept="image/*">
                                                </div>
                                            </div>
                                            <input type="hidden" class="guide-step-old-icon" name="timeline[<?php echo (int)$index; ?>][old_icon]" value="<?php echo htmlspecialchars($stepIconVal, ENT_QUOTES, 'UTF-8'); ?>">
                                            <div class="col-1 text-center pb-1">
                                                <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('guide_step_row_<?php echo (int)$index; ?>')" title="حذف"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100 py-2 rounded-3 fw-bold" onclick="addGuideTimelineRow()">
                                <i class="bi bi-plus-circle me-1"></i> إضافة خطوة جديدة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="guideTimelineForm" class="btn-premium">حفظ التغييرات</button>
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__guideBlog1ModalsInitialized) {
        return;
    }
    window.__guideBlog1ModalsInitialized = true;

    window.removeRow = function(rowId) {
        const row = document.getElementById(rowId);
        if (row) {
            row.remove();
        }
    };

    window.addGuideNoteRow = function() {
        const container = document.getElementById('guideNotesContainer');
        if (!container) return;
        const count = container.querySelectorAll('.guide-note-row-item').length;
        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-note-row-item';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'note_row_' + Date.now() + '_' + count;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">عنوان الملاحظة</label>
                    <input type="text" class="form-control guide-note-title" name="notes[${count}][title]" placeholder="عنوان الملاحظة">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">نص الملاحظة</label>
                    <textarea class="form-control guide-note-text" name="notes[${count}][text]" rows="2" style="height: auto;" placeholder="النص"></textarea>
                </div>
            </div>
            <div class="text-end">
                <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${div.id}')" title="حذف الملاحظة"><i class="bi bi-trash"></i></button>
            </div>`;
        container.appendChild(div);
    };

    window.addGuideWhyCardRow = function() {
        const container = document.getElementById('guideWhyContainer');
        if (!container) return;
        const count = container.querySelectorAll('.guide-why-row-item').length;
        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-why-row-item';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'why_card_row_' + Date.now() + '_' + count;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">عنوان البطاقة</label>
                    <input type="text" class="form-control guide-why-title" name="why_cards[${count}][title]" placeholder="العنوان">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">محتوى البطاقة</label>
                    <input type="text" class="form-control guide-why-text" name="why_cards[${count}][text]" placeholder="الوصف">
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">أيقونة البطاقة</label>
                    <input type="file" class="form-control guide-why-file" name="why_img_${count}" accept="image/*">
                </div>
                <input type="hidden" class="guide-why-old-img" name="why_cards[${count}][old_img]" value="">
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${div.id}')" title="حذف"><i class="bi bi-trash"></i></button>
                </div>
            </div>`;
        container.appendChild(div);
    };

    window.addGuideTimelineRow = function() {
        const container = document.getElementById('guideTimelineContainer');
        if (!container) return;
        const count = container.querySelectorAll('.guide-timeline-row-item').length;
        const div = document.createElement('div');
        div.className = 'p-3 shadow-sm guide-timeline-row-item';
        div.style.cssText = 'background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0 !important;';
        div.id = 'guide_step_row_' + Date.now() + '_' + count;
        div.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">عنوان الخطوة</label>
                    <input type="text" class="form-control guide-step-title" name="timeline[${count}][title]" placeholder="العنوان">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">العنوان الفرعي</label>
                    <input type="text" class="form-control guide-step-subtitle" name="timeline[${count}][subtitle]" placeholder="فرعي">
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small text-secondary">الوصف التفصيلي</label>
                    <input type="text" class="form-control guide-step-desc" name="timeline[${count}][desc]" placeholder="الوصف">
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-11">
                    <label class="form-label fw-semibold small text-secondary">أيقونة الخطوة</label>
                    <input type="file" class="form-control guide-step-file" name="timeline_icon_${count}" accept="image/*">
                </div>
                <input type="hidden" class="guide-step-old-icon" name="timeline[${count}][old_icon]" value="">
                <div class="col-1 text-center pb-1">
                    <button type="button" class="btn-icon-trash mx-auto" onclick="removeRow('${div.id}')" title="حذف"><i class="bi bi-trash"></i></button>
                </div>
            </div>`;
        container.appendChild(div);
    };

    const notifyAdmin = function(message, type) {
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type);
        } else if (type === 'danger') {
            alert(message);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('#guideHeroForm, #guideMainForm, #guideNotesForm, #guideWhyForm, #guideTimelineForm');

        forms.forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                this.querySelectorAll('.guide-note-row-item').forEach(function(row, index) {
                    const titleInput = row.querySelector('.guide-note-title');
                    const textInput = row.querySelector('.guide-note-text');
                    if (titleInput) titleInput.name = `notes[${index}][title]`;
                    if (textInput) textInput.name = `notes[${index}][text]`;
                });

                this.querySelectorAll('.guide-why-row-item').forEach(function(row, index) {
                    const titleInput = row.querySelector('.guide-why-title');
                    const textInput = row.querySelector('.guide-why-text');
                    const fileInput = row.querySelector('.guide-why-file');
                    const oldImgInput = row.querySelector('.guide-why-old-img');
                    if (titleInput) titleInput.name = `why_cards[${index}][title]`;
                    if (textInput) textInput.name = `why_cards[${index}][text]`;
                    if (fileInput) fileInput.name = `why_img_${index}`;
                    if (oldImgInput) oldImgInput.name = `why_cards[${index}][old_img]`;
                });

                this.querySelectorAll('.guide-timeline-row-item').forEach(function(row, index) {
                    const titleInput = row.querySelector('.guide-step-title');
                    const subtitleInput = row.querySelector('.guide-step-subtitle');
                    const descInput = row.querySelector('.guide-step-desc');
                    const fileInput = row.querySelector('.guide-step-file');
                    const oldIconInput = row.querySelector('.guide-step-old-icon');
                    if (titleInput) titleInput.name = `timeline[${index}][title]`;
                    if (subtitleInput) subtitleInput.name = `timeline[${index}][subtitle]`;
                    if (descInput) descInput.name = `timeline[${index}][desc]`;
                    if (fileInput) fileInput.name = `timeline_icon_${index}`;
                    if (oldIconInput) oldIconInput.name = `timeline[${index}][old_icon]`;
                });

                const formData = new FormData(this);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                if (csrfToken && !formData.get('csrf_token')) {
                    formData.set('csrf_token', csrfToken);
                }

                const saveEndpoint = window.ADMIN_SETTINGS_SAVE_URL || 'index.php?url=admin/settings/save';

                fetch(saveEndpoint, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': String(formData.get('csrf_token') || csrfToken),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(function(response) {
                    return response.text();
                })
                .then(function(text) {
                    let data = null;
                    try {
                        data = JSON.parse(text);
                    } catch (parseErr) {
                        console.error('Invalid JSON response:', parseErr);
                        notifyAdmin('حدث خطأ غير متوقع في استجابة الخادم.', 'danger');
                        return;
                    }

                    if (data && data.success) {
                        notifyAdmin('تم حفظ التعديلات بنجاح، جاري تحديث الصفحة...', 'success');
                        setTimeout(function() {
                            window.location.reload();
                        }, 600);
                    } else {
                        notifyAdmin((data && data.message) ? data.message : 'تعذّر حفظ التعديلات.', 'danger');
                    }
                })
                .catch(function(err) {
                    console.error('Fetch Error:', err);
                    notifyAdmin('حدث خطأ أثناء الاتصال بالخادم، يرجى المحاولة لاحقاً.', 'danger');
                });
            });
        });
    });
})();
</script>
