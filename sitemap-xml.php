<?php
/**
 * Breezekings — Master XML Sitemap Index
 * Routes: /sitemap-index.xml and /sitemap.xml (via .htaccess)
 *
 * Modular sitemap index architecture (pages, categories, posts + images)
 * with genuine database-driven lastmod timestamps for optimal Googlebot crawling.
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

$db_conn = false;
try {
    $db_conn = @mysqli_connect(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
    if ($db_conn) {
        mysqli_set_charset($db_conn, 'utf8mb4');
    }
} catch (Throwable $e) {
    $db_conn = false;
}

// Resolve genuine latest post modification timestamp
$latest_post_mod = date('c', filemtime(__DIR__ . '/index.php') ?: time());
if ($db_conn) {
    $q = @mysqli_query(
        $db_conn,
        "SELECT MAX(GREATEST(COALESCE(published_at, created_at), COALESCE(updated_at, created_at))) AS latest_mod
         FROM posts
         WHERE status = 'Published' AND is_deleted = 0"
    );
    if ($q && ($row = mysqli_fetch_assoc($q)) && !empty($row['latest_mod'])) {
        $latest_post_mod = date('c', strtotime($row['latest_mod']));
    }
    @mysqli_close($db_conn);
}

// Resolve latest static core page mtime
$core_files = ['index.php', 'about.php', 'contact.php', 'privacy-policy.php', 'termsofservices.php', 'cookie-policy.php', 'disclaimer.php'];
$latest_page_ts = 0;
foreach ($core_files as $cf) {
    $p = __DIR__ . '/' . $cf;
    if (file_exists($p)) {
        $mt = filemtime($p);
        if ($mt > $latest_page_ts) {
            $latest_page_ts = $mt;
        }
    }
}
$latest_page_mod = $latest_page_ts > 0 ? date('c', $latest_page_ts) : $latest_post_mod;

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$child_sitemaps = [
    ['loc' => $site_url . '/sitemap-pages.xml',      'lastmod' => $latest_page_mod],
    ['loc' => $site_url . '/sitemap-categories.xml', 'lastmod' => $latest_post_mod],
    ['loc' => $site_url . '/sitemap-posts.xml',      'lastmod' => $latest_post_mod],
];

foreach ($child_sitemaps as $sm) {
    echo "  <sitemap>\n";
    echo "    <loc>" . htmlspecialchars($sm['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . htmlspecialchars($sm['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo "  </sitemap>\n";
}

echo '</sitemapindex>' . "\n";
