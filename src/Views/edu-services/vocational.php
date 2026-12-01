<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Vocational Training (Ausbildung) Page View (Gold Standard MVC, Multilingual & Security Hardened)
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
        'home'          => 'Startseite',
        'higher_edu'    => 'Höhere Bildung',
        'voc_training'  => 'Berufsausbildung',
        'default_bc'    => 'Berufsausbildung (Ausbildung)',
        'default_title' => 'Liste der Ausbildungsberufe',
        'default_sub'   => 'Wählen Sie Ihren Ausbildungsberuf',
        'download_lbl'  => 'Herunterladen',
        'pdf_alt'       => 'PDF-Datei',
        'word_alt'      => 'Word-Datei',
        'edit_bc'       => 'Breadcrumb bearbeiten',
        'edit_hero'     => 'Hero-Bild bearbeiten',
        'edit_main'     => 'Haupttitel & Beschreibung bearbeiten',
        'edit_card'     => 'Download-Dateien bearbeiten',
    ],
    'en' => [
        'home'          => 'Home',
        'higher_edu'    => 'Higher Education',
        'voc_training'  => 'Vocational Training',
        'default_bc'    => 'Vocational Training (Ausbildung)',
        'default_title' => 'List of Vocational Training Specializations',
        'default_sub'   => 'Choose your vocational specialization',
        'download_lbl'  => 'Download',
        'pdf_alt'       => 'PDF File',
        'word_alt'      => 'Word File',
        'edit_bc'       => 'Edit Breadcrumb',
        'edit_hero'     => 'Edit Hero Image',
        'edit_main'     => 'Edit Main Title & Description',
        'edit_card'     => 'Edit Download Files',
    ],
    'ar' => [
        'home'          => 'الرئيسية',
        'higher_edu'    => 'التعليم العالي',
        'voc_training'  => 'التدريب المهني',
        'default_bc'    => 'التدريب المهني (Ausbildung)',
        'default_title' => 'قائمة تخصصات التدريب المهني',
        'default_sub'   => 'اختر تخصصك المهني',
        'download_lbl'  => 'تحميل',
        'pdf_alt'       => 'ملف PDF',
        'word_alt'      => 'ملف Word',
        'edit_bc'       => 'تعديل مسار التنقل',
        'edit_hero'     => 'تعديل صورة الهيرو',
        'edit_main'     => 'تعديل العنوان والوصف',
        'edit_card'     => 'تعديل ملفات التحميل',
    ],
];
$txt = $i18nDefaults[$current_lang];

$sanitizeDownloadHref = static function (string $rawFile, string $fallbackFile = 'assets/files/vocational_training_list.pdf'): string {
    $clean = trim($rawFile);
    if ($clean === '') {
        $clean = $fallbackFile;
    }
    if ($clean === '#') {
        return '#';
    }
    if (preg_match('/^(javascript|data|vbscript|file):/i', $clean)) {
        return '#';
    }
    if (preg_match('/^https?:\/\//i', $clean)) {
        return $clean;
    }
    return '/' . ltrim($clean, '/');
};

$data = is_array($data ?? null) ? $data : [];
$rawVocationalPage = [];

foreach (['vocational_page', 'page_data', 'vocational_data'] as $candidateKey) {
    if (isset($data[$candidateKey])) {
        if (is_array($data[$candidateKey])) {
            $rawVocationalPage = $data[$candidateKey];
            break;
        }
        if (is_string($data[$candidateKey]) && $data[$candidateKey] !== '') {
            $decoded = json_decode($data[$candidateKey], true);
            if (is_array($decoded)) {
                $rawVocationalPage = $decoded;
                break;
            }
        }
    }
}

if (empty($rawVocationalPage) && is_array($vocational_data ?? null) && !empty($vocational_data)) {
    $rawVocationalPage = $vocational_data;
} elseif (empty($rawVocationalPage) && is_array($vocational_page ?? null) && !empty($vocational_page)) {
    $rawVocationalPage = $vocational_page;
}

if (empty($rawVocationalPage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmt->execute(['k' => 'vocational_page']);
        $dbRaw = $stmt->fetchColumn();
        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $rawVocationalPage = $decoded;
            }
        }
    } catch (\Throwable $e) {}
}

if (isset($rawVocationalPage[$current_lang]) && is_array($rawVocationalPage[$current_lang])) {
    $vocational_data = $rawVocationalPage[$current_lang];
} elseif (isset($rawVocationalPage['de']) && is_array($rawVocationalPage['de'])) {
    $vocational_data = $rawVocationalPage['de'];
} elseif (is_array($vocational_data ?? null)) {
    $vocational_data = $vocational_data;
} else {
    $vocational_data = [];
}

// استخراج صورة الهيرو وموضعها الموحّدين عبر اللغات
$sharedVocationalHeroImg = '';
foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
    if (isset($rawVocationalPage[$rootKey]) && is_string($rawVocationalPage[$rootKey]) && trim($rawVocationalPage[$rootKey]) !== '') {
        $sharedVocationalHeroImg = trim($rawVocationalPage[$rootKey]);
        break;
    }
}
if ($sharedVocationalHeroImg === '' && is_string($vocational_data['hero_img'] ?? null) && trim($vocational_data['hero_img']) !== '') {
    $sharedVocationalHeroImg = trim($vocational_data['hero_img']);
}
if ($sharedVocationalHeroImg === '') {
    foreach ($supported_langs as $langCode) {
        $langHero = $rawVocationalPage[$langCode]['hero_img'] ?? '';
        if (is_string($langHero) && trim($langHero) !== '') {
            $sharedVocationalHeroImg = trim($langHero);
            break;
        }
    }
}

