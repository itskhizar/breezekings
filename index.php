<?php
include 'include/classes/session.php';
$conn = $database->connection;

if (!$conn) {
    die("Database connection failed.");
}

// ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ SEO, Pagination & Data Gathering Before Output ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬
$site_name        = 'Breezekings';
$site_tagline     = 'AI, Technology, Business, Health, Lifestyle & News Guides';
$site_url         = bk_base_url();
$meta_description = 'Breezekings publishes practical guides and expert reporting on AI, Technology, Business, Health, Fashion, Entertainment, Lifestyle, and World News.';
$og_image         = $site_url . '/images/breezekings-og.png';

$search_q   = isset($_GET['q']) ? trim(htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8')) : '';
$page       = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page   = 12;

// 1. Fetch Hero Featured Post (deduplicated with GROUP BY p.id)
$hero = null;
$hero_id = 0;
if (!$search_q && $page === 1) {
    $featured_sql = "SELECT p.*, c.category,
                        CASE
                            WHEN u.display_name IS NOT NULL AND TRIM(u.display_name) != '' THEN TRIM(u.display_name)
                            WHEN u.username IS NOT NULL AND TRIM(u.username) != '' THEN TRIM(u.username)
                            WHEN p.author IS NOT NULL AND TRIM(p.author) != '' THEN TRIM(p.author)
                            ELSE 'BreezeKings Editorial'
                        END as author_name,
                        u.profile_image as author_avatar
                     FROM posts p
                     LEFT JOIN categories c ON p.category_id = c.id
                     LEFT JOIN users u ON ((p.author_id IS NOT NULL AND p.author_id > 0 AND p.author_id = u.id) OR p.author = u.registration_no OR p.author = u.username OR p.author = u.display_name)
                     WHERE p.status = 'Published' AND p.is_deleted = 0 AND p.is_featured = 1
                     GROUP BY p.id
                     ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
                     LIMIT 1";
    $featured_res = $database->query($featured_sql);
    if (!$featured_res || mysqli_num_rows($featured_res) === 0) {
        $featured_res = $database->query(
            "SELECT p.*, c.category,
                CASE
                    WHEN u.display_name IS NOT NULL AND TRIM(u.display_name) != '' THEN TRIM(u.display_name)
                    WHEN u.username IS NOT NULL AND TRIM(u.username) != '' THEN TRIM(u.username)
                    WHEN p.author IS NOT NULL AND TRIM(p.author) != '' THEN TRIM(p.author)
                    ELSE 'BreezeKings Editorial'
                END as author_name,
                u.profile_image as author_avatar
             FROM posts p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN users u ON ((p.author_id IS NOT NULL AND p.author_id > 0 AND p.author_id = u.id) OR p.author = u.registration_no OR p.author = u.username OR p.author = u.display_name)
             WHERE p.status = 'Published' AND p.is_deleted = 0
             GROUP BY p.id
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT 1"
        );
    }
    if ($featured_res && mysqli_num_rows($featured_res) > 0) {
        $hero = mysqli_fetch_assoc($featured_res);
        $hero_id = (int)$hero['id'];
    }
}

// 2. Fetch Posts (Search or Paginated Latest)
$posts_list = [];
$total_posts = 0;
$total_pages = 1;

if ($search_q) {
    $res = $database->search_posts($search_q);
    if ($res) {
        $seen = [];
        while ($row = mysqli_fetch_assoc($res)) {
            if (!isset($seen[$row['id']])) {
                $seen[$row['id']] = true;
                $posts_list[] = $row;
            }
        }
    }
    $total_posts = count($posts_list);
} else {
    $exclude_hero = ($page === 1) ? $hero_id : 0;
    $total_posts  = $database->count_published_posts($page === 1 ? $hero_id : 0);
    $total_pages  = max(1, (int)ceil($total_posts / $per_page));
    if ($page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $per_page;
    $res = $database->get_paginated_posts($per_page, $offset, $exclude_hero);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $posts_list[] = $row;
        }
    }
}

// 3. Fetch Active Categories & Trending Posts
$categories_list = [];
$cats_res = $database->get_all_categories(true);
if ($cats_res) {
    while ($c = mysqli_fetch_assoc($cats_res)) {
        $categories_list[] = $c;
    }
}

