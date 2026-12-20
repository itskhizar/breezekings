<?php
/**
 * Breezekings — SEO & Permalink Helper Functions
 * 
 * Provides slug generation, ID encoding/decoding, clean URL builders,
 * and canonical helpers for top-tier Google search ranking.
 */

if (!function_exists('bk_slugify')) {
    /**
     * Converts a string into a clean, URL-friendly slug.
     */
    function bk_slugify($text, $divider = '-') {
        if (empty($text)) {
            return 'article';
        }
        // Replace non letter or digits by divider
        $text = preg_replace('~[^\pL\d]+~u', $divider, $text);
        // Transliterate
        if (function_exists('iconv')) {
            $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        }
        // Remove unwanted characters
        $text = preg_replace('~[^-\w]+~', '', $text);
        // Trim
        $text = trim($text, $divider);
        // Remove duplicate divider
        $text = preg_replace('~-+~', $divider, $text);
        // Lowercase
        $text = strtolower($text);

        return empty($text) ? 'article' : $text;
    }
}

if (!function_exists('bk_encode_id')) {
    /**
     * Obfuscate / encode numeric ID for URL-safe permalinks.
     */
    function bk_encode_id($id) {
        $id = (int)$id;
        // Simple, clean URL-safe base36 encoding with salt
        $salted = ($id * 7829) + 4091;
        return 'bk' . base_convert((string)$salted, 10, 36);
    }
}

if (!function_exists('bk_decode_id')) {
    /**
     * Decode an encoded ID back into its integer.
     */
    function bk_decode_id($encoded) {
        if (is_numeric($encoded)) {
            return (int)$encoded;
        }
        if (strpos($encoded, 'bk') === 0) {
            $raw = substr($encoded, 2);
            $num = base_convert($raw, 36, 10);
            $id = ($num - 4091) / 7829;
            if (is_int($id) || floor($id) == $id) {
                return (int)$id;
            }
        }
        // Try base64 url-safe
        $decoded = base64_decode(strtr($encoded, '-_', '+/'));
        if (is_numeric($decoded)) {
            return (int)$decoded;
        }
        return 0;
    }
}

if (!function_exists('bk_base_url')) {
    /**
     * Returns the absolute site base URL with HTTPS protocol.
     */
    function bk_base_url() {
        static $base = null;
        if ($base === null) {
            $host = $_SERVER['HTTP_HOST'] ?? 'breezekings.com';
            $is_local = (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false);
            if ($is_local) {
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                $base = $protocol . '://' . $host;
            } else {
                $clean_host = preg_replace('/^www\./i', '', $host);
                $base = 'https://' . $clean_host;
            }
        }
        return $base;
    }
}

if (!function_exists('bk_post_url')) {
    /**
     * Returns clean root-level SEO permalink for a blog post:
     * e.g. /mastering-seo-guide
     */
    function bk_post_url($post_or_id, $title = '', $slug = '') {
        if (is_array($post_or_id)) {
            $title = $post_or_id['title'] ?? '';
            $slug = $post_or_id['slug'] ?? '';
        }

        if (empty($slug) && !empty($title)) {
            $slug = bk_slugify($title);
        } elseif (empty($slug)) {
            $slug = 'post';
        }

        return '/' . ltrim($slug, '/');
    }
}

if (!function_exists('bk_category_url')) {
    /**
     * Returns clean SEO permalink for a category:
     * e.g. /category/5/technology
     */
    function bk_category_url($cat_or_id, $category_name = '') {
        $id = 0;
        if (is_array($cat_or_id)) {
            $id = (int)($cat_or_id['id'] ?? 0);
            $category_name = $cat_or_id['category'] ?? '';
        } else {
            $id = (int)$cat_or_id;
        }

        $slug = bk_slugify($category_name ?: 'category');
        return '/category/' . $id . '/' . $slug;
    }
}

