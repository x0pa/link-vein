# OpenLinks — Free Local-First Internal Linking Studio

100% free, open-source internal linking workbench matching the core workflows of Link Whisper, Linkilo, Internal Link Juicer, and DAEXT Link Manager Pro—**with zero external servers, zero subscriptions, and zero required AI credits**.

This repository ships **two paired pieces** sharing the same JSON export format and safe HTML mutation engine:

1. **Installable WordPress Plugin** (`wp-plugin/openlinks/`)
   - Drop into `wp-content/plugins/openlinks/` and activate in WordPress Admin.
   - Creates custom tables (`ol_links`, `ol_url_checks`, `ol_autolinks`, `ol_snapshots`) via `dbDelta()`.
   - Indexes on `save_post`, checks broken links in hourly WP-Cron batches, reads focus keywords from Yoast/Rank Math/AIOSEO, provides a site-wide URL Changer with batch Undo snapshots, and exposes `/wp-json/openlinks/v1/export`.
2. **Native Desktop Studio in Blood + Pora.UI** (`*.blood`)
   - Built with Blood `0.0.25` and Pora.UI (`poraui.core`, `poraui.theme`, `poraui`, `poraui.scene`, `poraui.capture`).
   - Full interactive desktop workbench: **Overview** (KPIs + donut & bar charts), **Orphans**, **Local BM25 Suggestions** (1-click insert + Undo), **Broken Links & Redirects** (Unlink/Ignore), **URL Changer** (dry-run preview + Replace All), **Auto-Link Rules**, **Link Equity (PageRank) & Anchor Cannibalization**, **Posts & Undo History** (drawer HTML inspector), and **Light/Dark mode**.

## Run & Verify (Blood + Pora.UI)

Requires Blood `0.0.25` (Pora.UI `main` uses `ui.FieldSelection`, renamed to `ui.doc.Selection` in Blood `0.0.26`). Keep `BLOOD_DB` outside this directory.

```sh
export BLOOD=/home/dade/.blood/toolchains/v0.0.25/blood
export BLOOD_DB=/home/dade/.cache/blood-025-openlinks

$BLOOD pkg lock
$BLOOD check
$BLOOD lint
$BLOOD test --guard

# Launch native desktop window
$BLOOD run openlinks.main

# Capture headless PNG screenshots
$BLOOD run openlinks.main -- --scene overview --theme light --snap overview-light.png
$BLOOD run openlinks.main -- --scene overview --theme dark --snap overview-dark.png
$BLOOD run openlinks.main -- --scene orphans --theme light --snap orphans.png
$BLOOD run openlinks.main -- --scene suggestions --theme light --snap suggestions.png
$BLOOD run openlinks.main -- --scene broken --theme light --snap broken.png
```

## Install the WordPress Plugin

1. Copy `wp-plugin/openlinks/` to your site's `wp-content/plugins/openlinks/`.
2. Activate **OpenLinks — Free Internal Linking Studio** in WP Admin → Plugins.
3. Open **OpenLinks** in the admin sidebar and click **Re-Index All Posts**.
4. Optionally click **Export JSON** to inspect or batch-edit your link graph inside the Blood + Pora.UI desktop app.

## Honest Limits
- Zero paid AI APIs or cloud phone-home: suggestions use deterministic local BM25/term-overlap + title/tag/focus-keyword boosts.
- The desktop workbench runs on local JSON/sample corpora (does not connect directly to a remote WordPress MySQL database).
- External link health in the desktop demo uses recorded HTTP metadata rather than sending unsolicited internet requests.
