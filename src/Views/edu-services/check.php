<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Check Certificate Page View (Gold Standard MVC, Multilingual & Security Hardened)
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
        'default_bc'    => 'Zeugnisanerkennung prüfen',
        'edit_bc'       => 'Breadcrumb bearbeiten',
        'edit_hero'     => 'Hero-Bild bearbeiten',
        'edit_main'     => 'Haupttitel & Beschreibung bearbeiten',
        'edit_notes'    => 'Wichtige Hinweise bearbeiten',
        'edit_links'    => 'Links & Anweisungen bearbeiten',
        'no_notes'      => 'Derzeit sind keine Hinweise hinterlegt.',
    ],
    'en' => [
        'home'          => 'Home',
        'higher_edu'    => 'Higher Education',
        'voc_training'  => 'Vocational Training',
        'default_bc'    => 'Check Your Educational Certificates',
        'edit_bc'       => 'Edit Breadcrumb',
        'edit_hero'     => 'Edit Hero Image',
        'edit_main'     => 'Edit Main Title & Description',
        'edit_notes'    => 'Edit Important Notes',
        'edit_links'    => 'Edit Links & Instructions',
        'no_notes'      => 'No notes are currently available.',
    ],
    'ar' => [
        'home'          => 'الرئيسية',
        'higher_edu'    => 'التعليم العالي',
        'voc_training'  => 'التدريب المهني',
        'default_bc'    => 'تحقق من شهاداتك التعليمية',
        'edit_bc'       => 'تعديل مسار التنقل',
        'edit_hero'     => 'تعديل صورة الهيرو',
        'edit_main'     => 'تعديل العنوان والوصف الرئيسي',
        'edit_notes'    => 'تعديل الملاحظات الهامة',
        'edit_links'    => 'تعديل الروابط والفقرات التوضيحية',
        'no_notes'      => 'لا توجد ملاحظات مضافة حالياً.',
    ],
];
$txt = $i18nDefaults[$current_lang];

