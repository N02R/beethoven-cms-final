<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Guide Article 1 Page View (Gold Standard MVC, Multilingual & Security Hardened)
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
        'no_items'          => 'Derzeit sind keine Einträge hinterlegt.',
        'no_steps'          => 'Derzeit sind keine Schritte hinterlegt.',
        'edit_hero'         => 'Hero-Bild bearbeiten',
        'edit_main'         => 'Haupttitel & Beschreibung bearbeiten',
        'edit_notes'        => 'Wichtige Hinweise bearbeiten',
        'edit_why'          => 'Warum in Deutschland studieren bearbeiten',
        'edit_timeline'     => 'Timeline bearbeiten',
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
        'edit_hero'         => 'Edit Hero Image',
        'edit_main'         => 'Edit Main Title & Description',
        'edit_notes'        => 'Edit Important Notes',
        'edit_why'          => 'Edit Why Study Section',
        'edit_timeline'     => 'Edit Timeline',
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
        'edit_hero'         => 'تعديل صورة الهيرو',
        'edit_main'         => 'تعديل العنوان والوصف الرئيسي',
        'edit_notes'        => 'تعديل الملاحظات الهامة',
        'edit_why'          => 'تعديل قسم لماذا الدراسة في ألمانيا',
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

$guideAssetUrl = static function (?string $primary, ?string $fallback = null) use ($normalizeAssetUrl): string {
    if (!function_exists('get_image_url')) {
        $target = ($primary !== null && trim($primary) !== '') ? trim($primary) : (string)($fallback ?? '');
        return $normalizeAssetUrl($target);
    }
    $resolved = (string)get_image_url($primary, $fallback);
    return $normalizeAssetUrl($resolved);
};

