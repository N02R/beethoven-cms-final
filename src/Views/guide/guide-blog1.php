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
        'home'              => 'Startseite',
        'higher_edu'        => 'Höhere Bildung',
        'voc_training'      => 'Berufsausbildung',
        'default_bc'        => 'Warum wählen Studierende ein Studium in Deutschland?',
        'default_title'     => 'Deutschland gehört für viele internationale Studierende zu den beliebtesten Studienzielen',
        'default_notes_ttl' => 'Sehr wichtige Hinweise',
        'default_why_ttl'   => 'Warum in Deutschland studieren?',
        'default_why_desc'  => 'Es ist ein ideales Umfeld für ehrgeizige Studierende aus aller Welt, um eine starke akademische und berufliche Zukunft aufzubauen',
        'default_tl_ttl'    => 'Ihr Weg nach Deutschland Schritt für Schritt mit BCS',
        'default_tl_desc'   => 'Wir begleiten Sie von der ersten Beratung bis zur Ankunft in Deutschland – so läuft der Prozess mit uns ab.',
        'star_alt'          => 'Stern',
        'edit_label'        => 'Bearbeiten',
    ],
    'en' => [
        'home'              => 'Home',
        'higher_edu'        => 'Higher Education',
        'voc_training'      => 'Vocational Training',
        'default_bc'        => 'Why Do Students Choose to Study in Germany?',
        'default_title'     => 'Germany is among the top study destinations for many international students',
        'default_notes_ttl' => 'Very Important Notes',
        'default_why_ttl'   => 'Why Study in Germany?',
        'default_why_desc'  => 'It provides an ideal environment for ambitious students worldwide to build a strong academic and career future',
        'default_tl_ttl'    => 'Your Step-by-Step Journey to Germany with BCS',
        'default_tl_desc'   => 'We guide you from initial consultation to settling in Germany — here is how the process works with us.',
        'star_alt'          => 'Star',
        'edit_label'        => 'Edit',
    ],
    'ar' => [
        'home'              => 'الرئيسية',
        'higher_edu'        => 'التعليم العالي',
        'voc_training'      => 'التدريب المهني',
        'default_bc'        => 'لماذا يختار الطلاب الدراسة في ألمانيا؟',
        'default_title'     => 'تعتبر ألمانيا من أفضل الوجهات المفضلة للدراسة لكثير من الطلبة الأجانب',
        'default_notes_ttl' => 'ملاحظات هامة جداً',
        'default_why_ttl'   => 'لماذا الدراسة في ألمانيا؟',
        'default_why_desc'  => 'إنها بيئة مثالية للطلاب الطموحين من جميع أنحاء العالم لبناء مستقبل أكاديمي ومهني قوي',
        'default_tl_ttl'    => 'رحلتك إلى ألمانيا خطوة بخطوة مع BCS',
        'default_tl_desc'   => 'نرشدك من أول استشارة حتى استقرارك في ألمانيا — إليك كيف تتم العملية معنا.',
        'star_alt'          => 'نجمة',
        'edit_label'        => 'تعديل',
    ],
];
$txt = $i18nDefaults[$current_lang];

$sanitizeHref = static function (?string $rawUrl, string $fallback = '#') use ($current_lang): string {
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

$data = is_array($data ?? null) ? $data : [];
$currentSettings = is_array($currentSettings ?? null) ? $currentSettings : (is_array($settings ?? null) ? $settings : []);
$rawBlogPage = [];

foreach (['guide_blog1', 'guide_data', 'guide_page', 'page_data'] as $candidateKey) {
    $sourceVal = $data[$candidateKey] ?? ($currentSettings[$candidateKey] ?? null);
    if ($sourceVal !== null) {
        if (is_array($sourceVal) && !empty($sourceVal)) {
            $rawBlogPage = $sourceVal;
            break;
        }
        if (is_string($sourceVal) && $sourceVal !== '') {
            $decoded = json_decode($sourceVal, true);
            if (is_array($decoded) && !empty($decoded)) {
                $rawBlogPage = $decoded;
                break;
            }
        }
    }
}

if (empty($rawBlogPage) && is_array($guide_data ?? null) && !empty($guide_data)) {
    $rawBlogPage = $guide_data;
} elseif (empty($rawBlogPage) && is_array($guide_page ?? null) && !empty($guide_page)) {
    $rawBlogPage = $guide_page;
}

if (empty($rawBlogPage) && function_exists('get_setting')) {
    $settingVal = get_setting('guide_blog1', []);
    if (is_string($settingVal) && $settingVal !== '') {
        $decoded = json_decode($settingVal, true);
        if (is_array($decoded)) {
            $rawBlogPage = $decoded;
        }
    } elseif (is_array($settingVal)) {
        $rawBlogPage = $settingVal;
    }
}

if (empty($rawBlogPage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmt->execute(['k' => 'guide_blog1']);
        $dbRaw = $stmt->fetchColumn();
        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $rawBlogPage = $decoded;
            }
        }
    } catch (\Throwable $e) {}
}

