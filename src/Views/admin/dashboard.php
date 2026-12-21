<?php
declare(strict_types=1);

if (!defined('ALLOWED_ACCESS')) {
    http_response_code(403);
    exit('Access Denied');
}

// 1. إدارة اللغة وحفظها من الجلسة أو الرابط
$supportedLangs = ['de', 'en', 'ar'];

if (isset($_GET['lang']) && in_array($_GET['lang'], $supportedLangs, true)) {
    $_SESSION['admin_login_lang'] = $_GET['lang'];
    $_SESSION['site_lang'] = $_GET['lang'];
}

$currentLang = $_SESSION['admin_login_lang'] ?? ($_SESSION['site_lang'] ?? 'de');
if (!in_array($currentLang, $supportedLangs, true)) {
    $currentLang = 'de';
}

$isRtl = ($currentLang === 'ar');
$dir   = $isRtl ? 'rtl' : 'ltr';

$langBadges = [
    'de' => 'DE',
    'en' => 'EN',
    'ar' => 'ع'
];

// 2. مصفوفة النصوص المترجمة للوحة التحكم
$translations = [
    'de' => [
        'page_title'       => 'Dashboard - Beethoven City Services',
        'welcome'          => 'Willkommen',
        'role_super_admin' => 'Hauptadministrator (Super Admin)',
        'role_admin'       => 'Systemadministrator (Admin)',
        'desc_part1'       => 'Willkommen im Kontrollzentrum von ',
        'brand_name'       => 'Beethoven City Services',
        'desc_part2'       => '. Hier können Sie Website-Inhalte verwalten und Beratungsanfragen mühelos bearbeiten.',
        'preview_title'    => 'Website ansehen',
        'preview_desc'     => 'Zur Hauptseite wechseln und Direktbearbeitungs-Stifte aktivieren',
        'logout_title'     => 'Abmelden',
        'logout_desc'      => 'Sicher aus dem Kontrollzentrum abmelden',
        'sys_status_label' => 'Systemstatus',
        'sys_active'       => 'Beethoven CMS - Aktiv',
        'connected_as'     => 'Angemeldet als:',
        'consult_label'    => 'Beratungsanfragen',
        'lang_label'       => 'Sprache wählen'
    ],
    'en' => [
        'page_title'       => 'Dashboard - Beethoven City Services',
        'welcome'          => 'Welcome',
        'role_super_admin' => 'Super Administrator (Super Admin)',
        'role_admin'       => 'System Administrator (Admin)',
        'desc_part1'       => 'Welcome to the control panel of ',
        'brand_name'       => 'Beethoven City Services',
        'desc_part2'       => '. From here, you can manage website content and handle consultation requests effortlessly.',
        'preview_title'    => 'Preview Website',
        'preview_desc'     => 'Go to the main site and activate live editing tools',
        'logout_title'     => 'Logout',
        'logout_desc'      => 'Securely sign out from the control panel',
        'sys_status_label' => 'System Status',
        'sys_active'       => 'Beethoven CMS - Active',
        'connected_as'     => 'Connected as:',
        'consult_label'    => 'Consultations',
        'lang_label'       => 'Select Language'
    ],
    'ar' => [
        'page_title'       => 'لوحة التحكم - بيتهوفن سيتي للخدمات الطلابية',
        'welcome'          => 'مرحباً بك',
        'role_super_admin' => 'مشرف عام (Super Admin)',
        'role_admin'       => 'مسؤول النظام (Admin)',
        'desc_part1'       => 'مرحباً بك في لوحة التحكم الخاصة بموقع ',
        'brand_name'       => 'بيتهوفن سيتي للخدمات الطلابية',
        'desc_part2'       => '، من هنا يمكنك إدارة محتوى الموقع وتلقي طلبات الاستشارة بكل سهولة.',
        'preview_title'    => 'استعراض الموقع',
        'preview_desc'     => 'الانتقال للموقع الرئيسي وتفعيل أقلام التعديل المباشر',
        'logout_title'     => 'تسجيل الخروج',
        'logout_desc'      => 'الخروج الآمن من لوحة التحكم',
        'sys_status_label' => 'حالة النظام',
        'sys_active'       => 'بيتهوفن CMS - نشط',
        'connected_as'     => 'متصل بصلاحية:',
        'consult_label'    => 'طلبات الاستشارة',
        'lang_label'       => 'اختر اللغة'
    ]
];

$t = $translations[$currentLang];

// مسار أيقونة الشعار الثابتة
$fixed_logo_icon = '/assets/img/icon.png';

// النصوص الافتراضية للشعار حسب اللغة
$defaultLogoTexts = [
    'de' => 'Beethoven Stadt Dienste (BCS)',
    'en' => 'Beethoven City Services (BCS)',
    'ar' => 'بيتهوفن سيتي للخدمات (BCS)'
];

$siteLogoTextRaw = $data['site_logo_text'] ?? '';

$siteLogoTexts = is_array($siteLogoTextRaw)
    ? $siteLogoTextRaw
    : (is_string($siteLogoTextRaw) ? json_decode($siteLogoTextRaw, true) : []);

if (!is_array($siteLogoTexts)) {
    $siteLogoTexts = [];
}

$activeLogoText = trim((string)(
    $siteLogoTexts[$currentLang] ?? ''
));

