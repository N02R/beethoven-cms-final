<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Article 3 Page View (Gold Standard MVC, Multilingual & Security Hardened)
 */

if (!defined('ALLOWED_ACCESS')) {
    http_response_code(403);
    exit('Access Denied');
}

$supported_langs = ['de', 'en', 'ar'];
$current_lang = $current_lang ?? (function_exists('get_current_lang') ? get_current_lang() : ($_SESSION['site_lang'] ?? 'de'));
if (!in_array($current_lang, $supported_langs, true)) {
    $current_lang = 'de';
}
$current_dir = $current_dir ?? (($current_lang === 'ar') ? 'rtl' : 'ltr');

$i18nDefaults = [
    'de' => [
        'default_title'     => 'Kundenanfragen bearbeiten bei Beethoven City Services (BCS)',
        'default_notes_ttl' => 'Was unsere Bearbeitung von Kundenanfragen besonders macht',
        'default_tl_ttl'    => 'Phasen der Bearbeitung Ihrer Anfrage',
        'default_tl_desc'   => 'Bei Beethoven City Services gliedern wir die Bearbeitung Ihrer Anfrage in klare Schritte:',
        'default_cta_ttl'   => 'Bereit für den Start Ihrer Reise?',
        'default_cta_txt'   => 'Buchen Sie jetzt Ihre kostenlose Erstberatung mit dem BCS-Team und starten Sie sicher Richtung Deutschland:',
        'default_cta_link'  => 'Kontakt aufnehmen',
        'no_items'          => 'Derzeit sind keine Einträge hinterlegt.',
        'no_steps'          => 'Derzeit sind keine Schritte hinterlegt.',
        'edit_hero'         => 'Hero-Bild bearbeiten',
        'edit_main'         => 'Haupttitel & Beschreibung bearbeiten',
        'edit_notes'        => 'Wichtige Hinweise bearbeiten',
        'edit_timeline'     => 'Timeline bearbeiten',
    ],
    'en' => [
        'default_title'     => 'Client Request Processing at Beethoven City Services (BCS)',
        'default_notes_ttl' => 'What Makes Our Client Request Processing Different',
        'default_tl_ttl'    => 'Stages of Processing Your Request',
        'default_tl_desc'   => 'At Beethoven City Services, we divide processing your request into clear steps:',
        'default_cta_ttl'   => 'Ready to Start Your Journey?',
        'default_cta_txt'   => 'Book your free consultation with the BCS team now and take confident steps toward Germany:',
        'default_cta_link'  => 'Contact Us',
        'no_items'          => 'No items are currently available.',
        'no_steps'          => 'No steps are currently available.',
        'edit_hero'         => 'Edit Hero Image',
        'edit_main'         => 'Edit Main Title & Description',
        'edit_notes'        => 'Edit Important Notes',
        'edit_timeline'     => 'Edit Timeline',
    ],
    'ar' => [
        'default_title'     => 'معالجة طلبات العملاء في بيتهوفن سيتي للخدمات (BCS)',
        'default_notes_ttl' => 'الذي يجعل معالجة طلبات العملاء لدينا مختلفة',
        'default_tl_ttl'    => 'مراحل معالجة طلبك لدينا',
        'default_tl_desc'   => 'في بيتهوفن سيتي للخدمات، نقسم معالجة طلبك إلى خطوات واضحة:',
        'default_cta_ttl'   => 'جاهز لبدء رحلتك؟',
        'default_cta_txt'   => 'احجز استشارتك المجانية الآن مع فريق BCS وابدأ خطواتك نحو ألمانيا بثقة:',
        'default_cta_link'  => 'تواصل معنا',
        'no_items'          => 'لا توجد عناصر مضافة حالياً.',
        'no_steps'          => 'لا توجد خطوات مضافة حالياً.',
        'edit_hero'         => 'تعديل صورة الهيرو',
        'edit_main'         => 'تعديل العنوان والوصف الرئيسي',
        'edit_notes'        => 'تعديل الملاحظات الهامة',
        'edit_timeline'     => 'تعديل الخط الزمني',
    ],
];
$txt = $i18nDefaults[$current_lang];

$normalizeAssetUrl = static function (string $url): string {
    $clean = trim($url);
    if ($clean === '' || preg_match('/^(https?:\/\/|\/)/i', $clean)) {
        return $clean;
    }
    return '/' . ltrim($clean, './');
};

$guideAssetUrl = static function (?string $primary, string $fallback = '') use ($normalizeAssetUrl): string {
    if (!function_exists('get_image_url')) {
        $target = ($primary !== null && trim($primary) !== '') ? trim($primary) : $fallback;
        return $normalizeAssetUrl($target);
    }
    $resolved = (string)get_image_url($primary, $fallback);
    return $normalizeAssetUrl($resolved);
};

