<?php
/**
 * Breezekings — Static Core Pages XML Sitemap
 * Route: /sitemap-pages.xml (via .htaccess)
 */

error_reporting(0);
@ini_set('display_errors', 0);

require_once __DIR__ . '/include/classes/constants.php';
require_once __DIR__ . '/include/seo_helpers.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex, follow');
header('Cache-Control: public, max-age=3600');

$site_url = bk_base_url();

if (function_exists('mysqli_report')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

$latest_post_iso = date('c', filemtime(__DIR__ . '/index.php') ?: time());
try {
    $db_conn = @mysqli_connect(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
    if ($db_conn) {
        mysqli_set_charset($db_conn, 'utf8mb4');
        $q = @mysqli_query($db_conn, "SELECT MAX(COALESCE(published_at, created_at)) AS latest_date FROM posts WHERE status = 'Published' AND is_deleted = 0");
        if ($q && ($row = mysqli_fetch_assoc($q)) && !empty($row['latest_date'])) {
            $latest_post_iso = date('c', strtotime($row['latest_date']));
        }
        @mysqli_close($db_conn);
    }
} catch (Throwable $e) {
    // Fallback to filemtime
}

$core_pages = [
    ['loc' => '/',                     'file' => 'index.php',          'changefreq' => 'daily',   'priority' => '1.0', 'lastmod' => $latest_post_iso],
    ['loc' => '/about',                'file' => 'about.php',          'changefreq' => 'monthly', 'priority' => '0.8', 'lastmod' => null],
    ['loc' => '/contact',              'file' => 'contact.php',        'changefreq' => 'monthly', 'priority' => '0.8', 'lastmod' => null],
    ['loc' => '/privacy-policy',       'file' => 'privacy-policy.php', 'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => null],
    ['loc' => '/terms-and-conditions', 'file' => 'termsofservices.php','changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => null],
    ['loc' => '/cookie-policy',        'file' => 'cookie-policy.php',  'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => null],
    ['loc' => '/disclaimer',           'file' => 'disclaimer.php',     'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => null],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($core_pages as $page) {
    $lastmod = $page['lastmod'];
    if ($lastmod === null) {
        $fp = __DIR__ . '/' . $page['file'];
        $lastmod = file_exists($fp) ? date('c', filemtime($fp)) : $latest_post_iso;
    }
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($site_url . $page['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo "    <changefreq>" . $page['changefreq'] . "</changefreq>\n";
    echo "    <priority>" . $page['priority'] . "</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>' . "\n";
