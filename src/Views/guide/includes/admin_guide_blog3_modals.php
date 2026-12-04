<?php
declare(strict_types=1);

if (!defined('ALLOWED_ACCESS') || empty($is_admin) || $is_admin !== true) {
    return;
}

$modalLangs = ['ar', 'en', 'de'];
$activeModalLang = in_array($current_lang ?? 'ar', $modalLangs, true) ? (string)$current_lang : 'ar';
$csrfToken = function_exists('generate_csrf_token') ? (string)generate_csrf_token() : (string)($_SESSION['csrf_token'] ?? '');

$fullPagePayload = is_array($rawGuidePage ?? null) ? $rawGuidePage : [];
foreach ($modalLangs as $lg) {
    if (!isset($fullPagePayload[$lg]) || !is_array($fullPagePayload[$lg])) {
        $fullPagePayload[$lg] = ($lg === $activeModalLang && is_array($guide_data ?? null)) ? $guide_data : [];
    }
}
if (!isset($fullPagePayload['shared_hero_img']) || !is_string($fullPagePayload['shared_hero_img'])) {
    $fullPagePayload['shared_hero_img'] = (string)($sharedHeroImg ?? 'assets/img/guide/image.jpg');
}
if (!isset($fullPagePayload['shared_hero_position']) || !is_string($fullPagePayload['shared_hero_position'])) {
    $fullPagePayload['shared_hero_position'] = (string)($sharedHeroPos ?? 'center center');
}
if (!isset($fullPagePayload['shared_steps_img']) || !is_array($fullPagePayload['shared_steps_img'])) {
    $fullPagePayload['shared_steps_img'] = is_array($sharedStepImgs ?? null) ? $sharedStepImgs : [];
}

$activeLangData = $fullPagePayload[$activeModalLang];
$activeSteps = $activeLangData['timeline_steps'] ?? ($activeLangData['steps'] ?? ($activeLangData['items'] ?? []));
if (!is_array($activeSteps)) {
    $activeSteps = [];
}
$activeNotes = $activeLangData['notes_items'] ?? ($activeLangData['services_advice_points'] ?? []);
if (!is_array($activeNotes)) {
    $activeNotes = [];
}
?>

<!-- 1. Hero Modal -->
<div class="modal fade" id="guideHeroModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content guide-blog3-ajax-form" data-section="hero">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="page_key" value="guide_blog3">
        <div class="mb-3">
          <label class="form-label">Hero Image Path</label>
          <input type="text" class="form-control" name="shared_hero_img" value="<?php echo htmlspecialchars((string)$fullPagePayload['shared_hero_img'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Hero Position</label>
          <input type="text" class="form-control" name="shared_hero_position" value="<?php echo htmlspecialchars((string)$fullPagePayload['shared_hero_position'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        <button type="submit" class="btn btn-primary">حفظ</button>
      </div>
    </form>
  </div>
</div>