$sanitizeSubHtml = static function (string $html): string {
    $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $cleaned = preg_replace_callback(
        '/href\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i',
        static function (array $m): string {
            $href = trim((string)($m[1] !== '' ? $m[1] : ($m[2] ?? '')));
            if ($href === '' || preg_match('/^(javascript|data|vbscript|file):/i', $href)) {
                return 'href="#"';
            }
            return 'href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"';
        },
        $cleaned
    ) ?? $cleaned;
    return strip_tags($cleaned, '<a><span><strong><em><br>');
};

$data = is_array($data ?? null) ? $data : [];
$rawGuidePage = [];

foreach (['guide_blog3_page', 'guide_blog3', 'page_data', 'guide_data'] as $candidateKey) {
    if (isset($data[$candidateKey])) {
        if (is_array($data[$candidateKey])) {
            $rawGuidePage = $data[$candidateKey];
            break;
        }
        if (is_string($data[$candidateKey]) && $data[$candidateKey] !== '') {
            $decoded = json_decode($data[$candidateKey], true);
            if (is_array($decoded)) {
                $rawGuidePage = $decoded;
                break;
            }
        }
    }
}

if (empty($rawGuidePage) && is_array($guide_data ?? null) && !empty($guide_data)) {
    $rawGuidePage = $guide_data;
} elseif (empty($rawGuidePage) && is_array($guide_page ?? null) && !empty($guide_page)) {
    $rawGuidePage = $guide_page;
}

if (empty($rawGuidePage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmt->execute(['k' => 'guide_blog3']);
        $dbRaw = $stmt->fetchColumn();
        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $rawGuidePage = $decoded;
            }
        }
    } catch (\Throwable $e) {}
}

if (isset($rawGuidePage[$current_lang]) && is_array($rawGuidePage[$current_lang])) {
    $guide_data = $rawGuidePage[$current_lang];
} elseif (isset($rawGuidePage['de']) && is_array($rawGuidePage['de'])) {
    $guide_data = $rawGuidePage['de'];
} elseif (is_array($guide_data ?? null)) {
    $guide_data = $guide_data;
} else {
    $guide_data = [];
}

$sharedHeroImg = '';
foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
    if (isset($rawGuidePage[$rootKey]) && is_string($rawGuidePage[$rootKey]) && trim($rawGuidePage[$rootKey]) !== '') {
        $sharedHeroImg = trim($rawGuidePage[$rootKey]);
        break;
    }
}
if ($sharedHeroImg === '' && is_string($guide_data['hero_img'] ?? null) && trim($guide_data['hero_img']) !== '') {
    $sharedHeroImg = trim($guide_data['hero_img']);
}
if ($sharedHeroImg === '') {
    foreach ($supported_langs as $langCode) {
        $langHero = $rawGuidePage[$langCode]['hero_img'] ?? '';
        if (is_string($langHero) && trim($langHero) !== '') {
            $sharedHeroImg = trim($langHero);
            break;
        }
    }
}

$sharedHeroPos = '';
foreach (['shared_hero_position', 'hero_position'] as $posKey) {
    if (isset($rawGuidePage[$posKey]) && is_string($rawGuidePage[$posKey]) && trim($rawGuidePage[$posKey]) !== '') {
        $sharedHeroPos = trim($rawGuidePage[$posKey]);
        break;
    }
}
if ($sharedHeroPos === '' && is_string($guide_data['hero_position'] ?? null) && trim($guide_data['hero_position']) !== '') {
    $sharedHeroPos = trim($guide_data['hero_position']);
}
if ($sharedHeroPos === '') {
    foreach ($supported_langs as $langCode) {
        $langPos = $rawGuidePage[$langCode]['hero_position'] ?? '';
        if (is_string($langPos) && trim($langPos) !== '') {
            $sharedHeroPos = trim($langPos);
            break;
        }
    }
}
if ($sharedHeroPos === '') {
    $sharedHeroPos = 'center center';
}

$sharedStepImgs = is_array($rawGuidePage['shared_steps_img'] ?? null)
    ? $rawGuidePage['shared_steps_img']
    : (is_array($rawGuidePage['shared_items_img'] ?? null)
        ? $rawGuidePage['shared_items_img']
        : (is_array($guide_data['shared_steps_img'] ?? null) ? $guide_data['shared_steps_img'] : []));

$is_admin_active = !empty($is_admin) && $is_admin === true;
?>

