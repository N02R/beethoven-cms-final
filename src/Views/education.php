<?php
declare(strict_types=1);

/**
 * Beethoven CMS - Education Page View (Gold Standard MVC, Multilingual & Security Hardened)
 * متطابق بالكامل مع المعيار الهندسي المعتمد في home.php و about.php مع توحيد الصور المشتركة عبر اللغات.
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

// نصوص احتياطية مترجمة للغات الثلاث في حال خلو الحقول أو الأقسام
$i18nDefaults = [
    'de' => [
        'hero_title'     => 'Studieren in Deutschland',
        'hero_btn'       => 'Jetzt starten',
        'why_title'      => 'Warum in Deutschland studieren?',
        'timeline_title' => 'Schritte zum Studium in Deutschland',
        'services_title' => 'Bildungsdienstleistungen',
        'no_items'       => 'Derzeit sind keine Einträge verfügbar.',
        'no_steps'       => 'Derzeit sind keine Schritte hinterlegt.',
        'no_services'    => 'Derzeit sind keine Bildungsdienstleistungen verfügbar.',
        'edit_hero'      => 'Hero-Bereich bearbeiten',
        'edit_why'       => 'Vorteile bearbeiten',
        'edit_timeline'  => 'Schritte bearbeiten',
        'edit_services'  => 'Bildungsdienstleistungen bearbeiten'
    ],
    'en' => [
        'hero_title'     => 'Study in Germany',
        'hero_btn'       => 'Get Started',
        'why_title'      => 'Why Study in Germany?',
        'timeline_title' => 'Steps to Study in Germany',
        'services_title' => 'Education Services',
        'no_items'       => 'No items are currently available.',
        'no_steps'       => 'No steps are currently available.',
        'no_services'    => 'No education services are currently available.',
        'edit_hero'      => 'Edit Hero Section',
        'edit_why'       => 'Edit Why Study Section',
        'edit_timeline'  => 'Edit Timeline Steps',
        'edit_services'  => 'Edit Education Services'
    ],
    'ar' => [
        'hero_title'     => 'الدراسة في ألمانيا',
        'hero_btn'       => 'ابدأ الآن',
        'why_title'      => 'لماذا الدراسة في ألمانيا؟',
        'timeline_title' => 'خطوات الدراسة في ألمانيا',
        'services_title' => 'خدمات التعليم',
        'no_items'       => 'لا توجد عناصر مضافة حالياً.',
        'no_steps'       => 'لا توجد خطوات مضافة حالياً.',
        'no_services'    => 'لا توجد خدمات مضافة حالياً.',
        'edit_hero'      => 'تعديل الهيرو',
        'edit_why'       => 'تعديل لماذا الدراسة',
        'edit_timeline'  => 'تعديل الخطوات',
        'edit_services'  => 'تعديل خدمات التعليم'
    ]
];
$txt = $i18nDefaults[$current_lang];

// تهيئة متغيرات البيانات والإعدادات بأمان تام
$data = is_array($data ?? null) ? $data : [];
$currentSettings = is_array($currentSettings ?? null) ? $currentSettings : (is_array($settings ?? null) ? $settings : []);

// 0. دالة مساعدة لفك الإعداد الخام كـ Array دون فقدان المفاتيح المشتركة
$decodeRawSetting = function(string $settingKey, mixed $default = []) use ($data, $currentSettings): mixed {
    $raw = $data[$settingKey] ?? ($currentSettings[$settingKey] ?? (function_exists('get_setting') ? get_setting($settingKey, $default) : $default));
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }
    return is_array($raw) ? $raw : $default;
};

// 1. دالة موحدة لاستخراج بيانات أي قسم متعدد اللغات بأمان تام
$getLocalizedData = function(string $settingKey, mixed $default = []) use ($current_lang, $decodeRawSetting): mixed {
    $parsed = $decodeRawSetting($settingKey, $default);

    if (!is_array($parsed)) {
        return $default;
    }

    if (isset($parsed[$current_lang]) && is_array($parsed[$current_lang])) {
        return $parsed[$current_lang];
    }
    if (isset($parsed['de']) && is_array($parsed['de'])) {
        return $parsed['de'];
    }
    if (isset($parsed['en']) && is_array($parsed['en'])) {
        return $parsed['en'];
    }
    if (isset($parsed['ar']) && is_array($parsed['ar'])) {
        return $parsed['ar'];
    }

    return $parsed;
};

// 2. دالة تنقية الروابط وربطها ببادئة اللغة الحالية والبادئة الموحدة services + from (منع XSS و Open Redirect)
$buildLocalizedUrl = function(?string $rawUrl, bool $isEduService = false, string $fromSource = 'education') use ($current_lang): string {
    $url = trim((string)($rawUrl ?? '#'));
    if ($url === '' || $url === '#') {
        return '#';
    }
    if (preg_match('/^(javascript|data|vbscript|file):/i', $url)) {
        return '#';
    }
    if (preg_match('/^(https?:\/\/|mailto:|tel:|#)/i', $url)) {
        return $url;
    }

    $parts = explode('?', $url, 2);
    $pathPart = $parts[0];
    $queryPart = $parts[1] ?? '';

    $cleanPath = preg_replace('/^(ar|en|de)\//i', '', ltrim($pathPart, '/'));
    $cleanPath = trim((string)$cleanPath, '/');
    if ($cleanPath === '') {
        return '#';
    }

    if ($isEduService) {
        $cleanPath = preg_replace('/^(edu-services|job-services|services)\//i', '', $cleanPath);
        $cleanPath = 'services/' . ltrim((string)$cleanPath, '/');
    }

    $localized = '/' . $current_lang . '/' . $cleanPath;

    parse_str($queryPart, $queryParams);
    if (!is_array($queryParams)) {
        $queryParams = [];
    }
    if ($isEduService && $fromSource !== '' && !isset($queryParams['from'])) {
        $queryParams['from'] = $fromSource;
    }

    if (!empty($queryParams)) {
        $localized .= '?' . http_build_query($queryParams);
    }

    return $localized;
};

$is_admin_active = !empty($is_admin) && $is_admin === true;
?>
  <!-- ================= 1. EDUCATION HERO SECTION START ================= -->
<section class="education py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#eduHeroModal" title="<?php echo htmlspecialchars($txt['edit_hero'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $eduHeroRaw = $decodeRawSetting('edu_hero', []);
      $eduHeroRaw = is_array($eduHeroRaw) ? $eduHeroRaw : [];
      $edu_hero   = $getLocalizedData('edu_hero', []);
      $edu_hero   = is_array($edu_hero) ? $edu_hero : [];

      $hero_title    = $edu_hero['title'] ?? $txt['hero_title'];
      $hero_desc     = $edu_hero['desc'] ?? '';
      $hero_btn_text = $edu_hero['btn_text'] ?? $txt['hero_btn'];
      $hero_btn_url  = $buildLocalizedUrl($edu_hero['btn_url'] ?? '#');
      $sharedHeroImg = $eduHeroRaw['shared_img'] ?? ($edu_hero['img'] ?? ($eduHeroRaw['de']['img'] ?? ($eduHeroRaw['en']['img'] ?? ($eduHeroRaw['ar']['img'] ?? null))));
      $hero_bg       = get_image_url($sharedHeroImg, 'assets/img/education/hero.jpg');
      ?>
      <div class="row align-items-stretch g-5">
        <div class="col-lg-6">
          <div class="img-hero" style="background-image: url('<?php echo htmlspecialchars($hero_bg, ENT_QUOTES, 'UTF-8'); ?>'); background-size: cover; background-position: center; min-height: 350px; border-radius: 20px;"></div>
        </div>
        <div class="col-lg-6 <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
          <div class="education-info pt-2">
            <h2 class="sec-title mb-3"><?php echo htmlspecialchars((string)$hero_title, ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="main-p mb-4"><?php echo nl2br(htmlspecialchars((string)$hero_desc, ENT_QUOTES, 'UTF-8')); ?></p>
            <a href="<?php echo htmlspecialchars($hero_btn_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-education">
              <?php echo htmlspecialchars((string)$hero_btn_text, ENT_QUOTES, 'UTF-8'); ?>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- ================= EDUCATION HERO SECTION END ================= -->

<!-- ================= 2. WHY STUDY SECTION START ================= -->
<section class="study py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#eduWhyModal" title="<?php echo htmlspecialchars($txt['edit_why'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $eduWhyRaw     = $decodeRawSetting('edu_why', []);
      $eduWhyRaw     = is_array($eduWhyRaw) ? $eduWhyRaw : [];
      $sharedWhyImgs = is_array($eduWhyRaw['shared_items_img'] ?? null) ? $eduWhyRaw['shared_items_img'] : [];
      $edu_why       = $getLocalizedData('edu_why', []);
      $edu_why       = is_array($edu_why) ? $edu_why : [];

      $why_title = $edu_why['title'] ?? $txt['why_title'];
      $why_desc  = $edu_why['desc'] ?? '';
      $why_items = is_array($edu_why['items'] ?? null) ? array_values($edu_why['items']) : [];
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
            $item_desc  = $item['desc'] ?? '';
          ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">
              <div class="card choose-card h-100">
                <div class="card-body">
                  <?php if (!empty($item_img)): ?>
                    <a href="#">
                      <img src="<?php echo htmlspecialchars($item_img, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)$item_title, ENT_QUOTES, 'UTF-8'); ?>" />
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
            <p><?php echo htmlspecialchars($txt['no_items'], ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<!-- ================= WHY STUDY SECTION END ================= -->

<!-- ================= 3. TIMELINE SECTION START ================= -->
<section class="timeline-section py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#eduTimelineModal" title="<?php echo htmlspecialchars($txt['edit_timeline'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $eduTimelineRaw = $decodeRawSetting('edu_timeline', []);
      $eduTimelineRaw = is_array($eduTimelineRaw) ? $eduTimelineRaw : [];
      $sharedStepImgs = is_array($eduTimelineRaw['shared_steps_img'] ?? null)
          ? $eduTimelineRaw['shared_steps_img']
          : (is_array($eduTimelineRaw['shared_items_img'] ?? null) ? $eduTimelineRaw['shared_items_img'] : []);
      $edu_timeline   = $getLocalizedData('edu_timeline', []);
      $edu_timeline   = is_array($edu_timeline) ? $edu_timeline : [];
      $timeline_title = $edu_timeline['title'] ?? $txt['timeline_title'];
      $timeline_desc  = $edu_timeline['desc'] ?? '';
      $rawSteps       = $edu_timeline['steps'] ?? ($edu_timeline['items'] ?? []);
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
            $preparedSteps[] = [
                'num'             => sprintf('%02d', $stepIndex),
                'dot_class'       => $dots[(int)$idx % count($dots)],
                'icon_path'       => get_image_url($rawStepImg, $defaultIcon),
                'group_num_img'   => get_image_url('assets/img/vector/Group' . $stepIndex . '.png'),
                'step_num_class'  => 'step-' . $stepIndex,
                'title'           => (string)($step['title'] ?? ''),
                'subtitle'        => (string)($step['subtitle'] ?? ''),
                'desc'            => (string)($step['desc'] ?? ''),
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
            <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector-1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
            <?php $renderTimelineSteps($preparedSteps); ?>
          </div>
        </div>

        <!-- عرض الموبايل (الفيكتور واقف عمودياً من الأعلى للأسفل وقممه/قيعانه يميناً ويساراً) -->
        <div class="map-container mobile-timeline d-lg-none">
          <div class="map-box">
            <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="base" class="line-base">
            <img src="<?php echo htmlspecialchars(get_image_url('assets/img/vector/Vector-1.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="active" class="line-active">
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


<!-- ================= 4. EDUCATION SERVICES SECTION START ================= -->
<section class="edu-services py-5 editable-wrapper" dir="<?php echo htmlspecialchars($current_dir, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="edit-board-box">
    <?php if ($is_admin_active): ?>
      <button type="button" class="edit-pen" data-bs-toggle="modal" data-bs-target="#eduServicesModal" title="<?php echo htmlspecialchars($txt['edit_services'], ENT_QUOTES, 'UTF-8'); ?>">
          <i class="bi bi-pencil-fill"></i>
      </button>
    <?php endif; ?>

    <div class="custom-container">
      <?php
      $eduServicesRaw = $decodeRawSetting('edu_services', []);
      $eduServicesRaw = is_array($eduServicesRaw) ? $eduServicesRaw : [];
      $sharedSrvImgs  = is_array($eduServicesRaw['shared_items_img'] ?? null) ? $eduServicesRaw['shared_items_img'] : [];
      $edu_services   = $getLocalizedData('edu_services', []);
      $edu_services   = is_array($edu_services) ? $edu_services : [];

      $services_title = $edu_services['title'] ?? ($edu_services['section_title'] ?? $txt['services_title']);
      $services_desc  = $edu_services['desc'] ?? ($edu_services['section_subtitle'] ?? '');
      $services_items = is_array($edu_services['items'] ?? null) ? array_values($edu_services['items']) : [];

      // فهرسة العناصر الأصلية في اللغة الحالية للربط الدقيق مع shared_items_img عند الحاجة
      $rawLangItems = is_array($eduServicesRaw[$current_lang]['items'] ?? null)
          ? array_values($eduServicesRaw[$current_lang]['items'])
          : $services_items;
      ?>

      <div class="mb-5 <?php echo ($current_dir === 'rtl') ? 'text-end' : 'text-start'; ?>">
        <h2 class="sec-title mb-3"><?php echo htmlspecialchars((string)$services_title, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($services_desc)): ?>
          <p class="main-p" style="max-width: 700px;"><?php echo htmlspecialchars((string)$services_desc, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>

      <div class="row row-cols-2 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-3 text-center">
        <?php if (!empty($services_items)): ?>
          <?php foreach ($services_items as $sIdx => $item):
              if (!is_array($item)) continue;
              $final_url  = $buildLocalizedUrl($item['url'] ?? '#', true, 'education');
              $itemUrlKey = trim((string)($item['url'] ?? ''));

              $matchedSharedIdx = $sIdx;
              if ($itemUrlKey !== '' && (!isset($rawLangItems[$sIdx]) || trim((string)($rawLangItems[$sIdx]['url'] ?? '')) !== $itemUrlKey)) {
                  foreach ($rawLangItems as $rIdx => $rItem) {
                      if (is_array($rItem) && trim((string)($rItem['url'] ?? '')) === $itemUrlKey) {
                          $matchedSharedIdx = $rIdx;
                          break;
                      }
                  }
              }

              $itemImgStr = (is_string($item['img'] ?? null) && trim($item['img']) !== '') ? trim($item['img']) : null;
              $sharedImgStr = (isset($sharedSrvImgs[$matchedSharedIdx]) && is_string($sharedSrvImgs[$matchedSharedIdx]) && trim($sharedSrvImgs[$matchedSharedIdx]) !== '')
                  ? trim($sharedSrvImgs[$matchedSharedIdx])
                  : null;

              $rawSrvImg  = $itemImgStr ?? $sharedImgStr;
              $bg_img     = get_image_url($rawSrvImg, 'assets/img/home/education.jpg');
              $item_title = $item['title'] ?? '';
          ?>
            <div class="col">
              <a href="<?php echo htmlspecialchars($final_url, ENT_QUOTES, 'UTF-8'); ?>" class="text-decoration-none">
                <div class="card service-card text-white border-0 rounded-5"
                  style="background-image: url('<?php echo htmlspecialchars($bg_img, ENT_QUOTES, 'UTF-8'); ?>');">
                  <div class="card-body d-flex align-items-end justify-content-center">
                    <h6 class="card-title m-0">
                      <?php echo htmlspecialchars((string)$item_title, ENT_QUOTES, 'UTF-8'); ?>
                    </h6>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12 text-center text-muted py-4">
            <p><?php echo htmlspecialchars($txt['no_services'], ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<!-- ================= EDUCATION SERVICES SECTION END ================= -->

<?php
// تضمين موديلات التعديل الخاصة بصفحة التعليم للمشرف فقط
$edu_modals_file = __DIR__ . '/admin/admin_edu_modals.php';
if ($is_admin_active && is_file($edu_modals_file)) {
    include_once $edu_modals_file;
}
?>