if ($activeLogoText === '') {
    $activeLogoText = $defaultLogoTexts[$currentLang];
}
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$userRole   = $_SESSION['role'] ?? 'admin';
$role_badge = ($userRole === 'super_admin') ? $t['role_super_admin'] : $t['role_admin'];
$csrf_token = $data['csrf_token'] ?? ($_SESSION['csrf_token'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?php echo htmlspecialchars((string)$csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($t['page_title'], ENT_QUOTES, 'UTF-8'); ?></title>
    
    <?php if ($isRtl): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <?php else: ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

  <!-- مربع اللغة الزجاجي العائم -->
  <div class="floating-lang-wrapper">
      <div class="lang-glass-box" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars($t['lang_label'], ENT_QUOTES, 'UTF-8'); ?>">
          <?php echo htmlspecialchars($langBadges[$currentLang], ENT_QUOTES, 'UTF-8'); ?>
      </div>
      <div class="lang-dropdown-menu">
          <a href="/admin/dashboard?lang=de" class="lang-option <?php echo $currentLang === 'de' ? 'active' : ''; ?>">.../Documents/beethoven-cms-final $ php -l src/Views/admin/dashboard.php
No syntax errors detected in src/Views/admin/dashboard.php
.../Documents/beethoven-cms-final $ php -l src/Controllers/Admin/DashboardController.php
No syntax errors detected in src/Controllers/Admin/DashboardController.php
.../Documents/beethoven-cms-final $
              <span>Deutsch</span>
              <span class="code-tag">DE</span>
          </a>
          <a href="/admin/dashboard?lang=en" class="lang-option <?php echo $currentLang === 'en' ? 'active' : ''; ?>">
              <span>English</span>
              <span class="code-tag">EN</span>
          </a>
          <a href="/admin/dashboard?lang=ar" class="lang-option <?php echo $currentLang === 'ar' ? 'active' : ''; ?>">
              <span>العربية</span>
              <span class="code-tag">AR</span>
          </a>
      </div>
  </div>

  <!-- dashboard section start -->
  <section class="dashboard-section py-5">
    <div class="container-fluid px-lg-5">
      
      <div class="main-card-wrapper">
          <div class="row align-items-stretch g-0">
            
            <!-- عمود الصورة -->
            <div class="col-lg-6">
              <div class="img-hero"></div>
            </div>

            <!-- عمود المحتوى -->
            <div class="col-lg-6">
              <div class="dashboard-card-box">
                
<!-- Brand Logo -->
<a
    href="/<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>/home"
    class="brand-logo"
>
    <img
        src="<?php echo htmlspecialchars($fixed_logo_icon, ENT_QUOTES, 'UTF-8'); ?>"
        alt="Beethoven City Services"
        class="brand-logo-img"
        width="42"
        height="42"
    >

    <span class="logo-text-stacked">
        <?php echo htmlspecialchars($activeLogoText, ENT_QUOTES, 'UTF-8'); ?>
    </span>
</a>
                <h1 class="welcome-title"><?php echo htmlspecialchars($t['welcome'], ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars((string)$admin_name, ENT_QUOTES, 'UTF-8'); ?> 👋</h1>
                <div class="role-badge">
                    <i class="fa-solid fa-shield-halved <?php echo $isRtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars((string)$role_badge, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <p class="welcome-desc">
                  <?php echo htmlspecialchars($t['desc_part1'], ENT_QUOTES, 'UTF-8'); ?><span><?php echo htmlspecialchars($t['brand_name'], ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($t['desc_part2'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <!-- الأزرار -->
                <div class="d-flex flex-column mb-4">
                    <!-- استعراض الموقع وتفعيل التعديل المباشر بنفس اللغة -->
                    <a href="/<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>/home" class="custom-card-btn primary">
                        <div class="btn-content">
                            <div class="btn-icon">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <div class="btn-text">
                                <h5><?php echo htmlspecialchars($t['preview_title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                <p><?php echo htmlspecialchars($t['preview_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>
                        <i class="fa-solid <?php echo $isRtl ? 'fa-chevron-left' : 'fa-chevron-right'; ?>"></i>
                    </a>
<!-- تسجيل الخروج -->
<form action="/admin/logout" method="POST">
    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars((string)$csrf_token, ENT_QUOTES, 'UTF-8'); ?>"
    >

    <button
        type="submit"
        class="custom-card-btn"
        style="border-color: #fee2e2; width: 100%; text-align: inherit; cursor: pointer;"
    >
        <div class="btn-content">
            <div class="btn-icon" style="color: #dc2626; background: #fee2e2;">
                <i class="fa-solid fa-right-from-bracket"></i>
            </div>

            <div class="btn-text">
                <h5 style="color: #dc2626;">
                    <?php echo htmlspecialchars($t['logout_title'], ENT_QUOTES, 'UTF-8'); ?>
                </h5>

                <p>
                    <?php echo htmlspecialchars($t['logout_desc'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
        </div>

        <i class="fa-solid <?php echo $isRtl ? 'fa-chevron-left' : 'fa-chevron-right'; ?> text-danger"></i>
    </button>
</form>
                </div>

                <!-- بطاقة المعلومات السفلية -->
                <div class="info-card">
                    <div class="info-item">
                        <h6><?php echo htmlspecialchars($t['sys_status_label'], ENT_QUOTES, 'UTF-8'); ?></h6>
                        <span><i class="fa-solid fa-circle-check text-success <?php echo $isRtl ? 'ms-1' : 'me-1'; ?>"></i> <?php echo htmlspecialchars($t['sys_active'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                            <i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($t['connected_as'], ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars((string)$userRole, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                    <div class="info-item <?php echo $isRtl ? 'text-start border-start ps-4' : 'text-end border-end pe-4'; ?> border-2">
                        <h6><?php echo htmlspecialchars($t['consult_label'], ENT_QUOTES, 'UTF-8'); ?></h6>
                        <span class="price"><?php echo (int)($data['consult_count'] ?? 0); ?></span>
                    </div>
                </div>

              </div>
            </div>

          </div>
      </div>
      
    </div>
  </section>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
