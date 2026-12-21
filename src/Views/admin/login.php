<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Multilingual Admin Login View (DE / EN / AR)
 */

if (!defined('ALLOWED_ACCESS')) {
    http_response_code(403);
    exit('Access Denied');
}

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

$translations = [
    'de' => [
        'page_title'        => 'Admin-Anmeldung - Beethoven City Services',
        'back_home'         => 'Zurück zur Hauptseite',
        'heading'           => 'Admin-Anmeldung',
        'subheading'        => 'Willkommen zurück! Bitte geben Sie Ihre Zugangsdaten ein.',
        'email_label'       => 'E-Mail-Adresse',
        'email_placeholder' => 'name@beethoven-services.de',
        'pass_label'        => 'Passwort',
        'captcha_label'     => 'Sicherheitsüberprüfung',
        'captcha_ph'        => 'Ergebnis',
        'submit_btn'        => 'Anmelden',
        'verifying'         => 'Wird überprüft...',
        'network_error'     => 'Verbindungsfehler zum Server. Bitte versuchen Sie es später erneut.',
        'lang_label'        => 'Sprache wählen',
        'logout_success' => 'Sie wurden erfolgreich abgemeldet.',
    ],
    'en' => [
        'page_title'        => 'Admin Login - Beethoven City Services',
        'back_home'         => 'Back to Main Website',
        'heading'           => 'Admin Login',
        'subheading'        => 'Welcome back, please enter your credentials to continue.',
        'email_label'       => 'Email Address',
        'email_placeholder' => 'name@beethoven-services.de',
        'pass_label'        => 'Password',
        'captcha_label'     => 'Security Verification',
        'captcha_ph'        => 'Result',
        'submit_btn'        => 'Sign In',
        'verifying'         => 'Verifying...',
        'network_error'     => 'Server connection error, please try again later.',
        'lang_label'        => 'Select Language',
        'logout_success' => 'You have been logged out successfully.',
    ],
    'ar' => [
        'page_title'        => 'تسجيل دخول المشرفين - Beethoven City Services',
        'back_home'         => 'العودة للموقع الرئيسي',
        'heading'           => 'تسجيل دخول المشرف',
        'subheading'        => 'أهلاً بك مجدداً، يرجى إدخال بياناتك للمتابعة',
        'email_label'       => 'البريد الإلكتروني',
        'email_placeholder' => 'name@beethoven-services.de',
        'pass_label'        => 'كلمة المرور',
        'captcha_label'     => 'التحقق الأمني',
        'captcha_ph'        => 'الناتج',
        'submit_btn'        => 'دخول اللوحة',
        'verifying'         => 'جاري التحقق...',
        'network_error'     => 'حدث خطأ في الاتصال بالخادم، يرجى المحاولة لاحقاً.',
        'lang_label'        => 'اختر اللغة',
        'logout_success' => 'تم تسجيل الخروج بنجاح.',
    ]
];

$t = $translations[$currentLang];
$logout_msg = (
    ($_GET['message'] ?? '') === 'logout_success'
) ? $t['logout_success'] : '';
$activeCsrfToken = $csrf_token ?? \App\Core\Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($t['page_title'], ENT_QUOTES, 'UTF-8'); ?></title>
    
    <?php if ($isRtl): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/main.css">
<link rel="stylesheet" href="/assets/css/admin/login.css">
</head>
<body>

