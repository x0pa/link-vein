# Link Vein

<p align="center">
  <strong>100% free, local-first WordPress internal linking plugin &amp; native Blood + Pora.UI desktop studio.</strong><br>
  Orphan page finder · Local BM25 suggestions · Safe HTML mutator with byte-exact Undo · Broken links · URL changer · Auto-link rules · Link equity &amp; anchor cannibalization.
</p>

<p align="center">
  <a href="https://x0pa.github.io/link-vein/"><img src="https://img.shields.io/badge/Website-x0pa.github.io%2Flink--vein-c8102e?style=flat-square" alt="Website"></a>
  <a href="https://github.com/x0pa/link-vein/releases/latest"><img src="https://img.shields.io/github/v/release/x0pa/link-vein?style=flat-square&color=c8102e" alt="Latest Release"></a>
  <a href="https://github.com/x0pa/link-vein/actions/workflows/pages.yml"><img src="https://img.shields.io/github/actions/workflow/status/x0pa/link-vein/pages.yml?branch=main&style=flat-square&label=pages" alt="GitHub Pages"></a>
  <a href="https://github.com/x0pa/link-vein/actions/workflows/release.yml"><img src="https://img.shields.io/github/actions/workflow/status/x0pa/link-vein/release.yml?style=flat-square&label=release" alt="Release Workflow"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-16653f?style=flat-square" alt="License GPL-2.0-or-later"></a>
  <img src="https://img.shields.io/badge/Blood-0.0.25-151314?style=flat-square" alt="Blood 0.0.25">
  <img src="https://img.shields.io/badge/UI-Pora.UI-c8102e?style=flat-square" alt="Pora.UI">
  <img src="https://img.shields.io/badge/AI%20Credits-0%20required-16653f?style=flat-square" alt="Zero AI credits required">
</p>

<p align="center">
  <a href="https://x0pa.github.io/link-vein/"><strong>Live Website</strong></a> ·
  <a href="https://github.com/x0pa/link-vein/releases/latest"><strong>Download Plugin (.zip)</strong></a> ·
  <a href="#features"><strong>Features</strong></a> ·
  <a href="#install-the-wordpress-plugin"><strong>Install</strong></a> ·
  <a href="#run-the-blood--poraui-desktop-studio"><strong>Desktop Studio</strong></a>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/overview-dark.png">
    <img src="docs/overview-light.png" alt="Link Vein Overview Dashboard" width="960">
  </picture>
</p>

---

## Why Link Vein?

Most WordPress internal linking plugins charge **$59–$399/yr** (plus AI credits) for features that run **100% locally** with deterministic graph math, BM25/term-overlap scoring, and HTML-aware parsing. Link Vein ships all of it free under GPL-2.0-or-later with **zero external servers, zero subscriptions, and zero telemetry**.

## Features

| Feature | Included | Notes |
| :--- | :---: | :--- |
| **Orphan Page Finder** | ✅ | Published posts/pages with `0` inbound internal links |
| **Local BM25 + SEO Suggestions** | ✅ | Uses term overlap + title, tag, and Yoast/Rank Math/AIOSEO focus keywords |
| **Safe HTML Mutator** | ✅ | Skips `<a>`, `<h1>`–`<h6>`, `<code>`, `<pre>`, `<script>`, `<style>`, attributes, `[shortcodes]`, and preserves Gutenberg comments |
| **Byte-Exact Batch Undo** | ✅ | Saves a pre-edit snapshot before every insert, unlink, URL replace, or auto-link run |
| **Broken Links & Redirects** | ✅ | Batched `HEAD`/`GET` status tracking with Unlink (keeps anchor text) & Ignore |
| **URL Changer** | ✅ | Dry-run preview + site-wide `<a>` href replacement backed by batch Undo |
| **Keyword Auto-Link Rules** | ✅ | Max-per-post caps, heading protection, pause/enable, and safe batch runs |
| **Link Equity (PageRank)** | ✅ | Iterative local damping (`d = 0.85`, 20 iterations) over healthy dofollow internal edges |
| **Anchor Cannibalization** | ✅ | Flags identical anchor text pointing to multiple different internal URLs |
| **Light & Dark Mode** | ✅ | Native Pora.UI Gallery White + Pora Crimson and Dark themes |

## Screenshots

| Orphans | Link Suggestions |
| :---: | :---: |
| ![Orphan Pages](docs/orphans.png) | ![Link Suggestions](docs/suggestions.png) |

| Broken Links & Redirects | Link Equity |
| :---: | :---: |
| ![Broken Links](docs/broken.png) | ![Link Equity](docs/equity.png) |

---

## Install the WordPress Plugin

1. Download **`link-vein-wp-plugin-v0.1.0.zip`** from [Releases](https://github.com/x0pa/link-vein/releases/latest) (verify with `SHA256SUMS.txt`).
2. Upload it via **WP Admin → Plugins → Add New → Upload Plugin** (or extract `wp-plugin/openlinks/` into `wp-content/plugins/`).
3. Activate **Link Vein — Free Internal Linking Studio**.
4. Open **Link Vein** in the sidebar and click **Re-Index All Posts**.
5. Optionally click **Export JSON** to inspect or batch-edit your link graph in the native Blood + Pora.UI studio.

## Run the Blood + Pora.UI Desktop Studio

Requires **Blood `0.0.25`** (Pora.UI `main` uses `ui.FieldSelection`, renamed to `ui.doc.Selection` in Blood `0.0.26`). Keep `BLOOD_DB` outside this directory.

```sh
export BLOOD=/path/to/blood-0.0.25
export BLOOD_DB=/tmp/blood-025-link-vein

$BLOOD pkg lock
$BLOOD check
$BLOOD test --guard

# Launch native desktop window
$BLOOD run openlinks.main

# Capture headless PNG screenshots
$BLOOD run openlinks.main -- --scene overview --theme light --snap overview-light.png
$BLOOD run openlinks.main -- --scene overview --theme dark --snap overview-dark.png
```

## Project Layout

```text
├── wp-plugin/openlinks/          # Installable WordPress plugin (PHP + MySQL)
│   ├── openlinks.php
│   └── includes/
│       ├── class-html-mutator.php
│       ├── class-engine.php
│       └── class-admin.php
├── main.blood                    # Native Pora.UI desktop workbench
├── engine.blood                  # BM25 scorer, PageRank, cannibalization, undo
├── html_mutator.blood            # HTML-aware safe mutator & extractor
├── model.blood                   # Core graph & workspace types
├── corpus.blood                  # Built-in 12-article demo corpus & JSON codec
├── openlinks_tests.blood         # 11 unit, planted-case & poraui.scene.Harness tests
├── website/                      # Landing page hosted on GitHub Pages
└── .github/workflows/            # GitHub Pages & Release automation
```

## Honest Limits
- Zero paid AI APIs or cloud phone-home: suggestions use deterministic local BM25/term-overlap + title/tag/focus-keyword boosts.
- The desktop studio operates on local JSON/sample corpora rather than connecting directly to a remote WordPress MySQL database.
- External link health in the desktop demo uses recorded HTTP check metadata rather than firing unsolicited internet requests.

## License

[GPL-2.0-or-later](LICENSE) — free to use, modify, and redistribute.
