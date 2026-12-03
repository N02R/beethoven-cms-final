<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Article 1 Page View (Gold Standard MVC, Multilingual & Security Hardened)
 * متطابق مع معيار education.php و financial.php من حيث المنطق والستايل وبنية الـ Timeline مع الحفاظ على أقسام المقال.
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
        'default_title'     => 'Deutschland gehört für viele internationale Studierende zu den beliebtesten Studienzielen',
        'default_notes_ttl' => 'Sehr wichtige Hinweise',
        'default_why_ttl'   => 'Warum in Deutschland studieren?',
        'default_why_desc'  => 'Es ist ein ideales Umfeld für ehrgeizige Studierende aus aller Welt, um eine starke akademische und berufliche Zukunft aufzubauen',
        'default_tl_ttl'    => 'Ihr Weg nach Deutschland Schritt für Schritt mit BCS',
        'default_tl_desc'   => 'Wir begleiten Sie von der ersten Beratung bis zur Ankunft in Deutschland – so läuft der Prozess mit uns ab.',
        'no_items'          => 'Derzeit sind keine Einträge verfügbar.',
        'no_steps'          => 'Derzeit sind keine Schritte hinterlegt.',
        'star_alt'          => 'Stern',
        'edit_label'        => 'Bearbeiten',
    ],
    'en' => [
        'default_title'     => 'Germany is among the top study destinations for many international students',
        'default_notes_ttl' => 'Very Important Notes',
        'default_why_ttl'   => 'Why Study in Germany?',
        'default_why_desc'  => 'It provides an ideal environment for ambitious students worldwide to build a strong academic and career future',
        'default_tl_ttl'    => 'Your Step-by-Step Journey to Germany with BCS',
        'default_tl_desc'   => 'We guide you from initial consultation to settling in Germany — here is how the process works with us.',
        'no_items'          => 'No items are currently available.',
        'no_steps'          => 'No steps are currently available.',
        'star_alt'          => 'Star',
        'edit_label'        => 'Edit',
    ],
    'ar' => [
        'default_title'     => 'تعتبر ألمانيا من أفضل الوجهات المفضلة للدراسة لكثير من الطلبة الأجانب',
        'default_notes_ttl' => 'ملاحظات هامة جداً',
        'default_why_ttl'   => 'لماذا الدراسة في ألمانيا؟',
        'default_why_desc'  => 'إنها بيئة مثالية للطلاب الطموحين من جميع أنحاء العالم لبناء مستقبل أكاديمي ومهني قوي',
        'default_tl_ttl'    => 'رحلتك إلى ألمانيا خطوة بخطوة مع BCS',
        'default_tl_desc'   => 'نرشدك من أول استشارة حتى استقرارك في ألمانيا — إليك كيف تتم العملية معنا.',
        'no_items'          => 'لا توجد عناصر مضافة حالياً.',
        'no_steps'          => 'لا توجد خطوات مضافة حالياً.',
        'star_alt'          => 'نجمة',
        'edit_label'        => 'تعديل',
    ],
];
$txt = $i18nDefaults[$current_lang];

$data = is_array($data ?? null) ? $data : [];
$currentSettings = is_array($currentSettings ?? null) ? $currentSettings : (is_array($settings ?? null) ? $settings : []);

$resolveGuideImageUrl = static function (?string $primaryPath, string $fallbackPath): string {
    $cleanPrimary = trim((string)($primaryPath ?? ''));
    $cleanPrimary = preg_replace('#^(?:\.\./)+#', '', $cleanPrimary) ?? $cleanPrimary;
    $cleanPrimary = ltrim($cleanPrimary, '/');

    $cleanFallback = preg_replace('#^(?:\.\./)+#', '', trim($fallbackPath)) ?? trim($fallbackPath);
    $cleanFallback = ltrim($cleanFallback, '/');

    if (function_exists('get_image_url')) {
        $resolved = get_image_url($cleanPrimary !== '' ? $cleanPrimary : null, $cleanFallback);
        if (is_string($resolved) && trim($resolved) !== '') {
            return trim($resolved);
        }
    }

    $target = $cleanPrimary !== '' ? $cleanPrimary : $cleanFallback;
    return '/' . ltrim($target, '/');
};

