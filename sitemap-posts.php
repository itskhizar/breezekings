<?php
/**
 * Breezekings — Published Blog Posts & Google Images XML Sitemap
 * Route: /sitemap-posts.xml (via .htaccess)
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
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

if ($db_conn) {
    $posts_query = @mysqli_query(
        $db_conn,
        "SELECT id, title, slug, meta_description, featured_image, published_at, created_at, updated_at
         FROM posts
         WHERE status = 'Published' AND is_deleted = 0
         ORDER BY COALESCE(published_at, created_at) DESC, id DESC"
    );

    if ($posts_query) {
        while ($post = mysqli_fetch_assoc($posts_query)) {
            $post_url = $site_url . bk_post_url($post['id'], $post['title'], $post['slug']);
            $pub_ts   = !empty($post['published_at']) ? strtotime($post['published_at']) : strtotime($post['created_at']);
            $upd_ts   = !empty($post['updated_at']) ? strtotime($post['updated_at']) : $pub_ts;
            $mod_ts   = ($upd_ts && ($upd_ts - $pub_ts) > 86400) ? $upd_ts : $pub_ts;
            $post_mod = date('c', $mod_ts ?: time());

            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($post_url, ENT_XML1, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>" . htmlspecialchars($post_mod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
            echo "    <changefreq>monthly</changefreq>\n";
            echo "    <priority>0.9</priority>\n";

            if (!empty($post['featured_image'])) {
                $img_rel = bk_thumb_url($post['featured_image']);
                $img_url = (strpos($img_rel, 'http') === 0) ? $img_rel : ($site_url . $img_rel);
                echo "    <image:image>\n";
                echo "      <image:loc>" . htmlspecialchars($img_url, ENT_XML1, 'UTF-8') . "</image:loc>\n";
                echo "      <image:title>" . htmlspecialchars($post['title'], ENT_XML1, 'UTF-8') . "</image:title>\n";
                if (!empty($post['meta_description'])) {
                    echo "      <image:caption>" . htmlspecialchars(mb_substr(trim($post['meta_description']), 0, 160), ENT_XML1, 'UTF-8') . "</image:caption>\n";
                }
                echo "    </image:image>\n";
            }

            echo "  </url>\n";
        }
    }
    @mysqli_close($db_conn);
}

echo '</urlset>' . "\n";
