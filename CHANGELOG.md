# Changelog

All notable changes to **Link Vein** are documented in this file.

## [0.1.0] - 2026-12-29

### Added
- **Installable WordPress plugin** (`wp-plugin/openlinks/`) with custom `dbDelta()` tables (`ol_links`, `ol_url_checks`, `ol_autolinks`, `ol_snapshots`), incremental `save_post` indexing, hourly WP-Cron broken-link checks, Yoast/Rank Math/AIOSEO focus-keyword support, URL Changer with batch Undo snapshots, and `/wp-json/openlinks/v1/export`.
- **Native Blood + Pora.UI desktop studio** (`*.blood`) featuring Overview KPIs & charts (`poraui.donut_chart`, `poraui.bar_chart`), Orphan Pages, local BM25 Suggestions, Broken Links & Redirects, URL Changer with dry-run preview, Auto-Link Rules, PageRank Link Equity & Anchor Cannibalization, Posts & Undo History drawer, and Light/Dark mode.
- **Safe HTML-aware mutator** preserving Gutenberg block comments, headings, `<code>`, `<pre>`, `<script>`, `<style>`, attributes, existing `<a>` tags, and `[shortcodes]`.
- **11 guarded Blood tests** including planted-case proofs, clean control, JSON round-trip, and end-to-end `poraui.scene.Harness` UI workflow verification.
- **Landing page** (`website/`) hosted on GitHub Pages with Pora.UI Gallery White + Pora Crimson design, interactive tabbed screenshot mockups, responsive comparison table, and native modal lightbox.
- **GitHub Actions workflows** for automated GitHub Pages deployment and tagged plugin release packaging with `SHA256SUMS.txt`.