$sanitizeHref = function (?string $rawUrl, string $fallback = '#') use ($current_lang): string {
    $url = trim((string)($rawUrl ?? ''));
    if ($url === '' || $url === '#') {
        return $fallback;
    }
    if (preg_match('/^(javascript|data|vbscript|file):/i', $url)) {
        return $fallback;
    }
    if (preg_match('/^(https?:\/\/|mailto:|tel:|#)/i', $url)) {
        return $url;
    }
    $cleanPath = preg_replace('/^(ar|en|de)\//i', '', ltrim($url, '/'));
    return '/' . $current_lang . '/' . ltrim((string)$cleanPath, '/');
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

$decodeBlogPayload = static function (mixed $raw): array {
    if (is_array($raw)) {
        return $raw;
    }
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
};

$rawBlogPage = [];
foreach (['guide_blog1_page', 'guide_blog1', 'guide_data', 'guide_page', 'page_data'] as $candidateKey) {
    $candidateVal = $data[$candidateKey] ?? ($currentSettings[$candidateKey] ?? null);
    $decodedCandidate = $decodeBlogPayload($candidateVal);
    if (!empty($decodedCandidate)) {
        $rawBlogPage = $decodedCandidate;
        break;
    }
}

if (empty($rawBlogPage) && is_array($guide_data ?? null) && !empty($guide_data)) {
    $rawBlogPage = $guide_data;
} elseif (empty($rawBlogPage) && is_array($guide_page ?? null) && !empty($guide_page)) {
    $rawBlogPage = $guide_page;
}

if (empty($rawBlogPage) && function_exists('get_setting')) {
    foreach (['guide_blog1_page', 'guide_blog1'] as $settingKey) {
        $decodedSetting = $decodeBlogPayload(get_setting($settingKey, []));
        if (!empty($decodedSetting)) {
            $rawBlogPage = $decodedSetting;
            break;
        }
    }
}

if (empty($rawBlogPage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        foreach (['guide_blog1', 'guide_blog1_page'] as $dbKey) {
            $stmt->execute(['k' => $dbKey]);
            $decodedDb = $decodeBlogPayload($stmt->fetchColumn());
            if (!empty($decodedDb)) {
                $rawBlogPage = $decodedDb;
                break;
            }
        }
    } catch (\Throwable $e) {
        // Fallback silently to defaults
    }
}

$getLocalizedSection = static function (array $source, array $fallback, string $lang, array $langs): array {
    if (isset($source[$lang]) && is_array($source[$lang])) {
        return $source[$lang];
    }
    foreach (['de', 'en', 'ar'] as $fallbackLang) {
        if (isset($source[$fallbackLang]) && is_array($source[$fallbackLang])) {
            return $source[$fallbackLang];
        }
    }
    $hasLangKeys = false;
    foreach ($langs as $code) {
        if (isset($source[$code])) {
            $hasLangKeys = true;
            break;
        }
    }
    return (!$hasLangKeys && !empty($source)) ? $source : $fallback;
};

$guide_data = $getLocalizedSection(
    $rawBlogPage,
    is_array($guide_data ?? null) ? $guide_data : [],
    $current_lang,
    $supported_langs
);

$sharedHeroImg = '';
foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
    if (isset($rawBlogPage[$rootKey]) && is_string($rawBlogPage[$rootKey]) && trim($rawBlogPage[$rootKey]) !== '') {
        $sharedHeroImg = trim($rawBlogPage[$rootKey]);
        break;
    }
}
if ($sharedHeroImg === '' && is_string($guide_data['hero_img'] ?? null) && trim($guide_data['hero_img']) !== '') {
    $sharedHeroImg = trim($guide_data['hero_img']);
}
if ($sharedHeroImg === '') {
    foreach ($supported_langs as $langCode) {
        $langHero = $rawBlogPage[$langCode]['hero_img'] ?? '';
        if (is_string($langHero) && trim($langHero) !== '') {
            $sharedHeroImg = trim($langHero);
            break;
        }
    }
}

$sharedHeroPos = '';
foreach (['shared_hero_position', 'hero_position'] as $posKey) {
    if (isset($rawBlogPage[$posKey]) && is_string($rawBlogPage[$posKey]) && trim($rawBlogPage[$posKey]) !== '') {
        $sharedHeroPos = trim($rawBlogPage[$posKey]);
        break;
    }
}
if ($sharedHeroPos === '' && is_string($guide_data['hero_position'] ?? null) && trim($guide_data['hero_position']) !== '') {
    $sharedHeroPos = trim($guide_data['hero_position']);
}
if ($sharedHeroPos === '') {
    $sharedHeroPos = 'center center';
}

$sharedWhyImgs = is_array($rawBlogPage['shared_why_img'] ?? null)
    ? $rawBlogPage['shared_why_img']
    : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []);