$trending_list = [];
$trend_res = $database->get_popular_posts(6);
if ($trend_res) {
    while ($tr = mysqli_fetch_assoc($trend_res)) {
        if ((int)$tr['id'] !== $hero_id) {
            $trending_list[] = $tr;
        }
        if (count($trending_list) >= 4) break;
    }
}

// 4. Canonical, Prev/Next & Title
$current_url = ($page > 1 && !$search_q) ? ($site_url . '/?page=' . $page) : ($site_url . '/');
$prev_url    = (!$search_q && $page > 1) ? ($page === 2 ? $site_url . '/' : $site_url . '/?page=' . ($page - 1)) : '';
$next_url    = (!$search_q && $page < $total_pages) ? ($site_url . '/?page=' . ($page + 1)) : '';

if ($search_q) {
    $page_title = 'Search: ' . $search_q . ' | ' . $site_name;
} elseif ($page > 1) {
    $page_title = 'Latest Articles ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Page ' . $page . ' | ' . $site_name;
} else {
    $page_title = $site_name . ' | ' . $site_tagline;
}

// 5. Build ItemList JSON-LD for Google Rich Discovery & AEO/GEO
$item_list_elements = [];
$pos = 1;
if ($hero) {
    $item_list_elements[] = [
        '@type'    => 'ListItem',
        'position' => $pos++,
        'url'      => $site_url . bk_post_url($hero),
        'name'     => $hero['title'],
    ];
}
foreach ($posts_list as $p_item) {
    $item_list_elements[] = [
        '@type'    => 'ListItem',
        'position' => $pos++,
        'url'      => $site_url . bk_post_url($p_item),
        'name'     => $p_item['title'],
    ];
}