<!-- ================= CUSTOM HERO SECTION START ================= -->
<section class="custom-services custom-guide py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideHeroModal" title="<?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $hero_img = $guideAssetUrl($sharedHeroImg !== '' ? $sharedHeroImg : null, 'assets/img/guide/image.jpg');
    $hero_pos = htmlspecialchars($sharedHeroPos, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="custom-container">
      <div class="custom-hero"
        style="background-image: url('<?php echo htmlspecialchars($hero_img, ENT_QUOTES, 'UTF-8'); ?>'); background-position: <?php echo $hero_pos; ?>;">
      </div>
    </div>
  </div>
</section>
<!-- ================= CUSTOM HERO SECTION END ================= -->

<!-- ================= CUSTOM SERVICES INFO SECTION START ================= -->
<section class="custom-services-info py-5" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="custom-container">

    <!-- 1. العنوان الرئيسي والوصف -->
    <div class="head-info pb-4 mb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideMainModal" title="<?php echo htmlspecialchars($txt['edit_main'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <h2 class="main-text"><?php echo htmlspecialchars((string)($guide_data['main_title'] ?? $txt['default_title']), ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($guide_data['main_desc'])): ?>
          <p class="par-text"><?php echo nl2br(htmlspecialchars((string)$guide_data['main_desc'], ENT_QUOTES, 'UTF-8')); ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- 2. ميزات معالجة الطلبات / ملاحظات هامة -->
    <div class="advice-stars pb-4 mb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideNotesModal" title="<?php echo htmlspecialchars($txt['edit_notes'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <?php
        $notesHeading = (string)($guide_data['notes_title'] ?? ($guide_data['services_advice_title'] ?? $txt['default_notes_ttl']));
        $notes_items  = $guide_data['notes_items'] ?? ($guide_data['services_advice_points'] ?? []);
        $star_img_url = $guideAssetUrl('assets/img/education/starList.svg', 'assets/img/starList.svg.webp');
        ?>
        <h5 class="advice-text mb-4"><?php echo htmlspecialchars($notesHeading, ENT_QUOTES, 'UTF-8'); ?></h5>
        <ul class="star-list list-unstyled d-flex flex-column gap-3">
          <?php if (is_array($notes_items) && !empty($notes_items)):
              foreach ($notes_items as $note):
                  if (empty($note)) continue;
                  $noteTitle = is_array($note) ? (string)($note['title'] ?? '') : (string)$note;
                  $noteText  = is_array($note) ? (string)($note['text'] ?? ($note['desc'] ?? '')) : '';
                  $subItems  = (is_array($note) && !empty($note['sub_items']) && is_array($note['sub_items'])) ? $note['sub_items'] : [];
          ?>
            <li>
              <?php if ($noteTitle !== '' || $noteText !== ''): ?>
                <p class="mb-0 d-flex align-items-start">
                  <img src="<?php echo htmlspecialchars($star_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="ms-2 me-2 flex-shrink-0" width="25" />
                  <span>
                    <?php if ($noteTitle !== ''): ?>
                      <span class="fw-bold"><?php echo htmlspecialchars($noteTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <?php if ($noteText !== ''): ?>
                      <?php echo ($noteTitle !== '' ? ' ' : '') . nl2br(htmlspecialchars($noteText, ENT_QUOTES, 'UTF-8')); ?>
                    <?php endif; ?>
                  </span>
                </p>
              <?php endif; ?>
              <?php if (!empty($subItems)): ?>
                <ul class="mt-2 d-flex flex-column gap-2">
                  <?php foreach ($subItems as $sub): ?>
                    <?php if (empty($sub)) continue; ?>
                    <li><p class="mb-0"><?php echo $sanitizeSubHtml((string)$sub); ?></p></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </li>
          <?php
              endforeach;
          else:
          ?>
            <li class="text-muted">
              <p class="mb-0"><?php echo htmlspecialchars($txt['no_items'], ENT_QUOTES, 'UTF-8'); ?></p>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

  </div>
</section>
<!-- ================= CUSTOM SERVICES INFO SECTION END ================= -->

<!-- ================= TIMELINE SECTION START ================= -->
<section class="timeline-section py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideTimelineModal" title="<?php echo htmlspecialchars($txt['edit_timeline'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $timeline_title = $guide_data['timeline_title'] ?? $txt['default_tl_ttl'];
      $timeline_desc  = $guide_data['timeline_desc'] ?? $txt['default_tl_desc'];
      $rawSteps       = $guide_data['timeline_steps'] ?? ($guide_data['steps'] ?? ($guide_data['items'] ?? []));
      $steps_items    = is_array($rawSteps) ? array_values($rawSteps) : [];
      ?>

      <div class="mb-5 <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
        <h2 class="sec-title mb-3"><?php echo htmlspecialchars((string)$timeline_title, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($timeline_desc)): ?>
          <p class="main-p" style="max-width: 700px;"><?php echo htmlspecialchars((string)$timeline_desc, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>

      <?php if (!empty($steps_items)): ?>
        <?php
        $dots = ['bg-blue', 'bg-green', 'bg-yellow', 'bg-orange', 'bg-orange', 'bg-red'];
        $preparedSteps = [];
        foreach ($steps_items as $idx => $step) {
            if (!is_array($step)) continue;
            $stepIndex = (int)$idx + 1;
            $defaultIcon = 'assets/img/vector/Grouptime' . $stepIndex . '.png';
            $stepImgCandidate = $step['icon'] ?? ($step['img'] ?? null);
            $rawStepImg  = (is_string($stepImgCandidate) && trim($stepImgCandidate) !== '')
                ? trim($stepImgCandidate)
                : (isset($sharedStepImgs[$idx]) && is_string($sharedStepImgs[$idx]) && trim($sharedStepImgs[$idx]) !== ''
                    ? trim($sharedStepImgs[$idx])
                    : null);
            $rawNumImg   = (isset($step['num_img']) && is_string($step['num_img']) && trim($step['num_img']) !== '')
                ? trim($step['num_img'])
                : null;
            $preparedSteps[] = [
                'num'            => sprintf('%02d', $stepIndex),
                'dot_class'      => $dots[(int)$idx % count($dots)],
                'icon_path'      => $guideAssetUrl($rawStepImg, $defaultIcon),
                'group_num_img'  => $guideAssetUrl($rawNumImg, 'assets/img/vector/Group' . $stepIndex . '.png'),
                'step_num_class' => 'step-' . $stepIndex,
                'title'          => (string)($step['title'] ?? ''),
                'subtitle'       => (string)($step['subtitle'] ?? ''),
                'desc'           => (string)($step['desc'] ?? ''),
            ];
        }

        $renderTimelineSteps = static function (array $items): void {
            foreach ($items as $pStep):
        ?>
              <div class="step-wrapper <?php echo htmlspecialchars($pStep['step_num_class'], ENT_QUOTES, 'UTF-8'); ?>">
                <img src="<?php echo htmlspecialchars($pStep['group_num_img'], ENT_QUOTES, 'UTF-8'); ?>" class="step-img-num" alt="<?php echo htmlspecialchars($pStep['num'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="icon-main">
                  <img src="<?php echo htmlspecialchars($pStep['icon_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                </div>
                <div class="info-content">
                  <h3><?php echo htmlspecialchars($pStep['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                  <span class="dot <?php echo htmlspecialchars($pStep['dot_class'], ENT_QUOTES, 'UTF-8'); ?>"></span>
                  <h4><?php echo htmlspecialchars($pStep['subtitle'], ENT_QUOTES, 'UTF-8'); ?></h4>
                  <p><?php echo htmlspecialchars($pStep['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
              </div>
        <?php
            endforeach;
        };

        $line_base_url   = $guideAssetUrl('assets/img/vector/Vector.png', 'assets/img/vector/Vector.png');
        $line_active_url = $guideAssetUrl('assets/img/vector/Vector-1.png', 'assets/img/vector/Vector-1.png');
        ?>

        <!-- عرض الديسكتوب (أفقي) -->
        <div class="map-container desktop-timeline d-none d-lg-block">
          <div class="map-box">
            <img src="<?php echo htmlspecialchars($line_base_url, ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars($line_active_url, ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
            <?php $renderTimelineSteps($preparedSteps); ?>
          </div>
        </div>

        <!-- عرض الموبايل -->
        <div class="map-container mobile-timeline d-lg-none">
          <div class="map-box">
            <img src="<?php echo htmlspecialchars($line_base_url, ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars($line_active_url, ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
            <?php $renderTimelineSteps($preparedSteps); ?>
          </div>
        </div>
      <?php else: ?>
        <div class="text-center text-muted py-4">
          <p class="mb-0"><?php echo htmlspecialchars($txt['no_steps'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<!-- ================= TIMELINE SECTION END ================= -->

<!-- ================= CONTACT GUIDE SECTION START ================= -->
<section class="contact-guide py-5" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="custom-container">
    <div class="head-info <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
      <h2 class="main-text"><?php echo htmlspecialchars((string)($guide_data['cta_title'] ?? $txt['default_cta_ttl']), ENT_QUOTES, 'UTF-8'); ?></h2>
      <p class="par-text">
        <?php echo htmlspecialchars((string)($guide_data['cta_text'] ?? $txt['default_cta_txt']), ENT_QUOTES, 'UTF-8'); ?>
        <a href="/<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>/contact" style="color: #66aaee;" class="fw-bold text-decoration-none">
          <?php echo htmlspecialchars((string)($guide_data['cta_link_label'] ?? $txt['default_cta_link']), ENT_QUOTES, 'UTF-8'); ?>
        </a>
      </p>
    </div>
  </div>
</section>
<!-- ================= CONTACT GUIDE SECTION END ================= -->

<?php
$guide_modals_file = __DIR__ . '/includes/admin_guide_blog3_modals.php';
if ($is_admin_active && is_file($guide_modals_file)) {
    include_once $guide_modals_file;
}
?>