$sharedStepImgs = is_array($rawBlogPage['shared_steps_img'] ?? null)
    ? $rawBlogPage['shared_steps_img']
    : (is_array($rawBlogPage['shared_items_img'] ?? null) ? $rawBlogPage['shared_items_img'] : []);

$is_admin_active = !empty($is_admin) && $is_admin === true;
$hero_resolved_url = $resolveGuideImageUrl($sharedHeroImg, 'assets/img/home/image(0).jpg');
$star_img_url = $resolveGuideImageUrl('assets/img/education/starList.svg', 'assets/img/starList.svg.webp');
$timeline_line_base_url = $resolveGuideImageUrl('assets/img/vector/Vector.png', 'assets/img/vector/Vector.png');
$timeline_line_active_url = $resolveGuideImageUrl('assets/img/vector/Vector-1.png', 'assets/img/vector/Vector-1.png');

$notes_title = $guide_data['notes_title'] ?? $txt['default_notes_ttl'];
$rawNotes = $guide_data['notes_items'] ?? [];
$notes_items = is_array($rawNotes) ? $rawNotes : [];
?>

<!-- ================= 1. GUIDE HERO SECTION START ================= -->
<section class="custom-services custom-guide py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideHeroModal" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <div class="custom-hero" style="background-image: url('<?php echo htmlspecialchars($hero_resolved_url, ENT_QUOTES, 'UTF-8'); ?>'); background-size: cover; background-position: <?php echo htmlspecialchars($sharedHeroPos, ENT_QUOTES, 'UTF-8'); ?>; min-height: 350px; border-radius: 20px;">
      </div>
    </div>
  </div>
</section>
<!-- ================= GUIDE HERO SECTION END ================= -->

<!-- ================= 2. GUIDE INFO & NOTES SECTION START ================= -->
<section class="custom-services-info py-5" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="custom-container">

    <!-- العنوان والوصف -->
    <div class="head-info editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideMainModal" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h2 class="main-text"><?php echo htmlspecialchars((string)($guide_data['main_title'] ?? $txt['default_title']), ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($guide_data['main_desc'])): ?>
          <p class="par-text"><?php echo nl2br(htmlspecialchars((string)$guide_data['main_desc'], ENT_QUOTES, 'UTF-8')); ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- ملاحظات هامة جداً -->
    <div class="advice-stars my-5 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideNotesModal" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h5 class="mb-4 note-text"><?php echo htmlspecialchars((string)$notes_title, ENT_QUOTES, 'UTF-8'); ?></h5>
        <ul class="star-list list-unstyled d-flex flex-column gap-3">
          <?php
          $renderedNotesCount = 0;
          foreach ($notes_items as $note):
              if (is_array($note)) {
                  $noteTitle = trim((string)($note['title'] ?? ''));
                  $noteText  = trim((string)($note['text'] ?? ($note['desc'] ?? '')));
                  $subItems  = (!empty($note['sub_items']) && is_array($note['sub_items'])) ? $note['sub_items'] : [];
              } elseif (is_scalar($note)) {
                  $noteTitle = trim((string)$note);
                  $noteText  = '';
                  $subItems  = [];
              } else {
                  continue;
              }

              if ($noteTitle === '' && $noteText === '' && empty($subItems)) {
                  continue;
              }
              $renderedNotesCount++;
          ?>
            <li>
              <?php if ($noteTitle !== ''): ?>
                <p class="fw-bold mb-1 d-flex align-items-start">
                  <img src="<?php echo htmlspecialchars($star_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($txt['star_alt'], ENT_QUOTES, 'UTF-8'); ?>" class="ms-2 me-2 flex-shrink-0" width="25"/>
                  <span><?php echo htmlspecialchars($noteTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
              <?php endif; ?>
              <?php if ($noteText !== ''): ?>
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($noteText, ENT_QUOTES, 'UTF-8')); ?></p>
              <?php endif; ?>
              <?php if (!empty($subItems)): ?>
                <ul class="mt-2 d-flex flex-column gap-2">
                  <?php foreach ($subItems as $sub): ?>
                    <?php
                    $cleanSub = $sanitizeSubHtml((string)$sub);
                    if (trim(strip_tags($cleanSub)) === '') {
                        continue;
                    }
                    ?>
                    <li><p class="mb-0"><?php echo $cleanSub; ?></p></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>

          <?php if ($renderedNotesCount === 0): ?>
            <li class="text-muted">
              <p class="mb-0"><?php echo htmlspecialchars($txt['no_items'], ENT_QUOTES, 'UTF-8'); ?></p>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

  </div>
