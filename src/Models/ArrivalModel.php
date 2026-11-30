<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;

class ArrivalModel
{
    private const SUPPORTED_LANGS = ['de', 'en', 'ar'];

    /**
     * جلب وتجهيز بيانات صفحة الاستقبال والوصول من جدول pages مترجمة حسب اللغة النشطة
     */
    public static function getArrivalData(?string $lang = null): array
    {
        $candidateLang = strtolower(trim((string)($lang ?? ($_SESSION['site_lang'] ?? (function_exists('get_current_lang') ? get_current_lang() : 'de')))));
        $activeLang = in_array($candidateLang, self::SUPPORTED_LANGS, true) ? $candidateLang : 'de';

        $defaultsByLang = [
            'de' => [
                'page_breadcrumb' => 'Flughafentransfer, Transport, Unterkunft & Wohnen',
            ],
            'en' => [
                'page_breadcrumb' => 'Airport Reception, Transportation, Accommodation & Housing',
            ],
            'ar' => [
                'page_breadcrumb' => 'الإستقبال في المطار، المواصلات، الإقامة والسكن',
            ],
        ];
        $fallbackLabels = $defaultsByLang[$activeLang];

        $pageRawData = [];
        try {
            $pdo  = Database::getConnection();
            $stmt = $pdo->prepare("SELECT page_data FROM pages WHERE page_key = 'arrival_page' LIMIT 1");
            $stmt->execute();
            $dbRaw = $stmt->fetchColumn();

            if (is_string($dbRaw) && $dbRaw !== '') {
                $decoded = json_decode($dbRaw, true);
                if (is_array($decoded)) {
                    $pageRawData = $decoded;
                }
            }
        } catch (\Throwable $e) {
            error_log('ArrivalModel Error: ' . $e->getMessage());
        }

        $fallbackOrder = array_values(array_unique([$activeLang, 'de', 'en', 'ar']));

        $arrival_raw = [];
        foreach ($fallbackOrder as $code) {
            if (isset($pageRawData[$code]) && is_array($pageRawData[$code])) {
                $arrival_raw = $pageRawData[$code];
                break;
            }
        }
        if (empty($arrival_raw)) {
            $arrival_raw = $pageRawData;
        }

        $resolveText = static function (string $key, string $default = '') use ($pageRawData, $arrival_raw, $fallbackOrder): string {
            if (isset($arrival_raw[$key]) && is_scalar($arrival_raw[$key]) && trim((string)$arrival_raw[$key]) !== '') {
                return (string)$arrival_raw[$key];
            }
            foreach ($fallbackOrder as $code) {
                if (isset($pageRawData[$code][$key]) && is_scalar($pageRawData[$code][$key]) && trim((string)$pageRawData[$code][$key]) !== '') {
                    return (string)$pageRawData[$code][$key];
                }
            }
            if (isset($pageRawData[$key]) && is_scalar($pageRawData[$key]) && trim((string)$pageRawData[$key]) !== '') {
                return (string)$pageRawData[$key];
            }
            return $default;
        };

        $resolveList = static function (string $key) use ($pageRawData, $arrival_raw, $fallbackOrder): array {
            if (isset($arrival_raw[$key]) && is_array($arrival_raw[$key]) && !empty($arrival_raw[$key])) {
                return array_values($arrival_raw[$key]);
            }
            foreach ($fallbackOrder as $code) {
                if (isset($pageRawData[$code][$key]) && is_array($pageRawData[$code][$key]) && !empty($pageRawData[$code][$key])) {
                    return array_values($pageRawData[$code][$key]);
                }
            }
            if (isset($pageRawData[$key]) && is_array($pageRawData[$key])) {
                return array_values($pageRawData[$key]);
            }
            return [];
        };

        $resolvedHeroImg = $resolveText('hero_img', 'assets/img/education/servicesimg9.png');

        $arrival_data = [
            'page_breadcrumb'     => $resolveText('page_breadcrumb', $fallbackLabels['page_breadcrumb']),
            'page_breadcrumb_url' => $resolveText('page_breadcrumb_url', '#'),
            'hero_img'            => $resolvedHeroImg,
            'main_title'          => $resolveText('main_title', ''),
            'main_desc'           => $resolveText('main_desc', ''),
            'advice_title'        => $resolveText('advice_title', ''),
            'advice_desc'         => $resolveText('advice_desc', ''),
            'tips'                => $resolveList('tips'),
            'note_title'          => $resolveText('note_title', ''),
            'notes'               => $resolveList('notes'),
        ];

        return [
            'arrival_data' => $arrival_data,
        ];
    }
}