if (!function_exists('bk_category_description')) {
    /**
     * Returns rich, unique 100-150 word editorial intro description for core categories
     */
    function bk_category_description($category_name = '') {
        $key = strtolower(trim($category_name));
        $descriptions = [
            'news' => "Stay ahead of global developments with Breezekings News. Our editorial team delivers fast, fact-checked reporting on breaking stories, geopolitical shifts, policy updates, and pressing cultural events shaping society today. We prioritize balanced reporting and verified sources over sensationalism, providing clear context that explains not just what happened, but why it matters to you. Whether you're tracking international affairs or local community breakthroughs, count on our timely analysis to keep you informed with objectivity and depth.",
            'business' => "Navigate modern economics, startup breakthroughs, and global markets with Breezekings Business. We decode corporate strategy, venture capital trends, inflation dynamics, entrepreneurship, and personal finance strategies for ambitious professionals. Our investigative pieces look beyond quarterly earnings to reveal how shifting consumer behaviors and disruptive tech affect real enterprises. From bootstrapping a scalable venture to understanding modern supply chains, our guides provide actionable intelligence for founders, investors, and leaders.",
            'technology' => "Explore the vanguard of digital transformation with Breezekings Technology. From breakthroughs in generative artificial intelligence and quantum computing to cybersecurity defenses, cloud architecture, consumer electronics, and ethical tech governance, we translate complex technical concepts into actionable insights. Our researchers evaluate emerging developer tools, mobile ecosystems, and automated enterprise workflows to help engineers, executives, and curious minds stay competitive in an ever-accelerating digital ecosystem.",
            'fashion' => "Step into contemporary style, sustainable aesthetics, and design innovation with Breezekings Fashion. We cover runway retrospectives, modern wardrobe architecture, ethical textiles, streetwear subcultures, and luxury craftsmanship. Our fashion correspondents explore how digital culture, circular manufacturing, and timeless tailoring intersect to redefine modern apparel. Whether you are seeking capsule wardrobe essentials, seasonal styling advice, or cultural critique of emerging designers, Breezekings curates style with intelligence and individuality.",
            'games' => "Level up your gaming knowledge with Breezekings Games. We offer comprehensive coverage of PC gaming, console releases, mobile gaming innovation, indie masterpieces, esports tournaments, and game design theory. Our editorial team analyzes gameplay mechanics, narrative worldbuilding, hardware benchmarks, and industry dynamics without the marketing hype. Whether you are looking for in-depth walkthroughs, unbiased critical reviews, or retrospectives on legendary game franchises, we celebrate interactive entertainment with passionate gamers.",
            'health' => "Empower your physical and mental well-being with Breezekings Health. Backed by peer-reviewed research and medical expert insights, we publish accessible guides on preventive wellness, mental resilience, nutritional science, fitness optimization, and holistic sleep hygiene. We demystify modern healthcare trends, debunk viral medical misinformation, and offer evidence-based habits to sustain daily vitality. Discover practical routines and compassionate guidance designed to support a balanced, energetic, and longevity-focused life.",
            'entertainment' => "Immerse yourself in cinematic storytelling, television analysis, musical culture, and pop culture commentary with Breezekings Entertainment. Our critics delve into streaming premieres, box office phenomena, artist discographies, film festival retrospectives, and the creative minds behind modern media. We examine how visual media reflects societal changes, unpacking hidden themes and narrative arcs in your favorite films and series. Experience engaging reviews, creator spotlights, and cultural critiques crafted for media enthusiasts.",
            'sports' => "Experience the passion, tactical strategy, and athletic triumph of modern competition with Breezekings Sports. From football leagues, basketball championships, tennis grand slams, and Formula 1 to combat sports and collegiate athletics, our writers provide sharp tactical analysis, match breakdowns, and player profiles. We explore the human stories behind world-class records, sports science innovations, and team management philosophies. Whether celebrating heroic victories or dissecting tactical game plans, Breezekings brings you closer to the action.",
            'lifestyle' => "Curate a fulfilling, intentional daily life with Breezekings Lifestyle. Our writers share insightful essays and practical advice on interior design, intentional living, travel adventures, culinary discoveries, career balance, and relationship dynamics. We advocate for mindfulness, sustainable habits, and mindful consumption in an overstimulated world. Explore practical tips on personal organization, creative hobbies, and cultural experiences that enrich your everyday routine with purpose, elegance, and joy."
        ];

        return $descriptions[$key] ?? ("Explore comprehensive, fact-checked reporting, expert commentary, and timely analysis in " . htmlspecialchars($category_name) . " on Breezekings. Our editorial contributors bring you rigorous articles and practical insights designed to inform, educate, and inspire our global readership.");
    }
}

if (!function_exists('bk_category_meta_description')) {
    /**
     * Returns concise, complete meta description strictly under 155 characters for SEO
     */
    function bk_category_meta_description($category_name = '') {
        $key = strtolower(trim($category_name));
        $meta_descriptions = [
            'technology'    => "Explore tech breakthroughs, AI, software engineering, gadgets, and digital security with expert reporting on Breezekings.",
            'business'      => "Insightful reporting on global markets, startup strategies, economics, and corporate leadership on Breezekings.",
            'entertainment' => "In-depth reviews and cultural commentary on cinema, television, streaming media, and music on Breezekings.",
            'health'        => "Evidence-based guides on physical fitness, mental resilience, nutritional science, and daily vitality on Breezekings.",
            'lifestyle'     => "Practical advice on digital minimalism, travel, intentional living, interior design, and personal growth on Breezekings.",
            'news'          => "Timely, balanced reporting and verified analysis on essential global events and current affairs on Breezekings."
        ];

        return $meta_descriptions[$key] ?? ("Explore comprehensive articles, analysis, and expert perspectives in " . htmlspecialchars($category_name) . " on Breezekings.");
    }
}

