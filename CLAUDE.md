# FIA Courses Plugin — Claude Code Instructions

## Project Overview

A **standalone WordPress plugin** for FIA (Fire Industry Academy, fia.edu.au) that imports courses from the **Axcelerate API** and displays them as a filterable course catalogue. Built for WordPress + Elementor Pro. No build step, no Composer, no npm — plain PHP and vanilla JS/CSS.

This project was extracted from the CPD Tracker repo. It mirrors CPD Tracker's catalogue workflow but is fully independent: **no dependency on the CPD Tracker app or its API.**

### The workflow (client-specified — do not change without asking)

1. **Manual sync only** — admin clicks "Sync from Axcelerate" on the FIA Courses screen. No cron, no auto-sync.
2. **Everything imports as a draft.** Nothing is ever auto-published.
3. Admin reviews/edits each course, then publishes via the native WordPress Publish button.
4. The frontend (`[fia_courses]` shortcode / "FIA Courses" Elementor widget) shows **published courses only**.

### Sync rules (load-bearing — preserve these)

- Re-sync refreshes **factual meta only**: cost, delivery, duration, stream, code, image URL, enrol link.
- Re-sync must NEVER overwrite: post title, description (post_content), featured image, publish status, or `_fia_details`.
- Courses removed from Axcelerate are **flagged** (`_fia_missing`), never deleted or unpublished.
- Manual courses (no `_fia_external_id`) are ignored by sync.

## File Structure

```
fia-courses-v2/                  ← the plugin (folder name matters; see Gotchas)
  fia-courses.php                ← bootstrap, version constant, activation hook
  includes/
    class-fia-cpt.php            ← fia_course post type, admin columns, sync button UI
    class-fia-sync.php           ← sync engine (create drafts / refresh facts / flag missing)
    class-fia-metabox.php        ← Course details meta box + "Additional details" repeater
    class-fia-axcelerate-client.php ← Axcelerate fetch, pagination, field mapping
    class-fia-rest.php           ← public GET /wp-json/fia/v1/courses (published only)
    class-fia-settings.php       ← Settings → FIA Courses (credentials, training areas)
    class-fia-shortcode.php      ← [fia_courses] + asset enqueueing
    class-fia-elementor.php      ← Elementor widget (guarded; only loads if Elementor active)
  assets/
    courses.js                   ← fetch, filters (search/type/delivery/stream/price/duration/sort), card rendering
    courses.css                  ← all frontend styles, namespaced .fia-*
fia-courses-v2.zip               ← release artifact (rebuild, don't edit)
```

## Build & Deploy

**Build the release zip (from the project root):**

```powershell
Remove-Item "fia-courses-v2.zip" -Force; tar.exe -a -c -f "fia-courses-v2.zip" fia-courses-v2
```

> **NEVER use PowerShell `Compress-Archive`** — it writes backslash zip entries that Linux WordPress servers mangle into broken nested folders. Always `tar.exe` (ships with Windows 11).

**Deploy:** wp-admin → Plugins → Add Plugin → Upload → **"Replace current with uploaded"**. Plugin stays active; settings persist.

**Before every release:** bump the version in BOTH places in `fia-courses.php` (the `Version:` header and `FIA_COURSES_VERSION`). The constant cache-busts `courses.js`/`courses.css` for visitors — skipping it ships stale assets.

**Syntax check before zipping:** `node --check fia-courses-v2\assets\courses.js`. If PHP is installed: `php -l` each changed PHP file (no local PHP as of 2026-06: WordPress sandboxes activation errors, but check anyway when possible).

## Environments

- **Test:** cpdtracker.au wp-admin (Jezweb/cPanel hosting, docroot `/home/lo8kcgm/public_html`). Has Elementor + Elementor Pro. Test page id 1856.
- **Production (eventual):** fia.edu.au — WordPress/Elementor, currently uses a third-party course plugin to be replaced.
- **Local dev (preferred for iteration):** LocalWP site with a directory junction from its `wp-content/plugins/fia-courses-v2` to this repo's `fia-courses-v2/` folder — edit, save, refresh; no zip needed. Zips are for deployment only.
- Axcelerate credentials live in WP Admin → Settings → FIA Courses (options table), **never in this repo**. Base URL: `https://adair.app.axcelerate.com/api`.

## Design System (FIA brand — NOT CPD Tracker's)

This plugin follows **fia.edu.au's brand**, not CPD Tracker's green/gold. Do not apply CPD Tracker's `.impeccable.md` conventions here.

- **Red = identity** (`--fia-brand: #d8262c`, `--fia-brand-dark: #a81b20`): stream labels, monograms, hover states, focus rings. Never flood the page with it.
- **Amber/orange = action** (`--fia-accent: #f7a51c`, dark text `--fia-accent-ink: #2b1903`): the "View course" CTA. **Never white text on amber** (fails WCAG).
- Neutrals carry structure. All tokens are CSS variables on `.fia-courses`.
- Imageless courses get **monogram placeholder tiles**: deep red gradient + white monogram, alternating with amber gradient + dark monogram (deterministic hash of title).
- Card layout: type badge top-right, delivery badge top-left, price bottom-left, CTA pill bottom-right.
- Every selector namespaced (`.fia-courses`, `.fia-card__*`, `.fia-filter__*`) — Elementor/theme CSS must not bleed in or out.
- Filter dropdowns are **data-aware**: they only render when the data has >1 option. Don't "fix" a hidden dropdown by forcing it.
- `prefers-reduced-motion` support is required for any new animation.

## Conventions

- **PHP:** WordPress coding style; every file starts with the ABSPATH guard; sanitize on input (`sanitize_text_field`, `esc_url_raw`), escape on output (`esc_html`, `esc_attr`); nonces + capability checks on every admin action; meta keys are underscore-prefixed (`_fia_*`).
- **JS:** vanilla ES5-style (no build step, no frameworks). All dynamic HTML goes through `escapeHtml()`. Elementor editor support via the `frontend/element_ready/fia_courses.default` hook — keep the `data-fia-init` guard.
- **Compatibility floor:** WordPress 6.0, PHP 7.4.

## Gotchas (learned the hard way)

- The plugin folder is `fia-courses-v2`, not `fia-courses`, because a corrupted v1 install (bad zip) couldn't be deleted via wp-admin. The activation hook still cleans up any leftover `wp-content/plugins/fia-courses` folder — keep it until fia.edu.au is confirmed clean.
- Axcelerate data quirks: `DELIVERY` is often the string "Unknown" (mapped to empty server-side); descriptions contain HTML entities (decoded in `clean_text()`); Axcelerate test courses ("Test Qualification 3" etc.) come through sync — harmless because they stay drafts.
- Admins sometimes put delivery mode in the "Additional details" repeater instead of the Delivery field — only the Delivery **field** feeds the top-left badge and the Delivery filter.
- The REST endpoint is public by design (published catalogue data only). Axcelerate tokens must never reach the browser; only the sync (server-side) uses them.
