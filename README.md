# Link Vein

<p align="center">
  <strong>Free internal linking plugin for WordPress.</strong><br>
  Orphan page finder · Local BM25 suggestions · Safe HTML mutator with byte-exact Undo · Broken links · URL changer · Auto-link rules · Link equity &amp; anchor cannibalization.
</p>

<p align="center">
  <a href="https://x0pa.github.io/link-vein/"><img src="https://img.shields.io/badge/Website-x0pa.github.io%2Flink--vein-c8102e?style=flat-square" alt="Website"></a>
  <a href="https://github.com/x0pa/link-vein/releases/latest"><img src="https://img.shields.io/badge/Release-v0.2.0-c8102e?style=flat-square" alt="Release v0.2.0"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-16653f?style=flat-square" alt="License GPL-2.0-or-later"></a>
  <img src="https://img.shields.io/badge/WordPress-6.2%2B-21759b?style=flat-square" alt="WordPress 6.2+">
  <img src="https://img.shields.io/badge/PHP-8.0%2B-777bb4?style=flat-square" alt="PHP 8.0+">
  <img src="https://img.shields.io/badge/AI%20Credits-0%20required-16653f?style=flat-square" alt="Zero AI credits required">
</p>

<p align="center">
  <a href="https://x0pa.github.io/link-vein/"><strong>Website</strong></a> ·
  <a href="https://github.com/x0pa/link-vein/releases/latest"><strong>Download Plugin (.zip)</strong></a> ·
  <a href="#features"><strong>Features</strong></a> ·
  <a href="#install"><strong>Install</strong></a>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/overview-dark.png">
    <img src="docs/overview-light.png" alt="Link Vein Overview" width="920">
  </picture>
</p>

---

## Why Link Vein?

Most WordPress internal linking plugins charge **$59–$399/yr** (plus AI credits) for features that run straight on your WordPress database. Link Vein gives you the full toolkit free under GPL-2.0-or-later—no subscriptions, no API keys, no external services.

## Features

| Feature | Included | Notes |
| :--- | :---: | :--- |
| **Orphan Page Finder** | ✅ | Published posts/pages with `0` inbound internal links |
| **Local BM25 + SEO Suggestions** | ✅ | Term overlap + title & Yoast/Rank Math/AIOSEO focus keywords |
| **Safe HTML Mutator** | ✅ | Skips `<a>`, `<h1>`–`<h6>`, `<code>`, `<pre>`, `<script>`, `<style>`, attributes, `[shortcodes]`, and preserves Gutenberg comments |
| **Byte-Exact Batch Undo** | ✅ | Pre-edit snapshot before every insert, URL replace, or auto-link run |
| **Broken Links & Redirects** | ✅ | Batched hourly WP-Cron `HEAD`/`GET` checks with Unlink (keeps anchor text) & Ignore |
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
└── assets/
    └── admin.css                 # Scoped Gallery White + Crimson admin theme
```

*Release zips (`link-vein-v<version>.zip`) package only these plugin files plus `LICENSE`.*

## Notes
- Built to run cleanly inside WordPress (PHP 8.0+, WP 6.2+) with zero paid APIs or external dependencies.
- Test bulk updates (URL Changer / Auto-Links) on a staging site before running in production.

## License

[GPL-2.0-or-later](LICENSE)