if (!function_exists('bk_thumb_url')) {
    /**
     * Returns absolute thumbnail URL with fallback for post images
     */
    function bk_thumb_url($featured_image = null) {
        if (!empty($featured_image)) {
            $img = trim($featured_image);
            if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) {
                return $img;
            }
            $img = ltrim($img, '/');
            if (strpos($img, 'images/') === 0) {
                return '/' . $img;
            }
            return '/images/posts/' . $img;
        }
        return '/images/blog-default.svg';
    }
}

if (!function_exists('bk_avatar_url')) {
    /**
     * Returns absolute avatar URL with initials-based demo avatar fallback
     */
    function bk_avatar_url($profile_image = null, $author_name = 'Breezekings') {
        if (!empty($profile_image)) {
            $img = trim($profile_image);
            if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) {
                return $img;
            }
            $clean = ltrim($img, '/');
            if (strpos($clean, 'images/') === 0) {
                return '/' . $clean;
            }
            if (file_exists('images/profiles/' . $clean)) {
                return '/images/profiles/' . $clean;
            }
            if (file_exists('images/' . $clean)) {
                return '/images/' . $clean;
            }
        }
        $name = rawurlencode(trim($author_name ?: 'Admin'));
        return "https://ui-avatars.com/api/?name={$name}&background=0B1F3A&color=ffffff&bold=true&size=128";
    }
}

if (!function_exists('bk_clean_text')) {
    /**
     * Strips residual editor placeholder phrases, Word/Docs fragment markers,
     * and auto-decodes HTML entities if tags were stored escaped.
     */
    function bk_clean_text($text) {
        if (empty($text)) return '';

        // ── Strip Word / Google Docs fragment markers ───────────────────────
        $text = preg_replace('/<!--(?:Start|End)Fragment-->/i', '', $text);

        // ── Auto-fix double-encoded HTML ─────────────────────────────────────
        // Detect if content was stored as HTML-entity-encoded text (e.g. &lt;p&gt;, &lt;h2&gt;)
        // If it contains encoded HTML tags, decode them to get real HTML elements
        if (preg_match('/&(?:lt|#60);(p|h[1-6]|ul|ol|li|div|span|strong|em|a|br|img|blockquote|table|style)\b/i', $text)) {
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        // ── Strip editor placeholder phrases ─────────────────────────────────
        $cleaned = preg_replace('/^<p>\s*Start writing your(?:\s+amazing\s+post\s+content\s+here|\s+amazing|\s+a)?\.{0,3}\s*<\/p>\s*/iu', '', $text);
        $cleaned = preg_replace('/^(<p[^>]*>)\s*Start writing your(?:\s+amazing\s+post\s+content\s+here|\s+amazing|\s+a)?\.{0,3}\s*/iu', '$1', $cleaned);
        $cleaned = preg_replace('/^Start writing your(?:\s+amazing\s+post\s+content\s+here|\s+amazing|\s+a)?\.{0,3}\s*/iu', '', $cleaned);
        $cleaned = preg_replace('/^Start writing or paste your article content here\.{0,3}\s*/iu', '', $cleaned);
        $cleaned = preg_replace('/Start writing your\s+amazing\s+post\s+content\s+here\.{0,3}\s*/iu', '', $cleaned);
        return trim($cleaned);
    }
}

if (!function_exists('bk_render_content')) {
    /**
     * Canonical function to safely render post body HTML.
     * Cleans placeholder text, fixes entity-encoding, strips rogue <style> or script tags,
     * ensures proper paragraph structuring, and outputs the content.
     *
     * @param  string $content  Raw DB content
     * @return string           Clean, safe HTML ready for echo
     */
    function bk_render_content($content) {
        if (empty($content)) return '';
        $clean = bk_clean_text($content);

        // Strip rogue <style> tags (such as pasted CSS styles) that break page layout
        $clean = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $clean);

        // Sanitize: strip script/iframe/object but preserve safe HTML
        $clean = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $clean);
        $clean = preg_replace('/<iframe\b[^>]*>.*?<\/iframe>/is', '', $clean);
        $clean = preg_replace('/<object\b[^>]*>.*?<\/object>/is', '', $clean);
        $clean = preg_replace('/\son\w+\s*=\s*["\'][^"\']*["\']/i', '', $clean);

        // Convert multiple consecutive <br> into proper paragraph tags for .article-content styling
        $clean = preg_replace('/(?:<br\s*\/?>\s*){2,}/i', "</p><p>", $clean);

        // Auto-wrap bare text blocks into <p> if missing paragraph tags
        if (!preg_match('/<(p|h[1-6]|ul|ol|blockquote|table|div)\b/i', $clean)) {
            $clean = '<p>' . preg_replace('/\n\s*\n/', '</p><p>', nl2br($clean)) . '</p>';
        }

        // Enforce rel="nofollow noopener noreferrer" & target="_blank" on ALL external outbound links
        // (Internal breezekings.com & relative links remain dofollow for full internal SEO crawlability)
        $clean = preg_replace_callback('/<a\b([^>]*)>/i', function ($m) {
            $attrs = $m[1];
            if (!preg_match('/href\s*=\s*["\']([^"\']+)["\']/i', $attrs, $hm)) {
                return $m[0];
            }
            $href = trim($hm[1]);
            // Skip relative, anchor, mailto, tel, javascript, and same-domain breezekings.com links
            if (
                $href === '' ||
                $href[0] === '/' && (strlen($href) < 2 || $href[1] !== '/') ||
                $href[0] === '#' ||
                preg_match('/^(mailto:|tel:|javascript:)/i', $href)
            ) {
                return $m[0];
            }
            $host = parse_url(strpos($href, '//') === 0 ? 'https:' . $href : $href, PHP_URL_HOST);
            if (empty($host) || preg_match('/(^|\.)breezekings\.com$/i', $host) || preg_match('/^(localhost|127\.0\.0\.1)$/i', $host)) {
                return $m[0];
            }

            // Ensure rel includes nofollow noopener noreferrer
            if (preg_match('/\brel\s*=\s*["\']([^"\']*)["\']/i', $attrs, $rm)) {
                $existing = preg_split('/\s+/', trim($rm[1]), -1, PREG_SPLIT_NO_EMPTY);
                foreach (['nofollow', 'noopener', 'noreferrer'] as $tok) {
                    if (!in_array($tok, $existing, true)) {
                        $existing[] = $tok;
                    }
                }
                $new_rel = implode(' ', $existing);
                $attrs = preg_replace('/\brel\s*=\s*["\'][^"\']*["\']/i', 'rel="' . $new_rel . '"', $attrs, 1);
            } else {
                $attrs .= ' rel="nofollow noopener noreferrer"';
            }

            // Ensure target="_blank"
            if (!preg_match('/\btarget\s*=/i', $attrs)) {
                $attrs .= ' target="_blank"';
            }

            return '<a' . $attrs . '>';
        }, $clean);

        return $clean;
    }
}