// تنقية آمنة للنصوص بحيث يُسمح فقط بالوسوم الآمنة والروابط الموثوقة (http/https أو مسار نسبي)
$renderSafeRichHtml = static function (string $html): string {
    $stripped = preg_replace('/<(script|style|iframe|object|embed|form|input|button)[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
    $stripped = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped) ?? $stripped;

    $allowedTags = '<a><strong><b><em><i><u><br><span>';
    $clean = strip_tags($stripped, $allowedTags);

    return (string)preg_replace_callback(
        '/<a\b([^>]*)>(.*?)<\/a>/is',
        static function (array $matches): string {
            $attrs = $matches[1] ?? '';
            $inner = $matches[2] ?? '';
            $href = '#';
            if (preg_match('/href\s*=\s*["\']([^"\']*)["\']/i', $attrs, $m)) {
                $candidateUrl = trim($m[1]);
                if ($candidateUrl !== '' && preg_match('/^(https?:\/\/|\/)/i', $candidateUrl) && !preg_match('/^(javascript|data|vbscript|file):/i', $candidateUrl)) {
                    $href = htmlspecialchars($candidateUrl, ENT_QUOTES, 'UTF-8');
                }
            }
            $relTarget = str_starts_with($href, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . $href . '"' . $relTarget . '>' . $inner . '</a>';
        },
        $clean
    );
};

$data = is_array($data ?? null) ? $data : [];
$rawCheckPage = [];

foreach (['check_page', 'page_data', 'check_data'] as $candidateKey) {
    if (isset($data[$candidateKey])) {
        if (is_array($data[$candidateKey])) {
            $rawCheckPage = $data[$candidateKey];
            break;
        }
        if (is_string($data[$candidateKey]) && $data[$candidateKey] !== '') {
            $decoded = json_decode($data[$candidateKey], true);
            if (is_array($decoded)) {
                $rawCheckPage = $decoded;
                break;
            }
        }
    }
}

if (empty($rawCheckPage) && is_array($check_data ?? null) && !empty($check_data)) {
    $rawCheckPage = $check_data;
}

if (empty($rawCheckPage)) {
    try {
        $pdo = \App\Config\Database::getConnection();
        $stmt = $pdo->prepare('SELECT page_data FROM pages WHERE page_key = :k LIMIT 1');
        $stmt->execute(['k' => 'check_page']);
        $dbRaw = $stmt->fetchColumn();
        if (is_string($dbRaw) && $dbRaw !== '') {
            $decoded = json_decode($dbRaw, true);
            if (is_array($decoded)) {
                $rawCheckPage = $decoded;
            }
        }
    } catch (\Throwable $e) {}
}

if (isset($rawCheckPage[$current_lang]) && is_array($rawCheckPage[$current_lang])) {
    $check_data = $rawCheckPage[$current_lang];
} elseif (isset($rawCheckPage['de']) && is_array($rawCheckPage['de'])) {
    $check_data = $rawCheckPage['de'];
} elseif (is_array($check_data ?? null)) {
    $check_data = $check_data;
} else {
    $check_data = [];
}

// استخراج صورة الهيرو وموضعها الموحّدين عبر اللغات
$sharedCheckHeroImg = '';
foreach (['shared_hero_img', 'shared_img', 'hero_img'] as $rootKey) {
    if (isset($rawCheckPage[$rootKey]) && is_string($rawCheckPage[$rootKey]) && trim($rawCheckPage[$rootKey]) !== '') {
        $sharedCheckHeroImg = trim($rawCheckPage[$rootKey]);
        break;
    }
}
if ($sharedCheckHeroImg === '' && is_string($check_data['hero_img'] ?? null) && trim($check_data['hero_img']) !== '') {
    $sharedCheckHeroImg = trim($check_data['hero_img']);
}
if ($sharedCheckHeroImg === '') {
    foreach ($supported_langs as $langCode) {
        $langHero = $rawCheckPage[$langCode]['hero_img'] ?? '';
        if (is_string($langHero) && trim($langHero) !== '') {
            $sharedCheckHeroImg = trim($langHero);
            break;
        }
    }
}

$sharedCheckHeroPos = '';
foreach (['shared_hero_position', 'hero_position'] as $posKey) {
    if (isset($rawCheckPage[$posKey]) && is_string($rawCheckPage[$posKey]) && trim($rawCheckPage[$posKey]) !== '') {
        $sharedCheckHeroPos = trim($rawCheckPage[$posKey]);
        break;
    }
}
if ($sharedCheckHeroPos === '' && is_string($check_data['hero_position'] ?? null) && trim($check_data['hero_position']) !== '') {
    $sharedCheckHeroPos = trim($check_data['hero_position']);
}
if ($sharedCheckHeroPos === '') {
    foreach ($supported_langs as $langCode) {
        $langPos = $rawCheckPage[$langCode]['hero_position'] ?? '';
        if (is_string($langPos) && trim($langPos) !== '') {
            $sharedCheckHeroPos = trim($langPos);
            break;
        }
    }
}
if ($sharedCheckHeroPos === '') {
    $sharedCheckHeroPos = 'center -9rem';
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
?>

<!-- ================= BREADCRUMB SECTION START ================= -->
<div class="custom-container pt-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#checkBreadcrumbModal" title="<?php echo htmlspecialchars($txt['edit_bc'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $bc_url  = $check_data['page_breadcrumb_url'] ?? '#';
    $bc_text = $check_data['page_breadcrumb'] ?? $txt['default_bc'];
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
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#checkHeroModal" title="<?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <?php
    $hero_img = get_image_url($sharedCheckHeroImg !== '' ? $sharedCheckHeroImg : null, 'assets/img/education/servicesimg13.png');
    $hero_pos = htmlspecialchars($sharedCheckHeroPos, ENT_QUOTES, 'UTF-8');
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
    
    <!-- 1. قسم العنوان الرئيسي والوصف -->
    <div class="head-info pb-4 mb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#checkMainContentModal" title="<?php echo htmlspecialchars($txt['edit_main'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <h2 class="main-text"><?php echo htmlspecialchars((string)($check_data['main_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="par-text"><?php echo nl2br(htmlspecialchars((string)($check_data['main_desc'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
      </div>
    </div>

    <!-- 2. قسم الملاحظات الهامة (النجوم) -->
    <div class="advice-stars my-4 pb-4 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#checkNotesModal" title="<?php echo htmlspecialchars($txt['edit_notes'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <h5 class="mb-4 note-text"><?php echo htmlspecialchars((string)($check_data['note_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h5>
        <ul class="star-list list-unstyled">
          <?php 
          $notes_items = $check_data['notes'] ?? [];
          if (is_array($notes_items) && !empty($notes_items)):
              foreach ($notes_items as $note): 
                  if (empty($note)) continue;
          ?>
            <li class="mb-2">
              <p class="d-flex align-items-start">
                <img src="<?php echo htmlspecialchars(get_image_url('assets/img/starList.svg.webp'), ENT_QUOTES, 'UTF-8'); ?>" alt="" class="ms-2 me-2 flex-shrink-0" width="25"/>
                <span><?php echo $renderSafeRichHtml((string)$note); ?></span>
              </p>
            </li>
          <?php 
              endforeach; 
          else:
          ?>
            <li class="text-muted">
              <p><?php echo htmlspecialchars($txt['no_notes'], ENT_QUOTES, 'UTF-8'); ?></p>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <!-- 3. قسم الروابط والتعليمات والنتيجة النهائية -->
    <div class="links pt-2 editable-wrapper">
      <div class="edit-board-box">
        <?php if ($is_admin_active): ?>
          <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#checkLinksModal" title="<?php echo htmlspecialchars($txt['edit_links'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="bi bi-pencil-fill"></i>
          </button>
        <?php endif; ?>

        <p class="mt-3"><?php echo htmlspecialchars((string)($check_data['links_intro'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        
        <?php if (!empty($check_data['anabin_url'])): ?>
          <a href="<?php echo htmlspecialchars((string)$check_data['anabin_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars((string)$check_data['anabin_url'], ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endif; ?>
        
        <?php if (!empty($check_data['uniassist_url'])): ?>
          <a href="<?php echo htmlspecialchars((string)$check_data['uniassist_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars((string)$check_data['uniassist_url'], ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endif; ?>

        <p class="mt-5"><?php echo htmlspecialchars((string)($check_data['uni_contact_intro'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        
        <span class="span-list"><?php echo htmlspecialchars((string)($check_data['condition_1'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        <span class="span-list"><?php echo htmlspecialchars((string)($check_data['condition_2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        
        <!-- طباعة آمنة لدعم وسوم الـ HTML المخصصة والتلوين -->
        <p class="mt-5"><?php echo $renderSafeRichHtml((string)($check_data['conclusion_text'] ?? '')); ?></p>
      </div>
    </div>

  </div>
</section>
<!-- custom-services-info end -->

<?php
$check_modals_file = __DIR__ . '/includes/admin_check_modals.php';
if ($is_admin_active && is_file($check_modals_file)) { 
    include_once $check_modals_file; 
}
?>
