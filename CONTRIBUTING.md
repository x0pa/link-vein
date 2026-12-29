# Contributing to Link Vein

Thanks for helping keep WordPress internal linking free and fast.

## Local Checks
- Test changes inside a local WordPress install (PHP 8.0+, WP 6.2+).
- Run `php -l` on every modified PHP file.
- Verify the landing page (`website/index.html`) in both Light and Dark modes, tab switching, and the lightbox.

## Principles
- Keep everything running natively inside WordPress with zero mandatory cloud services, paid APIs, or telemetry.
- Every HTML mutation must skip forbidden tags (`a`, `h1`–`h6`, `code`, `pre`, `script`, `style`), attributes, shortcodes, and preserve Gutenberg comments.
- Every destructive or bulk mutation must record an undo snapshot first.