<!-- 2. Main Modal -->
<div class="modal fade" id="guideMainModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form class="modal-content guide-blog3-ajax-form" data-section="main">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo htmlspecialchars($txt['edit_main'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($activeModalLang); ?>)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="page_key" value="guide_blog3">
        <input type="hidden" name="lang" value="<?php echo htmlspecialchars($activeModalLang, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="mb-3">
          <label class="form-label">Main Title</label>
          <input type="text" class="form-control" name="main_title" value="<?php echo htmlspecialchars((string)($activeLangData['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Main Description</label>
          <textarea class="form-control" rows="4" name="main_desc"><?php echo htmlspecialchars((string)($activeLangData['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">CTA Title</label>
            <input type="text" class="form-control" name="cta_title" value="<?php echo htmlspecialchars((string)($activeLangData['cta_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          </div>
          <div class="col-md-5">
            <label class="form-label">CTA Text</label>
            <input type="text" class="form-control" name="cta_text" value="<?php echo htmlspecialchars((string)($activeLangData['cta_text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">CTA Link Label</label>
            <input type="text" class="form-control" name="cta_link_label" value="<?php echo htmlspecialchars((string)($activeLangData['cta_link_label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        <button type="submit" class="btn btn-primary">حفظ</button>
      </div>
    </form>
  </div>
</div>

<!-- 3. Notes Modal -->
<div class="modal fade" id="guideNotesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content guide-blog3-ajax-form" data-section="notes">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo htmlspecialchars($txt['edit_notes'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($activeModalLang); ?>)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="page_key" value="guide_blog3">
        <input type="hidden" name="lang" value="<?php echo htmlspecialchars($activeModalLang, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="mb-3">
          <label class="form-label">Notes Title</label>
          <input type="text" class="form-control" name="notes_title" value="<?php echo htmlspecialchars((string)($activeLangData['notes_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div id="guideBlog3NotesContainer" class="d-flex flex-column gap-3">
          <?php foreach ($activeNotes as $nIdx => $nItem):
            $nTitle = is_array($nItem) ? (string)($nItem['title'] ?? '') : '';
            $nText  = is_array($nItem) ? (string)($nItem['text'] ?? ($nItem['desc'] ?? '')) : (string)$nItem;
          ?>
            <div class="border rounded p-3 note-row">
              <div class="mb-2">
                <label class="form-label">Title #<?php echo (int)$nIdx + 1; ?></label>
                <input type="text" class="form-control note-title" value="<?php echo htmlspecialchars($nTitle, ENT_QUOTES, 'UTF-8'); ?>">
              </div>
              <div>
                <label class="form-label">Text #<?php echo (int)$nIdx + 1; ?></label>
                <textarea class="form-control note-text" rows="2"><?php echo htmlspecialchars($nText, ENT_QUOTES, 'UTF-8'); ?></textarea>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        <button type="submit" class="btn btn-primary">حفظ</button>
      </div>
    </form>
  </div>
</div>

<!-- 4. Timeline Modal (New Timeline Structure: title, subtitle, desc, icon, num_img) -->
<div class="modal fade" id="guideTimelineModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form class="modal-content guide-blog3-ajax-form" data-section="timeline">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo htmlspecialchars($txt['edit_timeline'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo strtoupper($activeModalLang); ?>)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="page_key" value="guide_blog3">
        <input type="hidden" name="lang" value="<?php echo htmlspecialchars($activeModalLang, ENT_QUOTES, 'UTF-8'); ?>">

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Timeline Title</label>
            <input type="text" class="form-control" name="timeline_title" value="<?php echo htmlspecialchars((string)($activeLangData['timeline_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Timeline Description</label>
            <input type="text" class="form-control" name="timeline_desc" value="<?php echo htmlspecialchars((string)($activeLangData['timeline_desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          </div>
        </div>

        <div id="guideBlog3StepsContainer" class="d-flex flex-column gap-3">
          <?php foreach ($activeSteps as $sIdx => $sItem):
            if (!is_array($sItem)) continue;
            $sTitle    = (string)($sItem['title'] ?? '');
            $sSubtitle = (string)($sItem['subtitle'] ?? '');
            $sDesc     = (string)($sItem['desc'] ?? '');
            $sIcon     = (string)($sItem['icon'] ?? ($fullPagePayload['shared_steps_img'][$sIdx] ?? ('assets/img/vector/Grouptime' . ((int)$sIdx + 1) . '.png')));
            $sNumImg   = (string)($sItem['num_img'] ?? ('assets/img/vector/Group' . ((int)$sIdx + 1) . '.png'));
          ?>
            <div class="border rounded p-3 step-edit-row" data-index="<?php echo (int)$sIdx; ?>">
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label">Phase Heading (h3 - title)</label>
                  <input type="text" class="form-control step-title" value="<?php echo htmlspecialchars($sTitle, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Subheading (h4 - subtitle)</label>
                  <input type="text" class="form-control step-subtitle" value="<?php echo htmlspecialchars($sSubtitle, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Step Icon Path</label>
                  <input type="text" class="form-control step-icon" value="<?php echo htmlspecialchars($sIcon, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Number Badge Image (num_img)</label>
                  <input type="text" class="form-control step-num-img" value="<?php echo htmlspecialchars($sNumImg, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-8">
                  <label class="form-label">Description (desc)</label>
                  <textarea class="form-control step-desc" rows="2"><?php echo htmlspecialchars($sDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        <button type="submit" class="btn btn-primary">حفظ التايم لاين</button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  const initialPayload = <?php echo json_encode($fullPagePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  document.querySelectorAll('.guide-blog3-ajax-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const section = form.dataset.section || 'timeline';
      const lang = form.querySelector('input[name="lang"]')?.value || '<?php echo $activeModalLang; ?>';
      const csrf = form.querySelector('input[name="csrf_token"]')?.value || '';

      if (!initialPayload[lang]) initialPayload[lang] = {};

      if (section === 'hero') {
        initialPayload.shared_hero_img = form.querySelector('input[name="shared_hero_img"]')?.value || '';
        initialPayload.shared_hero_position = form.querySelector('input[name="shared_hero_position"]')?.value || 'center center';
      } else if (section === 'main') {
        initialPayload[lang].main_title = form.querySelector('input[name="main_title"]')?.value || '';
        initialPayload[lang].main_desc = form.querySelector('textarea[name="main_desc"]')?.value || '';
        initialPayload[lang].cta_title = form.querySelector('input[name="cta_title"]')?.value || '';
        initialPayload[lang].cta_text = form.querySelector('input[name="cta_text"]')?.value || '';
        initialPayload[lang].cta_link_label = form.querySelector('input[name="cta_link_label"]')?.value || '';
      } else if (section === 'notes') {
        initialPayload[lang].notes_title = form.querySelector('input[name="notes_title"]')?.value || '';
        const notes = [];
        form.querySelectorAll('#guideBlog3NotesContainer .note-row').forEach((row) => {
          notes.push({
            title: row.querySelector('.note-title')?.value || '',
            text: row.querySelector('.note-text')?.value || ''
          });
        });
        initialPayload[lang].notes_items = notes;
      } else if (section === 'timeline') {
        initialPayload[lang].timeline_title = form.querySelector('input[name="timeline_title"]')?.value || '';
        initialPayload[lang].timeline_desc = form.querySelector('input[name="timeline_desc"]')?.value || '';
        const steps = [];
        const sharedImgs = [];
        form.querySelectorAll('#guideBlog3StepsContainer .step-edit-row').forEach((row, idx) => {
          const iconVal = row.querySelector('.step-icon')?.value || '';
          steps.push({
            title: row.querySelector('.step-title')?.value || '',
            subtitle: row.querySelector('.step-subtitle')?.value || '',
            desc: row.querySelector('.step-desc')?.value || '',
            icon: iconVal,
            num_img: row.querySelector('.step-num-img')?.value || ''
          });
          sharedImgs[idx] = iconVal;
        });
        initialPayload[lang].timeline_steps = steps;
        initialPayload.shared_steps_img = sharedImgs;
      }

      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('page_key', 'guide_blog3');
      fd.append('page_data', JSON.stringify(initialPayload));

      const res = await fetch(window.location.href, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf },
        body: fd
      });
      if (res.ok) {
        window.location.reload();
      }
    });
  });
})();
</script>
