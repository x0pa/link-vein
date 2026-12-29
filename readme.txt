=== Link Vein ===
Contributors: x0pa
Tags: internal-linking, seo, broken-links, orphan-pages, autolink
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

100% free, local-first internal linking plugin for WordPress. Zero AI credits, zero subscriptions, zero phone-home.

== Description ==

Link Vein gives WordPress publishers and SEOs the full internal linking toolkit locally inside wp-admin:

* **Orphan Page Finder** — Find published posts and pages with zero inbound internal links.
* **Local BM25 + SEO Suggestions** — Score internal link candidates using term overlap plus title, tag, and Yoast/Rank Math/AIOSEO focus keywords.
* **Safe HTML Mutator** — Skips headings, `<code>`, `<pre>`, `<script>`, `<style>`, attributes, existing `<a>` tags, and `[shortcodes]`, while preserving Gutenberg comments.
* **Byte-Exact Undo Snapshots** — Every insert, unlink, URL replacement, and auto-link run saves a snapshot so you can undo cleanly.
* **Broken Links & Redirects** — Batched hourly WP-Cron HTTP checks with inline Unlink (preserves anchor text) and Ignore.
* **Site-Wide URL Changer** — Dry-run preview and batch `href` replacement backed by Undo snapshots.
* **Keyword Auto-Link Rules** — Rule dictionary with max-per-post caps, heading protection, and pause/run controls.
* **Link Equity & Anchor Cannibalization** — Local PageRank-style authority scores and duplicate-anchor warnings.

== Installation ==

1. Upload the `link-vein` zip via Plugins -> Add New -> Upload Plugin.
2. Activate **Link Vein**.
3. Open **Link Vein** in the WordPress admin sidebar and click **Re-Index All Posts**.

== Changelog ==

= 0.2.0 =
* Streamlined repository to a pure WordPress plugin (removed desktop studio wrapper).
* Added full multi-tab wp-admin UI with Gallery White + Crimson styling.
* Added local BM25 suggestions, auto-link rules CRUD/runner, PageRank equity, and anchor cannibalization tabs.
* Added clean `uninstall.php`.

= 0.1.0 =
* Initial release.
