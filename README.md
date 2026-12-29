# Link Vein

<p align="center">
  <strong>100% free, local-first WordPress internal linking plugin.</strong><br>
  Orphan page finder · Local BM25 suggestions · Safe HTML mutator with byte-exact Undo · Broken links · URL changer · Auto-link rules · Link equity &amp; anchor cannibalization.
</p>

<p align="center">
  <a href="https://github.com/x0pa/link-vein/releases/latest"><img src="https://img.shields.io/github/v/release/x0pa/link-vein?style=flat-square&color=c8102e" alt="Latest Release"></a>
  <a href="https://github.com/x0pa/link-vein/actions/workflows/release.yml"><img src="https://img.shields.io/github/actions/workflow/status/x0pa/link-vein/release.yml?style=flat-square&label=release" alt="Release Workflow"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-16653f?style=flat-square" alt="License GPL-2.0-or-later"></a>
  <img src="https://img.shields.io/badge/WordPress-6.2%2B-21759b?style=flat-square" alt="WordPress 6.2+">
  <img src="https://img.shields.io/badge/PHP-8.0%2B-777bb4?style=flat-square" alt="PHP 8.0+">
  <img src="https://img.shields.io/badge/AI%20Credits-0%20required-16653f?style=flat-square" alt="Zero AI credits required">
</p>

---

## Why Link Vein?

Most WordPress internal linking plugins charge **$59–$399/yr** (plus AI credits) for features that run **100% locally** with deterministic MySQL queries, BM25/term-overlap scoring, and HTML-aware parsing. Link Vein ships everything free under GPL-2.0-or-later with **zero external servers, zero subscriptions, and zero telemetry**.

## Features

| Feature | Included | Notes |
| :--- | :---: | :--- |
| **Orphan Page Finder** | ✅ | Published posts/pages with `0` inbound internal links |
| **Local BM25 + SEO Suggestions** | ✅ | Term overlap + title & Yoast/Rank Math/AIOSEO focus keywords |
| **Safe HTML Mutator** | ✅ | Skips `<a>`, `<h1>`–`<h6>`, `<code>`, `<pre>`, `<script>`, `<style>`, attributes, `[shortcodes]`, and preserves Gutenberg comments |
| **Byte-Exact Batch Undo** | ✅ | Pre-edit snapshot before every insert, URL replace, or auto-link run |
| **Broken Links & Redirects** | ✅ | Batched hourly WP-Cron `HEAD`/`GET` checks with Ignore action |
| **URL Changer** | ✅ | Dry-run preview + site-wide `<a>` href replacement backed by batch Undo |
| **Keyword Auto-Link Rules** | ✅ | Max-per-post caps, heading protection, and safe batch runs |
| **Link Equity (PageRank)** | ✅ | Iterative local damping (`d = 0.85`, 20 iterations) over healthy dofollow internal edges |
| **Anchor Cannibalization** | ✅ | Flags identical anchor text pointing to multiple different internal URLs |

## Install

1. Download **`link-vein-v0.2.0.zip`** from [Releases](https://github.com/x0pa/link-vein/releases/latest) (verify with `SHA256SUMS.txt`).
2. Upload it via **WP Admin → Plugins → Add New → Upload Plugin**.
3. Activate **Link Vein**.
4. Open **Link Vein** in the WordPress admin sidebar and click **Re-Index All Posts**.

## Plugin Structure

```text
├── link-vein.php                 # Plugin entry, dbDelta() tables, hooks
├── uninstall.php                 # Drops custom tables cleanly on uninstall
├── readme.txt                    # WordPress.org directory readme
├── includes/
│   ├── class-html-mutator.php    # Safe HTML extractor, inserter, unlinker, replacer
│   ├── class-engine.php          # Indexer, orphans, BM25, PageRank, rules, undo
│   └── class-admin.php           # Multi-tab wp-admin dashboard
├── assets/
│   └── admin.css                 # Scoped Gallery White + Crimson admin theme
├── website/                      # Marketing landing page
└── .github/workflows/            # Release packaging & Pages workflows
```

## Honest Limits
- Zero paid AI APIs or cloud phone-home: suggestions use deterministic local BM25/term-overlap + focus-keyword boosts.
- Designed for PHP 8.0+ / WordPress 6.2+. Test on a staging WordPress site before running bulk updates in production.

## License

[GPL-2.0-or-later](LICENSE)
