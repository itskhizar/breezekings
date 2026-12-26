# Breezekings (`breezekings.com`) — Master Implementation Memory & Changelog

> **Purpose:** Single source of truth for everything implemented, audited, and locked on `breezekings.com`.
> **Rule for every future session:** Read this file before making any site, SEO, blog, UI/UX, or infra change. Do **not** revert or undo any locked guardrail below.

---

## 1. Platform & Deployment Architecture
- **Domain:** `https://breezekings.com` (canonical HTTPS, non-www).
- **Stack:** PHP 8.3 + MySQL (`mysqli`), Apache/LiteSpeed on Namecheap cPanel, Cloudflare Edge Proxy, compiled production Tailwind CSS v3 (`css/tailwind.min.css`, zero CDN script).
- **Deployment:** GitHub (`https://github.com/itskhizar/breezekings.git`, `main` branch) → Namecheap cPanel Git Version Control (`.cpanel.yml` deploys via `git archive HEAD | tar -x` excluding `.cpanel.yml`, `docs`, `sql`, `src`, `tailwind.config.js`).
- **Cloudflare Locked Settings:**
  - **SSL/TLS Mode:** `Full` (do NOT switch to `Full (strict)` unless a valid Cloudflare Origin Cert is installed in cPanel, otherwise Cloudflare throws `HTTP 526`).
  - **HTTP/3 (with QUIC):** `OFF` (prevents `ERR_QUIC_PROTOCOL_ERROR` on regional ISPs).
  - **0-RTT Connection Resumption:** `OFF` (prevents `ERR_CONNECTION_CLOSED` resets).

---

## 2. Locked Technical SEO, GEO/AEO, Security, Accessibility & AdSense Guardrails

| Area | Status | Locked Implementation Details |
| :--- | :--- | :--- |
| **Robots & AI Crawlers** | Locked | `robots.txt` explicitly allows all 22 major AI Search & AI Training crawlers (`GPTBot`, `OAI-SearchBot`, `ChatGPT-User`, `ClaudeBot`, `Claude-SearchBot`, `Claude-Web`, `anthropic-ai`, `PerplexityBot`, `Perplexity-User`, `Google-Extended`, `Applebot`, `Applebot-Extended`, `CCBot`, `Meta-ExternalAgent`, `Meta-ExternalFetcher`, `Amazonbot`, `Bytespider`, `cohere-ai`, `Diffbot`, `YouBot`, `DuckAssistBot`, `MistralAI-User`). Disallows admin/backend routes and search/filter params (`?q=`, `?search=`, `?sort=`, `?filter=`, `?tag=`, `?order=`, `?logout=`, `?msg=`). |
| **Modular XML Sitemaps** | Locked | `/sitemap-index.xml` (and `/sitemap.xml`) → Master `<sitemapindex>` pointing to `/sitemap-pages.xml`, `/sitemap-categories.xml` (only categories with `> 0` posts), and `/sitemap-posts.xml` (all published posts + Google Image `<image:image>` tags). |
| **GEO (`llms.txt`) & IndexNow** | Locked | Root `/llms.txt` maps site overview, topic hubs, policies, RSS, and sitemaps. Root `/breezekings2026indexnowkey.txt` enables instant IndexNow submissions (`api.indexnow.org`). |
| **HTTPS, HSTS & Routing** | Locked | `.htaccess` forces non-www + HTTPS (proxy-safe via `X-Forwarded-Proto`), strips trailing slashes (`301`) to prevent Apache `500` errors, returns `410 Gone` for all retired WordPress & Filenod Academy paths, and 301-redirects `/termsofservices` → `/terms-and-conditions`. |
| **Stateless Guest Caching & Fast TTFB** | Locked | `include/classes/session.php` starts PHP sessions only for logged-in/admin/POST/contact requests so anonymous readers & Googlebot get zero `Set-Cookie: PHPSESSID` and `Cache-Control: public, max-age=300, stale-while-revalidate=3600`. `database.php` runs `ensureSchema()` once per environment via lock file, and `TRACK_VISITORS` is `false`. |
| **Sitewide External `nofollow`** | Locked | `bk_render_content()` in `include/seo_helpers.php` automatically enforces `rel="nofollow noopener noreferrer" target="_blank"` on every external outbound link in all blog posts while keeping internal `breezekings.com` links dofollow. |
| **Entity & Article Schema** | Locked | `index.php` emits `WebSite` (`SearchAction`), `Organization` (`legalName`, `identifier`, `foundingDate`, `knowsAbout`, `contactPoint`), `ItemList`, and `FAQPage` JSON-LD. `single.php` emits `BlogPosting`, `BreadcrumbList`, `Speakable`, automatic `FAQPage` JSON-LD, and server-side Jump-to-Section Table of Contents. |
| **Social / Favicons / OG PNG** | Locked | `favicon.ico`, `images/breezekings-icon-red.svg`, `images/apple-touch-icon.png`, `site.webmanifest`, and `1200×630` PNG `images/breezekings-og.png` (`og:image:secure_url`, `og:image:type="image/png"`, `twitter:card="summary_large_image"`). |
| **Light / Dark Mode & Contrast** | Locked | Navbar Sun/Moon toggle persisted in `localStorage` (`bk_theme`) + `prefers-color-scheme`. WCAG AA dark-mode contrast (`#0b1220` bg, `#111c30` cards, `#e11d48` crimson, high-contrast dark tables `#0f172a` / `#162238` / `#1e293b` with mobile horizontal scroll). |
| **AdSense & Legal Suite** | Locked | `/about`, `/contact` (honeypot + 5/15m IP rate limit), `/privacy-policy`, `/terms-and-conditions`, `/cookie-policy`, `/disclaimer`, `ads.txt`, and Google Consent Mode v2 Cookie Banner with footer `Cookie Settings` reopen button. |
| **Native Smooth Scrolling** | Locked | Zero `overflow-hidden` on `<body>` across all public and admin portal pages (`html, body { overflow-x: clip; scroll-behavior: smooth; }`, sticky sidebar on desktop, slide-over drawer on mobile). |