if (!function_exists('bk_process_uploaded_image')) {
    /**
     * Resizes and converts uploaded image to WebP if GD is supported,
     * or safely saves the original file if GD is unavailable.
     *
     * @param array  $file     $_FILES entry
     * @param string $dest_dir Target folder relative to root (e.g. 'images/posts/')
     * @param int    $max_w    Max width in pixels (default 1600)
     * @return string|false    Saved filename or false on failure
     */
    function bk_process_uploaded_image($file, $dest_dir = 'images/posts/', $max_w = 1600) {
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $dest_dir = rtrim($dest_dir, '/') . '/';
        if (!is_dir($dest_dir)) {
            @mkdir($dest_dir, 0755, true);
        }

        $orig_name  = pathinfo($file['name'], PATHINFO_FILENAME);
        $ext        = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $clean_name = bk_slugify($orig_name);
        $prefix     = time();

        // Check if GD and WebP conversion are available
        if (function_exists('imagecreatefromjpeg') && function_exists('imagewebp')) {
            $src_img = null;
            if ($ext === 'jpg' || $ext === 'jpeg') {
                $src_img = @imagecreatefromjpeg($file['tmp_name']);
            } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
                $src_img = @imagecreatefrompng($file['tmp_name']);
            } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
                $src_img = @imagecreatefromwebp($file['tmp_name']);
            }

            if ($src_img) {
                $w = imagesx($src_img);
                $h = imagesy($src_img);

                if ($w > $max_w) {
                    $new_w = $max_w;
                    $new_h = (int)round(($h / $w) * $new_w);
                    $resized = imagecreatetruecolor($new_w, $new_h);
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $src_img, 0, 0, 0, 0, $new_w, $new_h, $w, $h);
                    imagedestroy($src_img);
                    $src_img = $resized;
                }

                $webp_filename = "{$prefix}_{$clean_name}.webp";
                $target_file   = $dest_dir . $webp_filename;

                if (@imagewebp($src_img, $target_file, 85)) {
                    imagedestroy($src_img);
                    return $webp_filename;
                }
                imagedestroy($src_img);
            }
        }

        // Fallback: standard file move
        $saved_filename = "{$prefix}_{$clean_name}.{$ext}";
        $target_file    = $dest_dir . $saved_filename;
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return $saved_filename;
        }

        return false;
    }
}