// 6. AEO/GEO FAQ items
$home_faqs = [
    [
        'q' => 'What topics does Breezekings cover?',
        'a' => 'Breezekings publishes practical, well-researched articles across AI, Technology, Business, Health, Entertainment, Fashion, Lifestyle, and World News ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â written for readers who want actionable insights rather than clickbait.'
    ],
    [
        'q' => 'How often are new guides and articles published on Breezekings?',
        'a' => 'Our editorial team publishes and updates articles regularly across our core categories, with every guide reviewed for clarity, factual accuracy, and up-to-date references.'
    ],
    [
        'q' => 'Are Breezekings articles free to read?',
        'a' => 'Yes. All guides, tutorials, news analysis, and category archives on Breezekings are completely free to read and supported by non-intrusive display advertising.'
    ],
    [
        'q' => 'How can I suggest a story or contact the Breezekings editorial team?',
        'a' => 'You can reach our editors anytime through our Contact Us page or by emailing azamwaseem44@gmail.com for story tips, corrections, or partnership inquiries.'
    ]
];
$faq_schema_entities = [];
foreach ($home_faqs as $fq) {
    $faq_schema_entities[] = [
        '@type' => 'Question',
        'name'  => $fq['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text'  => $fq['a'],
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Primary SEO ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $meta_description; ?>">
    <meta name="keywords" content="breezekings, AI guides, technology news, business strategy, health tips, lifestyle, fashion, entertainment, online tools">
    <meta name="author" content="Breezekings Editorial">
    <meta name="robots" content="<?php echo $search_q ? 'noindex, follow' : 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1'; ?>">
    <link rel="canonical" href="<?php echo $current_url; ?>">
    <link rel="alternate" hreflang="en" href="<?php echo $current_url; ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo $current_url; ?>">
    <?php if ($prev_url): ?><link rel="prev" href="<?php echo $prev_url; ?>"><?php endif; ?>
    <?php if ($next_url): ?><link rel="next" href="<?php echo $next_url; ?>"><?php endif; ?>

    <!-- Favicon & Feeds -->
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/images/breezekings-icon-red.svg">
    <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="alternate" type="application/rss+xml" title="Breezekings RSS Feed" href="<?php echo $site_url; ?>/rss.xml">
    <meta name="theme-color" content="#0B1F3A">

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Open Graph ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo $site_name; ?>">
    <meta property="og:title" content="<?php echo $page_title; ?>">
    <meta property="og:description" content="<?php echo $meta_description; ?>">
    <meta property="og:url" content="<?php echo $current_url; ?>">
    <meta property="og:image" content="<?php echo $og_image; ?>">
    <meta property="og:image:secure_url" content="<?php echo $og_image; ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="en_US">

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Twitter Card ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $page_title; ?>">
    <meta name="twitter:description" content="<?php echo $meta_description; ?>">
    <meta name="twitter:image" content="<?php echo $og_image; ?>">

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Schema.org: WebSite, Organization, ItemList & FAQPage (SEO + AEO + GEO) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <script type="application/ld+json">
    <?php
    $graph = [
        [
            '@type'       => 'WebSite',
            '@id'         => $site_url . '/#website',
            'name'        => 'Breezekings',
            'url'         => $site_url . '/',
            'description' => $meta_description,
            'inLanguage'  => 'en-US',
            'potentialAction' => [
                '@type'  => 'SearchAction',
                'target' => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $site_url . '/?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            '@type' => 'Organization',
            '@id'   => $site_url . '/#organization',
            'name'  => 'Breezekings',
            'url'   => $site_url . '/',
            'logo'  => [
                '@type' => 'ImageObject',
                'url'   => $site_url . '/images/breezekings-icon-red.svg',
            ],
            'contactPoint' => [
                '@type'       => 'ContactPoint',
                'email'       => 'azamwaseem44@gmail.com',
                'contactType' => 'customer support',
            ],
        ],
        [
            '@type'           => 'ItemList',
            '@id'             => $current_url . '#itemlist',
            'name'            => 'Latest Articles on Breezekings',
            'numberOfItems'   => count($item_list_elements),
            'itemListElement' => $item_list_elements,
        ],
    ];
    if ($page === 1 && !$search_q) {
        $graph[] = [
            '@type'      => 'FAQPage',
            '@id'        => $site_url . '/#faq',
            'mainEntity' => $faq_schema_entities,
        ];
    }
    echo json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    ?>
    </script>

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Production Compiled Tailwind CSS (Zero CDN Warning) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <link rel="stylesheet" href="/css/tailwind.min.css?v=5">

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Google Fonts & Icons ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .card-img-wrap { overflow: hidden; }
        .card-img-wrap img { transition: transform 0.55s cubic-bezier(.22, 1, .36, 1); }
        .group:hover .card-img-wrap img { transform: scale(1.05); }
        .hero-overlay { background: linear-gradient(180deg, rgba(11,31,58,0.08) 0%, rgba(11,31,58,0.58) 52%, rgba(11,31,58,0.96) 100%); }
        .section-title { position: relative; padding-left: 14px; }
        .section-title::before { content: ''; position: absolute; left: 0; top: 3px; bottom: 3px; width: 4px; background: #C8102E; border-radius: 2px; }
        @keyframes ticker-scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .marquee-track { display: inline-flex; white-space: nowrap; animation: ticker-scroll 38s linear infinite; }
        .marquee-track:hover { animation-play-state: paused; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="text-slate-800 antialiased selection:bg-crimson-500 selection:text-white">

    <?php include 'include/frontend_header.php'; ?>

    <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ TRENDING TICKER ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
    <div class="bg-crimson-600 text-white text-[11px] font-semibold py-2 overflow-hidden relative z-40 shadow-sm" aria-label="Trending articles">
        <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-4 overflow-hidden">
            <span class="shrink-0 tracking-[.15em] font-bold font-mono text-[10px] border-r border-white/30 pr-4">TRENDING NOW</span>
            <div class="overflow-hidden flex-1">
                <div class="marquee-track text-white/95">
                    <?php
                    $ticker_posts = $database->get_popular_posts(6);
                    $tick_html = '';
                    if ($ticker_posts) {
                        while ($tp = mysqli_fetch_assoc($ticker_posts)) {
                            $tp_url = bk_post_url($tp);
                            $tick_html .= '<a href="' . $tp_url . '" class="hover:underline mr-10 transition-colors">' . htmlspecialchars($tp['title']) . ' &nbsp;&#8226;</a>';
                        }
                    }
                    echo $tick_html . $tick_html;
                    ?>
                </div>
            </div>
        </div>
    </div>

    <main id="main-content" class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-20">

        <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ TOPIC HUB BAR (Swipeable on Mobile + Googlebot Topical Signals) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
        <nav aria-label="Browse categories" class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:pb-0 flex-nowrap sm:flex-wrap">
                <a href="/" class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-colors <?php echo !$search_q ? 'bg-navy-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-navy-900'; ?>">
                    All Stories
                </a>
                <?php foreach ($categories_list as $cat):
                    $c_url   = bk_category_url($cat['id'], $cat['category']);
                    $c_name  = htmlspecialchars($cat['category']);
                    $c_count = (int)$cat['post_count'];
                ?>
                    <a href="<?php echo $c_url; ?>" class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white text-slate-700 border border-slate-200 hover:bg-crimson-600 hover:text-white hover:border-crimson-600 transition-colors flex items-center gap-1.5">
                        <span><?php echo $c_name; ?></span>
                        <span class="text-[10px] opacity-65"><?php echo $c_count; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <form action="/" method="GET" role="search" aria-label="Search articles" class="w-full sm:w-64 relative">
                <label for="home-search" class="sr-only">Search articles</label>
                <input type="search" id="home-search" name="q" value="<?php echo $search_q; ?>" placeholder="Search guides &amp; topics..." class="w-full bg-white border border-slate-200 rounded-full py-2 pl-4 pr-10 text-xs text-slate-800 focus:outline-none focus:border-crimson-600">
                <button type="submit" aria-label="Search" class="absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-crimson-600 text-white flex items-center justify-center hover:bg-crimson-700 transition-colors">
                    <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                </button>
            </form>
        </nav>

        <?php if ($hero && !$search_q && $page === 1):
            $hero_thumb    = bk_thumb_url($hero['featured_image']);
            $hero_raw_date = !empty($hero['published_at']) ? $hero['published_at'] : $hero['created_at'];
            $hero_date_fmt = date('M d, Y', strtotime($hero_raw_date));
            $hero_iso      = date('c', strtotime($hero_raw_date));
            $hero_read     = $database->getReadingTime($hero['content']);
            $hero_author   = htmlspecialchars(!empty($hero['author_name']) ? $hero['author_name'] : 'BreezeKings Editorial');
            $hero_avatar   = bk_avatar_url($hero['author_avatar'] ?? null, $hero_author);
            $hero_cat      = htmlspecialchars($hero['category'] ?? 'Featured');
            $hero_title    = htmlspecialchars($hero['title']);
            $hero_excerpt  = htmlspecialchars(bk_clean_text(!empty($hero['excerpt']) ? $hero['excerpt'] : substr(strip_tags($hero['content']), 0, 170) . 'ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦'));
            $hero_url      = bk_post_url($hero);
        ?>
        <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ BALANCED MAGAZINE HERO (8-col Hero + 4-col Must-Read Stack) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
        <section aria-label="Featured and trending stories" class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-14 items-stretch">

            <!-- Left 8 Columns: Featured Lead Story -->
            <article class="lg:col-span-8 flex" itemscope itemtype="https://schema.org/BlogPosting">
                <a href="<?php echo $hero_url; ?>" itemprop="url" class="relative w-full min-h-[380px] lg:min-h-[480px] rounded-2xl overflow-hidden group card-img-wrap shadow-xl block">
                    <img src="<?php echo $hero_thumb; ?>" alt="<?php echo $hero_title; ?>" itemprop="image"
                         class="absolute inset-0 w-full h-full object-cover" width="900" height="500"
                         loading="eager" fetchpriority="high" onerror="this.src='/images/blog-default.svg'">
                    <div class="absolute inset-0 hero-overlay"></div>
                    <div class="absolute bottom-0 left-0 right-0 p-6 sm:p-8 lg:p-10">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span class="bg-crimson-600 text-white text-[10px] font-bold uppercase tracking-[.14em] px-3 py-1 rounded-sm" itemprop="articleSection">
                                <?php echo $hero_cat; ?>
                            </span>
                            <span class="bg-amber-400 text-navy-950 text-[10px] font-bold uppercase tracking-[.14em] px-3 py-1 rounded-sm flex items-center gap-1">
                                <i class="fa-solid fa-star text-[8px]"></i> Editor's Pick
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-serif font-bold text-white leading-tight mb-3 group-hover:text-slate-100 transition-colors" itemprop="headline">
                            <?php echo $hero_title; ?>
                        </h1>
                        <p class="text-slate-200 text-sm sm:text-base mb-5 line-clamp-2 max-w-2xl" itemprop="description">
                            <?php echo $hero_excerpt; ?>
                        </p>
                        <div class="flex flex-wrap items-center gap-3 text-slate-300 text-[11px] font-semibold uppercase tracking-wider">
                            <div class="flex items-center gap-2" itemprop="author" itemscope itemtype="https://schema.org/Person">
                                <img src="<?php echo $hero_avatar; ?>" alt="<?php echo $hero_author; ?>" width="24" height="24" class="w-6 h-6 rounded-full border border-white/30 object-cover" onerror="this.src='/images/avatar.png'">
                                <span itemprop="name"><?php echo $hero_author; ?></span>
                            </div>
                            <span class="opacity-40">&bull;</span>
                            <time datetime="<?php echo $hero_iso; ?>" itemprop="datePublished"><?php echo $hero_date_fmt; ?></time>
                            <span class="opacity-40">&bull;</span>
                            <span><i class="fa-regular fa-clock mr-1"></i><?php echo $hero_read; ?> min read</span>
                        </div>
                    </div>
                </a>
            </article>

            <!-- Right 4 Columns: Trending / Must-Read Editorial Stack -->
            <aside class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col justify-between" aria-label="Must read stories">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <h2 class="text-xs font-extrabold uppercase tracking-[.16em] text-navy-900 flex items-center gap-2">
                            <i class="fa-solid fa-fire-flame-curved text-crimson-600"></i> Must Read Today
                        </h2>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Most Popular</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <?php $rank = 1; foreach ($trending_list as $tr):
                            $tr_thumb = bk_thumb_url($tr['featured_image']);
                            $tr_title = htmlspecialchars($tr['title']);
                            $tr_url   = bk_post_url($tr);
                            $tr_date  = date('M d, Y', strtotime(!empty($tr['published_at']) ? $tr['published_at'] : $tr['created_at']));
                        ?>
                        <article class="py-3.5 first:pt-0 last:pb-0 flex items-start gap-3 group">
                            <span class="font-serif font-extrabold text-xl text-slate-200 group-hover:text-crimson-600 transition-colors leading-none select-none w-6 shrink-0">
                                0<?php echo $rank++; ?>
                            </span>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-sm font-serif font-bold text-navy-900 leading-snug group-hover:text-crimson-600 transition-colors line-clamp-2">
                                    <a href="<?php echo $tr_url; ?>"><?php echo $tr_title; ?></a>
                                </h3>
                                <div class="flex items-center gap-2 mt-1.5 text-[10px] font-semibold text-slate-400">
                                    <span><?php echo $tr_date; ?></span>
                                    <span>&bull;</span>
                                    <span class="text-crimson-600"><?php echo number_format((int)$tr['views']); ?> views</span>
                                </div>
                            </div>
                            <a href="<?php echo $tr_url; ?>" tabindex="-1" aria-hidden="true" class="w-16 h-14 rounded-lg overflow-hidden shrink-0 border border-slate-100 card-img-wrap block">
                                <img src="<?php echo $tr_thumb; ?>" alt="<?php echo $tr_title; ?>" width="64" height="56" loading="lazy" class="w-full h-full object-cover" onerror="this.src='/images/blog-default.svg'">
                            </a>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-medium">Fresh guides every week</span>
                    <a href="/rss.xml" target="_blank" class="font-bold text-crimson-600 hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-rss text-[10px]"></i> RSS Feed
                    </a>
                </div>
            </aside>
        </section>
        <?php endif; ?>

        <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ LATEST STORIES 3-COLUMN EDITORIAL GRID (With SEO Pagination) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
        <section aria-label="Latest articles" class="mb-16">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-7">
                <?php if ($search_q): ?>
                    <h1 class="text-2xl sm:text-3xl font-serif font-bold text-navy-900 section-title">
                        Search Results for &ldquo;<?php echo $search_q; ?>&rdquo;
                        <span class="text-sm font-sans font-medium text-slate-400 ml-2">(<?php echo $total_posts; ?> found)</span>
                    </h1>
                    <a href="/" class="text-xs font-bold text-crimson-600 hover:underline">ÃƒÂ¢Ã¢â‚¬Â Ã‚Â Clear Search</a>
                <?php else: ?>
                    <h2 class="text-2xl sm:text-3xl font-serif font-bold text-navy-900 section-title">
                        <?php echo $page > 1 ? 'Latest Stories ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Page ' . $page : 'Latest Stories'; ?>
                    </h2>
                    <span class="text-xs font-semibold text-slate-500">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($posts_list)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7" role="list">
                <?php foreach ($posts_list as $post):
                    $thumb         = bk_thumb_url($post['featured_image']);
                    $post_raw_date = !empty($post['published_at']) ? $post['published_at'] : $post['created_at'];
                    $post_date     = date('M d, Y', strtotime($post_raw_date));
                    $post_iso      = date('c', strtotime($post_raw_date));
                    $read_time     = $database->getReadingTime($post['content']);
                    $cat_name      = htmlspecialchars($post['category'] ?? 'General');
                    $post_title    = htmlspecialchars($post['title']);
                    $raw_excerpt   = !empty($post['excerpt']) ? $post['excerpt'] : substr(strip_tags($post['content']), 0, 145) . 'ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦';
                    $excerpt       = htmlspecialchars(bk_clean_text($raw_excerpt));
                    $author_name   = htmlspecialchars(!empty($post['author_name']) ? $post['author_name'] : 'BreezeKings Editorial');
                    $author_avatar = bk_avatar_url($post['author_avatar'] ?? null, $author_name);
                    $post_url      = bk_post_url($post);
                    $cat_url       = bk_category_url($post['category_id'], $post['category'] ?? 'General');
                ?>
                <article class="bg-white rounded-xl border border-slate-200/80 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden flex flex-col group" role="listitem" itemscope itemtype="https://schema.org/BlogPosting">
                    <a href="<?php echo $post_url; ?>" class="block aspect-[16/10] card-img-wrap relative bg-slate-100" itemprop="url" tabindex="-1" aria-hidden="true">
                        <img src="<?php echo $thumb; ?>" alt="<?php echo $post_title; ?>" itemprop="image"
                             class="w-full h-full object-cover" width="480" height="300" loading="lazy" onerror="this.src='/images/blog-default.svg'">
                    </a>
                    <div class="p-6 flex-1 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <a href="<?php echo $cat_url; ?>" class="bg-crimson-50 text-crimson-700 text-[10px] font-bold uppercase tracking-[.12em] px-2.5 py-1 rounded-sm hover:bg-crimson-600 hover:text-white transition-colors" itemprop="articleSection">
                                <?php echo $cat_name; ?>
                            </a>
                            <span class="text-[11px] text-slate-400 font-medium">
                                <i class="fa-regular fa-clock mr-1"></i><?php echo $read_time; ?> min read
                            </span>
                        </div>
                        <h3 class="text-lg font-serif font-bold text-navy-900 mb-2.5 leading-snug group-hover:text-crimson-600 transition-colors line-clamp-2" itemprop="headline">
                            <a href="<?php echo $post_url; ?>"><?php echo $post_title; ?></a>
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed flex-1 line-clamp-3 mb-5" itemprop="description">
                            <?php echo $excerpt; ?>
                        </p>
                        <div class="flex items-center justify-between pt-4 border-t border-slate-100 text-[11px] text-slate-500">
                            <div class="flex items-center gap-2 min-w-0" itemprop="author" itemscope itemtype="https://schema.org/Person">
                                <img src="<?php echo $author_avatar; ?>" alt="<?php echo $author_name; ?>" width="22" height="22" class="w-5 h-5 rounded-full border border-slate-200 object-cover shrink-0" onerror="this.src='/images/avatar.png'">
                                <span class="truncate font-medium text-slate-700" itemprop="name"><?php echo $author_name; ?></span>
                            </div>
                            <time datetime="<?php echo $post_iso; ?>" itemprop="datePublished" class="shrink-0 text-slate-400"><?php echo $post_date; ?></time>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ SEO-Friendly Server-Side Pagination ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
            <?php if (!$search_q && $total_pages > 1): ?>
            <nav aria-label="Article pagination" class="mt-12 flex flex-wrap items-center justify-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="<?php echo $page === 2 ? '/' : '/?page=' . ($page - 1); ?>" rel="prev" class="px-4 py-2 rounded-lg bg-white border border-slate-200 text-xs font-bold text-navy-900 hover:bg-navy-900 hover:text-white transition-colors">
                        <i class="fa-solid fa-chevron-left mr-1"></i> Previous
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $total_pages; $p++):
                    $p_href = ($p === 1) ? '/' : '/?page=' . $p;
                ?>
                    <a href="<?php echo $p_href; ?>" <?php echo $p === $page ? 'aria-current="page"' : ''; ?>
                       class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold transition-colors <?php echo $p === $page ? 'bg-crimson-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:border-navy-900'; ?>">
                        <?php echo $p; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="/?page=<?php echo $page + 1; ?>" rel="next" class="px-4 py-2 rounded-lg bg-white border border-slate-200 text-xs font-bold text-navy-900 hover:bg-navy-900 hover:text-white transition-colors">
                        Next <i class="fa-solid fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

            <?php else: ?>
            <div class="bg-white rounded-2xl border border-slate-200 py-16 px-6 text-center">
                <i class="fa-solid fa-magnifying-glass text-slate-300 text-3xl mb-3"></i>
                <p class="text-slate-700 font-semibold text-base mb-1">No matching articles found</p>
                <p class="text-slate-500 text-sm mb-4">Try searching for another topic or browse our categories above.</p>
                <a href="/" class="inline-block px-5 py-2.5 rounded-lg bg-crimson-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-crimson-700 transition-colors">Back to Home</a>
            </div>
            <?php endif; ?>
        </section>

        <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ EXPLORE BY TOPIC HUBS (Internal Linking & Topical Authority) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
        <?php if (!$search_q && !empty($categories_list)): ?>
        <section aria-label="Explore topics" class="mb-16">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-serif font-bold text-navy-900 section-title">Explore by Topic</h2>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider"><?php echo count($categories_list); ?> Active Hubs</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <?php foreach ($categories_list as $cat):
                    $c_url   = bk_category_url($cat['id'], $cat['category']);
                    $c_name  = htmlspecialchars($cat['category']);
                    $c_count = (int)$cat['post_count'];
                    $c_desc  = htmlspecialchars(bk_category_meta_description($cat['category']));
                ?>
                <a href="<?php echo $c_url; ?>" class="bg-white border border-slate-200 rounded-xl p-5 hover:border-crimson-600 hover:shadow-md transition-all group flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-serif font-bold text-lg text-navy-900 group-hover:text-crimson-600 transition-colors"><?php echo $c_name; ?></h3>
                            <span class="text-[10px] font-bold bg-slate-100 text-slate-600 group-hover:bg-crimson-600 group-hover:text-white px-2 py-0.5 rounded-full transition-colors"><?php echo $c_count; ?> articles</span>
                        </div>
                        <p class="text-xs text-slate-500 leading-relaxed line-clamp-2"><?php echo $c_desc; ?></p>
                    </div>
                    <span class="mt-4 text-[11px] font-bold text-crimson-600 uppercase tracking-wider flex items-center gap-1">
                        Browse <?php echo $c_name; ?> <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ AEO / GEO EDITORIAL FAQ SECTION (Google AI Overviews & Featured Snippets) ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
        <?php if (!$search_q && $page === 1): ?>
        <section aria-label="Frequently asked questions about Breezekings" class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 shadow-sm">
            <div class="max-w-3xl mb-6">
                <span class="text-[10px] font-extrabold uppercase tracking-[.18em] text-crimson-600">Editorial Overview</span>
                <h2 class="text-2xl sm:text-3xl font-serif font-bold text-navy-900 mt-1">Frequently Asked Questions</h2>
                <p class="text-sm text-slate-600 mt-2">Quick answers about Breezekings, our editorial standards, and how to explore our guides.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <?php foreach ($home_faqs as $fq): ?>
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-100">
                    <h3 class="font-serif font-bold text-base text-navy-900 mb-2"><?php echo htmlspecialchars($fq['q']); ?></h3>
                    <p class="text-sm text-slate-600 leading-relaxed"><?php echo htmlspecialchars($fq['a']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    </main>

    <?php include 'include/frontend_footer.php'; ?>

</body>
</html>
