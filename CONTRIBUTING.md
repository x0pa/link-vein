# Contributing to Link Vein

Thanks for helping keep internal linking free and local-first.

## Local Checks
- **Blood + Pora.UI studio:** run `blood check && blood test --guard` with Blood `0.0.25`.
- **WordPress plugin:** test changes inside a local WordPress install (PHP 8.0+, WP 6.2+) and run `php -l` on every modified PHP file.
- **Website:** open `website/index.html` over a local static server and verify both Light and Dark modes, tab switching, and the lightbox.

## Principles
- Keep everything **100% local** with zero mandatory cloud services, paid APIs, or telemetry.
- Every HTML mutation must skip forbidden tags (`a`, `h1`–`h6`, `code`, `pre`, `script`, `style`), attributes, shortcodes, and preserve Gutenberg comments.
- Every destructive or bulk mutation must record an undo snapshot first.