---

## 3. Changelog
- **2026-12-19 (`9d8d22e`):** Deleted 548 legacy Filenod Academy files/folders/debug scripts; built modular ToolsFlash-style XML Sitemap Index (`sitemap-index.xml`, `sitemap-pages.xml`, `sitemap-categories.xml`, `sitemap-posts.xml`); fixed trailing-slash HTTP 500 bug and gated `ensureSchema()` + disabled unused `TRACK_VISITORS`.
- **2026-12-20 (`ff901b9` – `60d9604`):** Added `/disclaimer`, compiled production `css/tailwind.min.css` (zero CDN warning), redesigned magazine homepage with 3-col grid + server-side pagination + `GROUP BY p.id` deduplication + AEO FAQ + `/llms.txt`, published flagship AI Productivity guide, added server-side TOC, enforced sitewide external `nofollow`, added Dashboard Live Sitemaps & SEO Hub, and fixed native smooth scrolling across all pages.
- **2026-12-26 (`3eb0c68` – `7868315`):** Implemented full ToolsFlash SEO/GEO/AdSense parity: stateless guest caching, 1-year HSTS, `favicon.ico`, `apple-touch-icon.png`, `site.webmanifest`, `1200×630` PNG OG image, Light/Dark mode toggle + WCAG AA dark-mode table/code/badge contrast, Google Consent Mode v2 Cookie Banner, IndexNow key (`HTTP 202` submitted), and published research-backed Windows 11 Speed Guide (`/how-to-speed-up-slow-windows-11-pc`).
- **2026-12-27 (Full 22-Bot AI Allowlist, Contact Rate Limiting, Full Favicon/OG Parity & Memory File):** Expanded `robots.txt` to all 22 AI crawlers + filter param blocks, added 5/15m IP rate limit to `contact.php`, synced full favicon & `og:image:secure_url` tags across all public pages, and created `docs/BREEZEKINGS_MEMORY.md`.