</section>
<!-- ================= GUIDE INFO & NOTES SECTION END ================= -->

<!-- ================= 3. WHY STUDY SECTION START ================= -->
<section class="study py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideWhyModal" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $why_title = $guide_data['why_title'] ?? $txt['default_why_ttl'];
      $why_desc  = $guide_data['why_desc'] ?? $txt['default_why_desc'];
      $why_cards = is_array($guide_data['why_cards'] ?? null) ? array_values($guide_data['why_cards']) : [];
      ?>

      <div class="mb-5 <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
        <h2 class="sec-title mb-3"><?php echo htmlspecialchars((string)$why_title, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($why_desc)): ?>
          <p class="main-p" style="max-width: 700px;"><?php echo htmlspecialchars((string)$why_desc, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>

      <div class="row g-3">
        <?php if (!empty($why_cards)): ?>
          <?php foreach ($why_cards as $cIdx => $card):
            if (!is_array($card)) continue;
            $rawCardImg = (!empty($card['img']) && is_string($card['img']))
                ? trim($card['img'])
                : ((is_string($sharedWhyImgs[$cIdx] ?? null) && trim($sharedWhyImgs[$cIdx]) !== '') ? trim($sharedWhyImgs[$cIdx]) : null);
            $card_img_url = $resolveGuideImageUrl($rawCardImg, 'assets/img/education/edu-services1.png');
          ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">
              <div class="card choose-card h-100">
                <div class="card-body">
                  <a href="<?php echo htmlspecialchars($sanitizeHref($card['url'] ?? '#'), ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="<?php echo htmlspecialchars($card_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />
                  </a>
                  <h5 class="card-title"><?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h5>
                  <p class="card-text"><?php echo htmlspecialchars((string)($card['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12 text-center text-muted py-4">
            <p><?php echo htmlspecialchars($txt['no_items'], ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<!-- ================= WHY STUDY SECTION END ================= -->

<!-- ================= 4. TIMELINE SECTION START ================= -->
<section class="timeline-section py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideTimelineModal" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $timeline_title = $guide_data['timeline_title'] ?? $txt['default_tl_ttl'];
      $timeline_desc  = $guide_data['timeline_desc'] ?? $txt['default_tl_desc'];
      $rawSteps       = $guide_data['timeline_steps'] ?? ($guide_data['steps'] ?? []);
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
            $defaultNumImg = 'assets/img/vector/Group' . $stepIndex . '.png';
            $stepImgCandidate = $step['icon'] ?? ($step['img'] ?? null);
            $rawStepImg = (is_string($stepImgCandidate) && trim($stepImgCandidate) !== '')
                ? trim($stepImgCandidate)
                : ((is_string($sharedStepImgs[$idx] ?? null) && trim($sharedStepImgs[$idx]) !== '') ? trim($sharedStepImgs[$idx]) : null);
            $customDot = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($step['dot_class'] ?? ''));
            $preparedSteps[] = [
                'num'            => sprintf('%02d', $stepIndex),
                'dot_class'      => $customDot !== '' ? $customDot : $dots[(int)$idx % count($dots)],
                'icon_path'      => $resolveGuideImageUrl($rawStepImg, $defaultIcon),
                'group_num_img'  => $resolveGuideImageUrl(is_string($step['num_img'] ?? null) ? $step['num_img'] : null, $defaultNumImg),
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
        ?>

        <!-- عرض الديسكتوب (أفقي) -->
        <div class="map-container desktop-timeline d-none d-lg-block">
          <div class="map-box">
            <img src="<?php echo htmlspecialchars($timeline_line_base_url, ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars($timeline_line_active_url, ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
            <?php $renderTimelineSteps($preparedSteps); ?>
          </div>
        </div>

        <!-- عرض الموبايل (الفيكتور واقف عمودياً من الأعلى للأسفل وقممه/قيعانه يميناً ويساراً) -->
        <div class="map-container mobile-timeline d-lg-none">
          <div class="map-box">
            <img src="<?php echo htmlspecialchars($timeline_line_base_url, ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars($timeline_line_active_url, ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
            <?php $renderTimelineSteps($preparedSteps); ?>
          </div>
        </div>
      <?php else: ?>
        <div class="text-center text-muted py-4">
          <p><?php echo htmlspecialchars($txt['no_steps'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<!-- ================= TIMELINE SECTION END ================= -->

<?php
$guide_modals_file = __DIR__ . '/includes/admin_guide_blog1_modals.php';
if ($is_admin_active && is_file($guide_modals_file)) {
    include_once $guide_modals_file;
}
?>