if (isset($rawBlogPage[$current_lang]) && is_array($rawBlogPage[$current_lang])) {
    $guide_data = $rawBlogPage[$current_lang];
} elseif (isset($rawBlogPage['de']) && is_array($rawBlogPage['de'])) {
    $guide_data = $rawBlogPage['de'];
} elseif (isset($rawBlogPage['en']) && is_array($rawBlogPage['en'])) {
    $guide_data = $rawBlogPage['en'];
} elseif (isset($rawBlogPage['ar']) && is_array($rawBlogPage['ar'])) {
    $guide_data = $rawBlogPage['ar'];
} elseif (is_array($guide_data ?? null)) {
    $guide_data = $guide_data;
} else {
    $guide_data = [];
}

$sharedWhyImgs = is_array($rawBlogPage['shared_why_img'] ?? null)
    ? $rawBlogPage['shared_why_img']
    : (is_array($guide_data['shared_why_img'] ?? null) ? $guide_data['shared_why_img'] : []);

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

$prefix = '/' . $current_lang;
$from = $_GET['from'] ?? 'education';
if ($from === 'job') {
    $parent_url  = $prefix . '/job';
    $parent_name = $txt['voc_training'];
} else {
    $parent_url  = $prefix . '/education';
    $parent_name = $txt['higher_edu'];
}

$is_admin_active = !empty($is_admin) && $is_admin === true;
$bc_url  = $sanitizeHref($guide_data['page_breadcrumb_url'] ?? '#', '#');
$bc_text = (string)($guide_data['page_breadcrumb'] ?? $txt['default_bc']);
$hero_resolved_url = get_image_url($sharedHeroImg !== '' ? $sharedHeroImg : null, 'assets/img/home/image(0).jpg');
?>

<!-- Breadcrumb start-->
<div class="custom-container pt-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>" style="position: relative;">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideBreadcrumbModal" style="position: absolute; top: 20px; right: 20px; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb justify-content-start">
        <li class="breadcrumb-item"><a href="<?php echo htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8'); ?>/home"><?php echo htmlspecialchars($txt['home'], ENT_QUOTES, 'UTF-8'); ?></a></li>
        <li class="breadcrumb-item"><a href="<?php echo htmlspecialchars($parent_url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($parent_name, ENT_QUOTES, 'UTF-8'); ?></a></li>
        <li class="breadcrumb-item" aria-current="page">
          <a href="<?php echo htmlspecialchars($bc_url, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($bc_text, ENT_QUOTES, 'UTF-8'); ?>
          </a>
        </li>
      </ol>
    </nav>
  </div>
</div>
<!-- Breadcrumb end-->

<!-- custom-guide start-->
<section class="custom-services custom-guide py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>" style="position: relative;">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideHeroModal" style="position: absolute; top: 10px; right: 20px; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>
    <div class="custom-container">
      <div class="custom-hero" style="background-image: url('<?php echo htmlspecialchars($hero_resolved_url, ENT_QUOTES, 'UTF-8'); ?>'); background-position: <?php echo htmlspecialchars($sharedHeroPos, ENT_QUOTES, 'UTF-8'); ?>;">
      </div>
    </div>
  </div>
</section>
<!-- custom-services end-->

