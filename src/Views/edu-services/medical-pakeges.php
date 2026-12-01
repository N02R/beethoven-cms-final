<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Medical Training Packages Page View (Gold Standard MVC, Multilingual & Security Hardened)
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
        'default_bc'    => 'Medizinisches Praktikum-Paket',
        'note_ttl'      => 'Wichtige Hinweise !!',
        'contact_phrase'=> 'Kontakt aufnehmen',
        'download_lbl'  => 'Herunterladen',
        'pdf_alt'       => 'PDF-Datei',
        'word_alt'      => 'Word-Datei',
        'edit_bc'       => 'Breadcrumb bearbeiten',
        'edit_hero'     => 'Hero-Bild bearbeiten',
        'edit_main'     => 'Haupttitel & Beschreibung bearbeiten',
        'edit_notes'    => 'Hinweise bearbeiten',
        'edit_card'     => 'Download-Dateien bearbeiten',
    ],
    'en' => [
        'home'          => 'Home',
        'higher_edu'    => 'Higher Education',
        'voc_training'  => 'Vocational Training',
        'default_bc'    => 'Medical Training Package',
        'note_ttl'      => 'Important Notes !!',
        'contact_phrase'=> 'contact us',
        'download_lbl'  => 'Download',
        'pdf_alt'       => 'PDF File',
        'word_alt'      => 'Word File',
        'edit_bc'       => 'Edit Breadcrumb',
        'edit_hero'     => 'Edit Hero Image',
        'edit_main'     => 'Edit Main Title & Description',
        'edit_notes'    => 'Edit Notes',
        'edit_card'     => 'Edit Download Files',
    ],
    'ar' => [
        'home'          => 'الرئيسية',
        'higher_edu'    => 'التعليم العالي',
        'voc_training'  => 'التدريب المهني',
        'default_bc'    => 'باقة التدريب الطبي',
        'note_ttl'      => 'ملاحظات هامة !!',
        'contact_phrase'=> 'بالتواصل معنا',
        'download_lbl'  => 'تحميل',
        'pdf_alt'       => 'ملف PDF',
        'word_alt'      => 'ملف Word',
        'edit_bc'       => 'تعديل مسار التنقل',
        'edit_hero'     => 'تعديل صورة الهيرو',
        'edit_main'     => 'تعديل العنوان والوصف',
        'edit_notes'    => 'تعديل الملاحظات',
        'edit_card'     => 'تعديل ملف التحميل',
    ],
];
$txt = $i18nDefaults[$current_lang];

$sanitizeDownloadHref = static function (string $rawFile): string {
    $clean = trim($rawFile);
    if ($clean === '' || $clean === '#') {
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
$rawMedicalPage = [];

foreach (['medical_packages_page', 'page_data', 'medical_data'] as $candidateKey) {
    if (isset($data[$candidateKey])) {
        if (is_array($data[$candidateKey])) {
            $rawMedicalPage = $data[$candidateKey];
            break;
        }
        if (is_string($data[$candidateKey]) && $data[$candidateKey] !== '') {
            $decoded = json_decode($data[$candidateKey], true);
            if (is_array($decoded)) {
                $rawMedicalPage = $decoded;
                break;
            }
        }
    }
}

if (empty($rawMedicalPage) && is_array($medical_data ?? null) && !empty($medical_data)) {
    $rawMedicalPage = $medical_data;
} elseif (empty($rawMedicalPage) && is_array($medical_packages_page ?? null) && !empty($medical_packages_page)) {
    $rawMedicalPage = $medical_packages_page;
}

if (empty($rawMedicalPage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmt->execute(['k' => 'medical_packages_page']);
        $dbRaw = $stmt->fetchColumn();
        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $rawMedicalPage = $decoded;
            }
        }
    } catch (\Throwable $e) {}
}