$sharedVocationalHeroPos = '';
foreach (['shared_hero_position', 'hero_position'] as $posKey) {
    if (isset($rawVocationalPage[$posKey]) && is_string($rawVocationalPage[$posKey]) && trim($rawVocationalPage[$posKey]) !== '') {
        $sharedVocationalHeroPos = trim($rawVocationalPage[$posKey]);
        break;
    }
}
if ($sharedVocationalHeroPos === '' && is_string($vocational_data['hero_position'] ?? null) && trim($vocational_data['hero_position']) !== '') {
    $sharedVocationalHeroPos = trim($vocational_data['hero_position']);
}
if ($sharedVocationalHeroPos === '') {
    foreach ($supported_langs as $langCode) {
        $langPos = $rawVocationalPage[$langCode]['hero_position'] ?? '';
        if (is_string($langPos) && trim($langPos) !== '') {
            $sharedVocationalHeroPos = trim($langPos);
            break;
        }
    }
}
if ($sharedVocationalHeroPos === '') {
    $sharedVocationalHeroPos = 'center center';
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
?>

<!-- ================= BREADCRUMB SECTION START ================= -->
<div class="custom-container pt-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#vocationalBreadcrumbModal" title="<?php echo htmlspecialchars($txt['edit_bc'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $bc_url  = $vocational_data['page_breadcrumb_url'] ?? '#';
    $bc_text = $vocational_data['page_breadcrumb'] ?? $txt['default_bc'];
    ?>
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
<!-- Breadcrumb end -->

<!-- ================= CUSTOM HERO SECTION START ================= -->
<section class="custom-services py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#vocationalHeroModal" title="<?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $hero_img = get_image_url($sharedVocationalHeroImg !== '' ? $sharedVocationalHeroImg : null, 'assets/img/job/servicesimg2.png');
    $hero_pos = htmlspecialchars($sharedVocationalHeroPos, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="custom-container">
      <div class="coverLetter-hero custom-hero" 
           style="background-image: url('<?php echo htmlspecialchars($hero_img, ENT_QUOTES, 'UTF-8'); ?>'); background-position: <?php echo $hero_pos; ?>;">
      </div>
    </div>
  </div>
</section>
<!-- custom-services end -->

<!-- ================= CUSTOM SERVICES INFO SECTION START ================= -->
<section class="custom-services-info py-5" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="custom-container">
    
    <!-- العنوان والوصف الرئيسي -->
    <div class="head-info pb-4 mb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#vocationalMainModal" title="<?php echo htmlspecialchars($txt['edit_main'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h2 class="main-text"><?php echo htmlspecialchars((string)($vocational_data['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="par-text"><?php echo nl2br(htmlspecialchars((string)($vocational_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
      </div>
    </div>
    
    <!-- كرت التحميل -->
    <div class="dl-card py-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#vocationalCardModal" title="<?php echo htmlspecialchars($txt['edit_card'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <div class="row">
          <?php 
          $download_items = is_array($vocational_data['download_items'] ?? null) ? $vocational_data['download_items'] : [];
          if (empty($download_items) && is_array($vocational_data['download_item'] ?? null)) {
              $download_items = [$vocational_data['download_item']];
          }
          if (empty($download_items)) {
              $download_items = [[
                  'type'  => 'pdf',
                  'title' => $txt['default_title'],
                  'sub'   => $txt['default_sub'],
                  'file'  => 'assets/files/vocational_training_list.pdf',
              ]];
          }

          $total_items = count($download_items);
          foreach ($download_items as $index => $item):
              if (!is_array($item)) continue;
              $file_type = strtolower((string)($item['type'] ?? 'pdf'));
              $is_pdf    = ($file_type === 'pdf');
              $icon_img  = $is_pdf ? 'assets/img/Grouppdf.webp' : 'assets/img/Groupword.webp';
              $alt_text  = $is_pdf ? $txt['pdf_alt'] : $txt['word_alt'];
              $is_last   = ($index === $total_items - 1);

              $full_file_url = $sanitizeDownloadHref((string)($item['file'] ?? 'assets/files/vocational_training_list.pdf'));
          ?>
            <div class="col-lg-12 col-md-12 col-sm-12">
              <div class="download-card <?php echo (!$is_last && $total_items > 1) ? 'mb-3' : ''; ?>">
                <div class="download-row">
                  <img src="<?php echo htmlspecialchars(get_image_url($icon_img), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($alt_text, ENT_QUOTES, 'UTF-8'); ?>" class="dl-icon" />
                  <div class="dl-info">
                    <div class="dl-title"><?php echo htmlspecialchars((string)($item['title'] ?? $txt['default_title']), ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php if (!empty($item['sub'])): ?>
                      <div class="dl-sub"><?php echo htmlspecialchars((string)$item['sub'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                  </div>
                  <span class="leader d-lg-block d-md-none d-sm-none" aria-hidden="true">.......................................................................................................................................................................................................................</span>
                  <a class="download-link" href="<?php echo htmlspecialchars($full_file_url, ENT_QUOTES, 'UTF-8'); ?>" download><?php echo htmlspecialchars($txt['download_lbl'], ENT_QUOTES, 'UTF-8'); ?></a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</section>
<!-- custom-services-info end -->

<?php
$vocational_modals_file = __DIR__ . '/includes/admin_vocational_modals.php';
if ($is_admin_active && is_file($vocational_modals_file)) { 
    include_once $vocational_modals_file; 
}
?>
