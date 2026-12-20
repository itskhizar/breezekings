<?php
include 'include/classes/session.php';
$site_url_d = bk_base_url();
$cur_url_d  = $site_url_d . '/disclaimer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editorial Disclaimer &amp; Advertising Disclosure | Breezekings</title>
    <meta name="title" content="Editorial Disclaimer &amp; Advertising Disclosure | Breezekings">
    <meta name="description" content="Read the Breezekings Editorial Disclaimer covering informational accuracy, health and business content notices, external links, and Google AdSense advertising disclosures.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo $cur_url_d; ?>">
    <link rel="alternate" hreflang="en" href="<?php echo $cur_url_d; ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo $cur_url_d; ?>">
    <link rel="icon" type="image/svg+xml" href="/images/breezekings-icon-red.svg">
    <meta name="theme-color" content="#0B1F3A">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Breezekings">
    <meta property="og:title" content="Editorial Disclaimer &amp; Advertising Disclosure | Breezekings">
    <meta property="og:description" content="Informational accuracy, health &amp; business notices, external links, and advertising disclosures for Breezekings.">
    <meta property="og:url" content="<?php echo $cur_url_d; ?>">
    <meta property="og:image" content="<?php echo $site_url_d; ?>/images/breezekings-icon-red.svg">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Editorial Disclaimer | Breezekings">
    <meta name="twitter:description" content="Informational accuracy, health &amp; business notices, external links, and advertising disclosures for Breezekings.">

    <!-- Schema.org -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebPage",
        "name": "Editorial Disclaimer & Advertising Disclosure | Breezekings",
        "url": "<?php echo $cur_url_d; ?>",
        "isPartOf": {
            "@type": "WebSite",
            "name": "Breezekings",
            "url": "<?php echo $site_url_d; ?>/"
        }
    }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        navy: { 800: '#1e2336', 900: '#0B1F3A', 950: '#071526' },
                        crimson: { 500: '#e12b38', 600: '#C8102E', 700: '#a31a23' }
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #fafafa; }
    </style>
</head>
<body class="text-slate-800 antialiased bg-slate-50">

    <?php include 'include/frontend_header.php'; ?>

    <div class="bg-navy-900 py-16 text-center">
        <div class="max-w-4xl mx-auto px-4">
            <span class="inline-block px-3 py-1 bg-crimson-600 text-white text-xs font-bold uppercase tracking-widest rounded-full mb-3">Editorial Standards</span>
            <h1 class="text-4xl md:text-5xl font-serif font-bold text-white mb-4">Editorial Disclaimer</h1>
            <p class="text-slate-400 text-sm">Transparency, Accuracy &amp; Advertising Disclosure</p>
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-8 md:p-14 space-y-8 text-slate-700 leading-relaxed">

            <p class="text-base md:text-lg">
                All content published on <strong>Breezekings</strong> (<a href="https://breezekings.com" class="text-crimson-600 font-bold hover:underline">breezekings.com</a>) is provided strictly for general informational, educational, and editorial purposes. While our editorial team strives for accuracy, clarity, and up-to-date reporting, we make no guarantees regarding the completeness, reliability, or suitability of any information on the Site.
            </p>

            <section class="space-y-3 pt-4 border-t border-slate-100">
                <h2 class="text-2xl font-bold text-navy-900 font-serif">1. Health &amp; Wellness Content</h2>
                <p class="text-sm text-slate-600">
                    Articles in our Health and Lifestyle sections are written for general wellness education only and do <strong>not</strong> constitute professional medical advice, diagnosis, or treatment. Always consult a qualified physician or licensed healthcare provider before making changes to your diet, exercise routine, medication, or medical care.
                </p>
            </section>

            <section class="space-y-3 pt-4 border-t border-slate-100">
                <h2 class="text-2xl font-bold text-navy-900 font-serif">2. Business, Legal &amp; Financial Information</h2>
                <p class="text-sm text-slate-600">
                    Coverage of business strategy, markets, startups, consumer topics, or legal news is intended for general commentary and does <strong>not</strong> constitute financial, investment, tax, or legal advice. Readers should seek independent advice from a certified professional before acting on any financial or legal matter.
                </p>
            </section>

            <section class="space-y-3 pt-4 border-t border-slate-100">
                <h2 class="text-2xl font-bold text-navy-900 font-serif">3. Technology &amp; Product Guides</h2>
                <p class="text-sm text-slate-600">
                    Software tutorials, AI guides, and digital tool reviews reflect publicly available specifications and editorial testing at the time of publication. Features, pricing, and third-party services may change without notice.
                </p>
            </section>

            <section class="space-y-3 pt-4 border-t border-slate-100">
                <h2 class="text-2xl font-bold text-navy-900 font-serif">4. Advertising &amp; Third-Party Links</h2>
                <p class="text-sm text-slate-600">
                    Breezekings is supported by display advertising, including <strong>Google AdSense</strong> and authorized advertising partners. Advertisements are clearly separated from editorial content and do not influence our reporting or opinions. External links are provided for reader convenience; we are not responsible for the content or privacy practices of external websites. For full details, see our <a href="/privacy-policy" class="text-crimson-600 hover:underline font-semibold">Privacy Policy</a> and <a href="/cookie-policy" class="text-crimson-600 hover:underline font-semibold">Cookie Policy</a>.
                </p>
            </section>

            <section class="space-y-3 pt-4 border-t border-slate-100">
                <h2 class="text-2xl font-bold text-navy-900 font-serif">5. Corrections &amp; Contact</h2>
                <p class="text-sm text-slate-600">
                    If you spot a factual error or have questions about our editorial standards, please contact our team at <a href="mailto:azamwaseem44@gmail.com" class="text-crimson-600 hover:underline font-semibold">azamwaseem44@gmail.com</a> or via our <a href="/contact" class="text-crimson-600 hover:underline font-semibold">Contact Us</a> page.
                </p>
            </section>

        </div>
    </div>

    <?php include 'include/frontend_footer.php'; ?>

</body>
</html>
