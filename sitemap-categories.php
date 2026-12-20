<?php
/**
 * Breezekings — Categories XML Sitemap
 * Route: /sitemap-categories.xml (via .htaccess)
 *
 * Includes only active categories with at least 1 published post.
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

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

if ($db_conn) {
    $cats_res = @mysqli_query(
        $db_conn,
        "SELECT c.id, c.category,
                MAX(COALESCE(p.published_at, p.created_at)) AS latest_post_date,
                COUNT(p.id) AS post_count
         FROM categories c
         INNER JOIN posts p ON p.category_id = c.id AND p.status = 'Published' AND p.is_deleted = 0
         GROUP BY c.id, c.category
         HAVING post_count > 0
         ORDER BY c.id ASC"
    );

    if ($cats_res) {
        while ($cat = mysqli_fetch_assoc($cats_res)) {
            $cat_url = $site_url . bk_category_url($cat['id'], $cat['category']);
            $cat_mod = !empty($cat['latest_post_date']) ? date('c', strtotime($cat['latest_post_date'])) : date('c');
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($cat_url, ENT_XML1, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>" . htmlspecialchars($cat_mod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.8</priority>\n";
            echo "  </url>\n";
        }
    }
    @mysqli_close($db_conn);
}

echo '</urlset>' . "\n";