if (isset($rawMedicalPage[$current_lang]) && is_array($rawMedicalPage[$current_lang])) {
    $medical_data = $rawMedicalPage[$current_lang];
} elseif (isset($rawMedicalPage['de']) && is_array($rawMedicalPage['de'])) {
    $medical_data = $rawMedicalPage['de'];
} elseif (is_array($medical_data ?? null)) {
    $medical_data = $medical_data;
} else {
    $medical_data = [];
}

// استخراج صورة الهيرو وموضعها الموحّدين عبر اللغات
$sharedMedicalHeroImg = '';
foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
    if (isset($rawMedicalPage[$rootKey]) && is_string($rawMedicalPage[$rootKey]) && trim($rawMedicalPage[$rootKey]) !== '') {
        $sharedMedicalHeroImg = trim($rawMedicalPage[$rootKey]);
        break;
    }
}
if ($sharedMedicalHeroImg === '' && is_string($medical_data['hero_img'] ?? null) && trim($medical_data['hero_img']) !== '') {
    $sharedMedicalHeroImg = trim($medical_data['hero_img']);
}
if ($sharedMedicalHeroImg === '') {
    foreach ($supported_langs as $langCode) {
        $langHero = $rawMedicalPage[$langCode]['hero_img'] ?? '';
        if (is_string($langHero) && trim($langHero) !== '') {
            $sharedMedicalHeroImg = trim($langHero);
            break;
        }
    }
}

$sharedMedicalHeroPos = '';
foreach (['shared_hero_position', 'hero_position'] as $posKey) {
    if (isset($rawMedicalPage[$posKey]) && is_string($rawMedicalPage[$posKey]) && trim($rawMedicalPage[$posKey]) !== '') {
        $sharedMedicalHeroPos = trim($rawMedicalPage[$posKey]);
        break;
    }
}
if ($sharedMedicalHeroPos === '' && is_string($medical_data['hero_position'] ?? null) && trim($medical_data['hero_position']) !== '') {
    $sharedMedicalHeroPos = trim($medical_data['hero_position']);
}
if ($sharedMedicalHeroPos === '') {
    foreach ($supported_langs as $langCode) {
        $langPos = $rawMedicalPage[$langCode]['hero_position'] ?? '';
        if (is_string($langPos) && trim($langPos) !== '') {
            $sharedMedicalHeroPos = trim($langPos);
            break;
        }
    }
}
if ($sharedMedicalHeroPos === '') {
    $sharedMedicalHeroPos = 'center center';
}

$from = $_GET['from'] ?? 'education';
if ($from === 'job') {
    $parent_url  = '/' . $current_lang . '/job';
    $parent_name = $txt['voc_training'];
} else {
    $parent_url  = '/' . $current_lang . '/education';
    $parent_name = $txt['higher_edu'];
}

$is_admin_active = !empty($is_admin) && $is_admin === true;
$contact_url     = '/' . $current_lang . '/contact';

$formatNoteWithContact = static function (string $rawNote) use ($contact_url, $txt): string {
    $safeNote = htmlspecialchars($rawNote, ENT_QUOTES, 'UTF-8');
    $contactAnchor = '<a href="' . htmlspecialchars($contact_url, ENT_QUOTES, 'UTF-8') . '" class="fw-bold" style="color: #66aeee; text-decoration: none;">' . htmlspecialchars($txt['contact_phrase'], ENT_QUOTES, 'UTF-8') . '</a>';
    $phrases = ['بالتواصل معنا', 'contact us', 'Kontakt aufnehmen'];
    return nl2br(str_ireplace($phrases, $contactAnchor, $safeNote));
};
?>