<!-- custom-services-info start -->
<section class="custom-services-info py-5" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="custom-container">

    <!-- العنوان والوصف -->
    <div class="head-info editable-wrapper" style="position: relative;">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideMainModal" style="position: absolute; top: 0; right: 0; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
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
    <div class="advice-stars my-5 editable-wrapper" style="position: relative;">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideNotesModal" style="position: absolute; top: 0; right: 0; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h5 class="mb-4 note-text"><?php echo htmlspecialchars((string)($guide_data['notes_title'] ?? $txt['default_notes_ttl']), ENT_QUOTES, 'UTF-8'); ?></h5>
        <ul class="star-list">
          <?php foreach ((is_array($guide_data['notes_items'] ?? null) ? $guide_data['notes_items'] : []) as $note): ?>
            <?php if (!is_array($note)) continue; ?>
            <li>
              <p class="fw-bold"><img src="<?php echo htmlspecialchars(get_image_url('assets/img/starList.svg.webp'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($txt['star_alt'], ENT_QUOTES, 'UTF-8'); ?>" class="ms-2" width="25"/><?php echo htmlspecialchars((string)($note['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
              <?php if (!empty($note['text'])): ?>
                <p><?php echo htmlspecialchars((string)$note['text'], ENT_QUOTES, 'UTF-8'); ?></p>
              <?php endif; ?>
              <?php if (!empty($note['sub_items']) && is_array($note['sub_items'])): ?>
                <ul>
                  <?php foreach ($note['sub_items'] as $sub): ?>
                    <li><p><?php echo $sanitizeSubHtml((string)$sub); ?></p></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

  </div>
</section>
<!-- custom-services-info end -->

<!-- why study start -->
<section class="study py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>" style="position: relative;">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideWhyModal" style="position: absolute; top: 20px; right: 20px; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>
    <div class="custom-container">
      <div class="mb-5">
        <h2 class="sec-title"><?php echo htmlspecialchars((string)($guide_data['why_title'] ?? $txt['default_why_ttl']), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="main-p"><?php echo htmlspecialchars((string)($guide_data['why_desc'] ?? $txt['default_why_desc']), ENT_QUOTES, 'UTF-8'); ?></p>
      </div>
      <div class="row g-3">
        <?php foreach ((is_array($guide_data['why_cards'] ?? null) ? array_values($guide_data['why_cards']) : []) as $cIdx => $card): ?>
          <?php
            if (!is_array($card)) continue;
            $rawCardImg = $card['img'] ?? ($sharedWhyImgs[$cIdx] ?? null);
          ?>
          <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">
            <div class="card choose-card h-100">
              <div class="card-body">
                <a href="<?php echo htmlspecialchars($sanitizeHref($card['url'] ?? '#'), ENT_QUOTES, 'UTF-8'); ?>"><img src="<?php echo htmlspecialchars(get_image_url($rawCardImg, 'assets/img/education/edu-services1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" /></a>
                <h5 class="card-title"><?php echo htmlspecialchars((string)($card['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h5>
                <p class="card-text"><?php echo htmlspecialchars((string)($card['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<!-- why study end -->

<!-- time line start -->
<section class="timeline-section py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>" style="position: relative;">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#guideTimelineModal" style="position: absolute; top: 20px; right: 20px; z-index: 10;" title="<?php echo htmlspecialchars($txt['edit_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>
    <div class="custom-container">
      <div class="mb-5">
        <h2 class="sec-title"><?php echo htmlspecialchars((string)($guide_data['timeline_title'] ?? $txt['default_tl_ttl']), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="main-p"><?php echo htmlspecialchars((string)($guide_data['timeline_desc'] ?? $txt['default_tl_desc']), ENT_QUOTES, 'UTF-8'); ?></p>
      </div>

      <?php $steps = is_array($guide_data['timeline_steps'] ?? null) ? array_values($guide_data['timeline_steps']) : []; ?>

      <!-- Desktop Map Timeline -->
      <div class="map-container d-none d-lg-block">
        <div class="map-box">
          <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
          <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector-1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">

          <?php foreach ($steps as $index => $step): ?>
            <?php
              if (!is_array($step)) continue;
              $num = str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);
              $dotClass = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($step['dot_class'] ?? 'bg-blue'));
            ?>
            <div class="step-wrapper step-<?php echo (int)($index + 1); ?>">
              <div class="step-img-num"><img src="<?php echo htmlspecialchars(get_image_url($step['num_img'] ?? null, 'assets/img/vector/Group' . ($index + 1) . '.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($num, ENT_QUOTES, 'UTF-8'); ?>"></div>
              <div class="icon-main"><img src="<?php echo htmlspecialchars(get_image_url($step['icon'] ?? null, 'assets/img/vector/Grouptime' . ($index + 1) . '.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
              <div class="info-content">
                <h3><?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                <span class="dot <?php echo htmlspecialchars($dotClass !== '' ? $dotClass : 'bg-blue', ENT_QUOTES, 'UTF-8'); ?>"></span>
                <h4><?php echo htmlspecialchars((string)($step['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h4>
                <p><?php echo htmlspecialchars((string)($step['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Mobile Timeline -->
      <div class="mobile-timeline d-lg-none">
        <?php foreach ($steps as $index => $step): ?>
          <?php
            if (!is_array($step)) continue;
            $num = str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);
          ?>
          <div class="m-step">
              <div class="m-number-box">
                  <span class="m-num"><?php echo htmlspecialchars($num, ENT_QUOTES, 'UTF-8'); ?></span>
              </div>
              <div class="m-content">
                  <div class="m-header">
                      <div class="m-icon"><img src="<?php echo htmlspecialchars(get_image_url($step['icon'] ?? null, 'assets/img/vector/Grouptime' . ($index + 1) . '.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
                      <h3><?php echo htmlspecialchars((string)($step['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                  </div>
                  <h4><?php echo htmlspecialchars((string)($step['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h4>
                  <p><?php echo htmlspecialchars((string)($step['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
              </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>
</section>
<!-- time line end -->

<?php
$guide_modals_file = __DIR__ . '/includes/admin_guide_blog1_modals.php';
if ($is_admin_active && is_file($guide_modals_file)) {
    include_once $guide_modals_file;
}
?>