$sanitizeHref = static function (string $rawUrl): string {
    $clean = trim($rawUrl);
    if ($clean === '' || $clean === '#') {
        return '#';
    }
    if (preg_match('/^(javascript|data|vbscript|file):/i', $clean)) {
        return '#';
    }
    if (!preg_match('/^(https?:\/\/|\/|#)/i', $clean)) {
        return '#';
    }
    return $clean;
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

foreach (['guide_blog1_page', 'guide_blog1', 'page_data', 'guide_data'] as $candidateKey) {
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
        $stmt->execute(['k' => 'guide_blog1']);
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

$sharedWhyImgs = is_array($rawGuidePage['shared_why_img'] ?? null)
    ? $rawGuidePage['shared_why_img']
    : (is_array($rawGuidePage['shared_items_img'] ?? null)
        ? $rawGuidePage['shared_items_img']
        : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []));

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
    $hero_img = $guideAssetUrl($sharedHeroImg !== '' ? $sharedHeroImg : null, 'assets/img/home/image(0).jpg');
    $hero_pos = htmlspecialchars($sharedHeroPos, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="custom-container">
      <div class="custom-hero"
        style="background-image: url('<?php echo htmlspecialchars($hero_img, ENT_QUOTES, 'UTF-8'); ?>'); background-position: <?php echo $hero_pos; ?>;">
      </div>
    </div>
  </div>
</section>
<!-- custom-services end -->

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
        <p class="par-text"><?php echo nl2br(htmlspecialchars((string)($guide_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
      </div>
    </div>

    <!-- 2. ملاحظات هامة جداً -->
    <div class="advice-stars pb-4 mb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideNotesModal" title="<?php echo htmlspecialchars($txt['edit_notes'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <h5 class="advice-text mb-4"><?php echo htmlspecialchars((string)($guide_data['notes_title'] ?? $txt['default_notes_ttl']), ENT_QUOTES, 'UTF-8'); ?></h5>
        <ul class="star-list list-unstyled d-flex flex-column gap-3">
          <?php
          $notes_items = $guide_data['notes_items'] ?? [];
          $star_img_url = $guideAssetUrl('assets/img/starList.svg.webp', 'assets/img/starList.svg.webp');
          if (is_array($notes_items) && !empty($notes_items)):
              foreach ($notes_items as $note):
                  if (empty($note)) continue;
                  $noteTitle = is_array($note) ? (string)($note['title'] ?? '') : (string)$note;
                  $noteText  = is_array($note) ? (string)($note['text'] ?? ($note['desc'] ?? '')) : '';
                  $subItems  = (is_array($note) && !empty($note['sub_items']) && is_array($note['sub_items'])) ? $note['sub_items'] : [];
          ?>
            <li>
              <?php if ($noteTitle !== ''): ?>
                <p class="fw-bold mb-1 d-flex align-items-start">
                  <img src="<?php echo htmlspecialchars($star_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="ms-2 me-2 flex-shrink-0" width="25"/>
                  <span><?php echo htmlspecialchars($noteTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
              <?php endif; ?>
              <?php if ($noteText !== ''): ?>
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($noteText, ENT_QUOTES, 'UTF-8')); ?></p>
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
<!-- custom-services-info end -->

<!-- ================= WHY STUDY SECTION START ================= -->
<section class="study py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideWhyModal" title="<?php echo htmlspecialchars($txt['edit_why'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $guideWhyRaw = [];
      if (isset($rawGuidePage) && is_array($rawGuidePage)) {
          $guideWhyRaw = $rawGuidePage;
      } elseif (function_exists('get_setting')) {
          $rawSetting = get_setting('guide_blog1_page', '{}');
          $decodedSetting = is_string($rawSetting) ? json_decode($rawSetting, true) : (is_array($rawSetting) ? $rawSetting : []);
          $guideWhyRaw = is_array($decodedSetting) ? $decodedSetting : [];
      }

      $sharedWhyImgs = is_array($sharedWhyImgs ?? null)
          ? $sharedWhyImgs
          : (is_array($guideWhyRaw['shared_why_img'] ?? null)
              ? $guideWhyRaw['shared_why_img']
              : (is_array($guideWhyRaw['shared_items_img'] ?? null) ? $guideWhyRaw['shared_items_img'] : []));

      $why_title   = $guide_data['why_title'] ?? ($txt['why_title'] ?? ($txt['default_why_ttl'] ?? ''));
      $why_desc    = $guide_data['why_desc'] ?? ($txt['default_why_desc'] ?? '');
      $rawWhyCards = $guide_data['why_cards'] ?? ($guide_data['why_items'] ?? []);
      $why_items   = is_array($rawWhyCards) ? array_values($rawWhyCards) : [];
      ?>

      <div class="mb-5 <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
        <h2 class="sec-title mb-3"><?php echo htmlspecialchars((string)$why_title, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($why_desc)): ?>
          <p class="main-p" style="max-width: 700px;"><?php echo htmlspecialchars((string)$why_desc, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>

      <div class="row g-3">
        <?php if (!empty($why_items)): ?>
          <?php foreach ($why_items as $wIdx => $item):
            if (!is_array($item)) continue;
            $rawWhyImg  = (!empty($item['img']) && is_string($item['img']))
                ? trim($item['img'])
                : ($sharedWhyImgs[$wIdx] ?? null);
            $item_img   = get_image_url($rawWhyImg, '');
            $item_title = $item['title'] ?? '';
            $item_desc  = $item['text'] ?? ($item['desc'] ?? '');
          ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">
              <div class="card choose-card h-100">
                <div class="card-body">
                  <?php if (!empty($item_img)): ?>
                    <a href="#" class="d-inline-block mb-3">
                      <img
                        src="<?php echo htmlspecialchars($item_img, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars((string)$item_title, ENT_QUOTES, 'UTF-8'); ?>"
                        class="choose-card-icon"
                        style="width: 56px; height: 56px; object-fit: contain;"
                      />
                    </a>
                  <?php endif; ?>
                  <h5 class="card-title"><?php echo htmlspecialchars((string)$item_title, ENT_QUOTES, 'UTF-8'); ?></h5>
                  <p class="card-text"><?php echo htmlspecialchars((string)$item_desc, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12 text-center text-muted py-4">
            <p class="mb-0"><?php echo htmlspecialchars($txt['no_items'], ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<!-- ================= WHY STUDY SECTION END ================= -->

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
                : ($sharedStepImgs[$idx] ?? null);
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

        <!-- عرض الموبايل (الفيكتور واقف عمودياً من الأعلى للأسفل وقممه/قيعانه يميناً ويساراً) -->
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

<?php
$guide_modals_file = __DIR__ . '/includes/admin_guide_blog1_modals.php';
if ($is_admin_active && is_file($guide_modals_file)) {
    include_once $guide_modals_file;
}
?>