<div class="floating-lang-wrapper">
    <div class="lang-glass-box" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars($t['lang_label'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php echo htmlspecialchars($langBadges[$currentLang], ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <div class="lang-dropdown-menu">
        <a href="/admin/login?lang=de" class="lang-option <?php echo $currentLang === 'de' ? 'active' : ''; ?>">
            <span>Deutsch</span>
            <span class="code-tag">DE</span>
        </a>
        <a href="/admin/login?lang=en" class="lang-option <?php echo $currentLang === 'en' ? 'active' : ''; ?>">
            <span>English</span>
            <span class="code-tag">EN</span>
        </a>
        <a href="/admin/login?lang=ar" class="lang-option <?php echo $currentLang === 'ar' ? 'active' : ''; ?>">
            <span>العربية</span>
            <span class="code-tag">AR</span>
        </a>
    </div>
</div>

<div class="login-card-wrapper">
    <a href="/<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>/home" class="back-home-btn">
        <i class="fa-solid <?php echo $isRtl ? 'fa-arrow-right' : 'fa-arrow-left'; ?>"></i>
        <span><?php echo htmlspecialchars($t['back_home'], ENT_QUOTES, 'UTF-8'); ?></span>
    </a>

    <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($t['heading'], ENT_QUOTES, 'UTF-8'); ?></h3>
    <p class="text-muted mb-4 small"><?php echo htmlspecialchars($t['subheading'], ENT_QUOTES, 'UTF-8'); ?></p>

    <?php if ($logout_msg !== ''): ?>
        <div class="alert alert-info text-center small mb-3">
            <?php echo htmlspecialchars($logout_msg, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div id="login-alert" class="alert <?php echo !empty($error_msg) ? 'alert-danger' : 'd-none'; ?> text-center small mb-3">
        <?php echo !empty($error_msg) ? htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') : ''; ?>
    </div>

    <form
    id="loginForm"
    method="POST"
    action="/admin/login/process"
    novalidate
    data-verifying="<?php echo htmlspecialchars($t['verifying'], ENT_QUOTES, 'UTF-8'); ?>"
    data-submit-btn="<?php echo htmlspecialchars($t['submit_btn'], ENT_QUOTES, 'UTF-8'); ?>"
    data-network-error="<?php echo htmlspecialchars($t['network_error'], ENT_QUOTES, 'UTF-8'); ?>"
>
        <input type="hidden" name="csrf_token" id="csrfTokenInput" value="<?php echo htmlspecialchars($activeCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="ui_lang" value="<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>">
        
<div class="mb-3">
    <label for="emailInput" class="form-label small fw-bold">
        <?php echo htmlspecialchars($t['email_label'], ENT_QUOTES, 'UTF-8'); ?>
    </label>

    <div class="email-field-wrapper">
        <i class="fa-solid fa-envelope email-icon" aria-hidden="true"></i>

        <input
            type="email"
            id="emailInput"
            class="form-control"
            name="email"
            required
            autocomplete="email"
            placeholder="<?php echo htmlspecialchars($t['email_placeholder'], ENT_QUOTES, 'UTF-8'); ?>"
        >
    </div>
</div>
<div class="mb-3">
    <label for="passwordInput" class="form-label small fw-bold">
        <?php echo htmlspecialchars($t['pass_label'], ENT_QUOTES, 'UTF-8'); ?>
    </label>

    <div class="password-field-wrapper">
        <input
            type="password"
            id="passwordInput"
            class="form-control"
            name="password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
        >

        <button
            type="button"
            class="password-toggle"
            id="togglePassword"
            aria-label="<?php echo $currentLang === 'ar' ? 'إظهار كلمة المرور' : ($currentLang === 'de' ? 'Passwort anzeigen' : 'Show password'); ?>"
            aria-pressed="false"
        >
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
        </button>
    </div>
</div>
        <div class="mb-4">
    <label for="captchaInput" class="form-label small fw-bold">
        <?php echo htmlspecialchars($t['captcha_label'], ENT_QUOTES, 'UTF-8'); ?>
    </label>

    <div class="d-flex gap-2 align-items-center">
        <div class="captcha-badge" id="captchaQuestion" dir="ltr">
            <?php
            echo (int)($_SESSION['captcha_num1'] ?? 0);
            ?> +
            <?php
            echo (int)($_SESSION['captcha_num2'] ?? 0);
            ?> = ?
        </div>

        <input
            type="number"
            id="captchaInput"
            class="form-control"
            name="captcha"
            required
            autocomplete="off"
            placeholder="<?php echo htmlspecialchars($t['captcha_ph'], ENT_QUOTES, 'UTF-8'); ?>"
        >
    </div>
</div>

        <button type="submit" id="submitBtn" class="btn btn-primary-custom w-100"><?php echo htmlspecialchars($t['submit_btn'], ENT_QUOTES, 'UTF-8'); ?></button>
    </form>
</div>

<script src="/assets/js/admin/login.js" defer></script>

</body>
</html>