<!-- ================= BREADCRUMB SECTION START ================= -->
<div class="custom-container pt-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#medicalBreadcrumbModal" title="<?php echo htmlspecialchars($txt['edit_bc'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $bc_url  = $medical_data['page_breadcrumb_url'] ?? '#';
    $bc_text = $medical_data['page_breadcrumb'] ?? $txt['default_bc'];
    ?>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb justify-content-start">
        <li class="breadcrumb-item"><a href="/<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>/home"><?php echo htmlspecialchars($txt['home'], ENT_QUOTES, 'UTF-8'); ?></a></li>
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
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#medicalHeroModal" title="<?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $hero_img = get_image_url($sharedMedicalHeroImg !== '' ? $sharedMedicalHeroImg : null, 'assets/img/job/servicesimg3.png');
    $hero_pos = htmlspecialchars($sharedMedicalHeroPos, ENT_QUOTES, 'UTF-8');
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
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#medicalMainModal" title="<?php echo htmlspecialchars($txt['edit_main'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h2 class="main-text"><?php echo htmlspecialchars((string)($medical_data['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="par-text"><?php echo nl2br(htmlspecialchars((string)($medical_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
      </div>
    </div>

    <!-- ملاحظات هامة (قائمة متعددة ديناميكية) -->
    <div class="advice-stars pt-3 pb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#medicalNotesModal" title="<?php echo htmlspecialchars($txt['edit_notes'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>
        <h5 class="note-text mb-3"><?php echo htmlspecialchars((string)($medical_data['note_title'] ?? $txt['note_ttl']), ENT_QUOTES, 'UTF-8'); ?></h5>
        <?php
        $notesList = is_array($medical_data['notes_list'] ?? null) ? $medical_data['notes_list'] : [];
        if (empty($notesList) && !empty($medical_data['note_text'])) {
            $notesList = [(string)$medical_data['note_text']];
        }
        ?>
        <ul class="star-list list-unstyled">
          <?php foreach ($notesList as $noteItem):
              if (trim((string)$noteItem) === '') continue;
          ?>
            <li class="mb-2">
              <p class="mb-0 d-flex align-items-start">
                <img src="<?php echo htmlspecialchars(get_image_url('assets/img/starList.svg.webp'), ENT_QUOTES, 'UTF-8'); ?>" alt="" class="ms-2 me-2 mt-1 flex-shrink-0" width="25"/>
                <span><?php echo $formatNoteWithContact((string)$noteItem); ?></span>
              </p>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <!-- كرت التحميل -->
    <div class="dl-card py-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#medicalCardModal" title="<?php echo htmlspecialchars($txt['edit_card'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <div class="row">
          <div class="col-lg-12 col-md-12 col-sm-12">
            <?php 
            $download_items = $medical_data['download_items'] ?? [];
            if (empty($download_items) && !empty($medical_data['download_item'])) {
                $download_items = [$medical_data['download_item']];
            }
            if (empty($download_items)) {
                $download_items = [[
                    'type'  => 'pdf',
                    'title' => $txt['default_bc'],
                    'sub'   => 'Example',
                    'file'  => 'assets/files/medical_training_agreement.pdf'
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

                $file_url  = $sanitizeDownloadHref((string)($item['file'] ?? '#'));
            ?>
              <div class="download-card <?php echo !$is_last ? 'mb-3' : ''; ?>">
                <div class="download-row">
                  <img src="<?php echo htmlspecialchars(get_image_url($icon_img), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($alt_text, ENT_QUOTES, 'UTF-8'); ?>" class="dl-icon" />
                  <div class="dl-info">
                    <div class="dl-title"><?php echo htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php if (!empty($item['sub'])): ?>
                      <div class="dl-sub"><?php echo htmlspecialchars((string)$item['sub'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                  </div>
                  <span class="leader d-lg-block d-md-none d-sm-none" aria-hidden="true">............................................................................................................................................................................................</span>
                  <a class="download-link" href="<?php echo htmlspecialchars($file_url, ENT_QUOTES, 'UTF-8'); ?>" download><?php echo htmlspecialchars($txt['download_lbl'], ENT_QUOTES, 'UTF-8'); ?></a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>
<!-- custom-services-info end -->

<?php
$medical_modals_file = __DIR__ . '/includes/admin_medical_modals.php';
if ($is_admin_active && is_file($medical_modals_file)) { 
    include_once $medical_modals_file; 
}
?>
