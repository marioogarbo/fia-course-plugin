# FIA Courses — WordPress Plugin

A standalone WordPress plugin for [FIA (Fire Industry Academy)](https://www.fia.edu.au) that imports courses from the **Axcelerate API** and displays them as a filterable, FIA-branded course catalogue.

**The workflow:** an admin clicks *Sync from Axcelerate* → courses arrive as **drafts** → the admin reviews, edits, and **publishes** each one → only published courses appear on the website via the `[fia_courses]` shortcode or the *FIA Courses* Elementor widget.

> Admin/user documentation (settings, sync rules, course fields) lives in [fia-courses-v2/README.md](fia-courses-v2/README.md). This file is for developers working on the plugin itself. AI-assisted sessions should also read [CLAUDE.md](CLAUDE.md).

---

## Repository layout

```
fia-courses-plugin/
├── CLAUDE.md               # Project instructions for Claude Code / AI sessions
├── README.md               # This file (developer guide)
├── fia-courses-v2/         # ← THE PLUGIN. This folder is what gets zipped and installed.
│   ├── fia-courses.php     # Bootstrap: version constant, includes, activation hook
│   ├── README.md           # Admin/user documentation
│   ├── includes/           # One class per concern (CPT, sync, metabox, REST, client, settings, shortcode, Elementor)
│   └── assets/             # courses.js + courses.css (vanilla, no build step)
└── fia-courses-v2.zip      # Release artifact (gitignored — rebuild, never edit)
```

There is intentionally **no build step**: no npm, no Composer, no bundler. PHP 7.4+ / WordPress 6.0+ compatible code, ES5-style vanilla JavaScript, plain CSS. What you edit is what ships.

## Requirements

- A WordPress 6.0+ site to develop against (see *Local development* below)
- Axcelerate API credentials (base URL, WS token, API token) — ask the project owner; they are **never stored in this repo**
- Windows: `tar.exe` (ships with Windows 10/11) for building release zips
- Optional: Node.js (for `node --check` JS syntax checking), PHP CLI (for `php -l` linting), Elementor (only needed to test the Elementor widget; the shortcode works without it)

## Local development

The recommended setup is [LocalWP](https://localwp.com) (free) plus a **directory junction**, so the plugin runs directly from your working copy — edit, save, refresh. No zipping during development.

1. Install LocalWP and create a site (any name, e.g. `fia-test`).
2. Link your working copy into the site's plugins folder (adjust the LocalWP site path):

   ```powershell
   New-Item -ItemType Junction `
     -Path "C:\Users\<you>\Local Sites\fia-test\app\public\wp-content\plugins\fia-courses-v2" `
     -Target "C:\path\to\fia-courses-plugin\fia-courses-v2"
   ```

   (macOS/Linux: `ln -s /path/to/fia-courses-plugin/fia-courses-v2 ".../wp-content/plugins/fia-courses-v2"`)

3. In the local site's wp-admin: **Plugins → activate FIA Courses**.
4. **Settings → FIA Courses** → enter the Axcelerate base URL and tokens.
5. **FIA Courses → Sync from Axcelerate** → courses arrive as drafts. Publish a few.
6. Create a page containing `[fia_courses]` and view it.

Dev loop: PHP changes apply on refresh; JS/CSS changes need a hard refresh (Ctrl+Shift+R) because WordPress serves assets with a version query string. Turn on LocalWP's debug mode to surface PHP errors on screen.

### Useful URLs on your dev site

- `wp-admin/edit.php?post_type=fia_course` — course list + sync button
- `/wp-json/fia/v1/courses` — the public JSON the frontend consumes (published courses only)

## Making changes

1. Edit code in `fia-courses-v2/`. Key entry points:
   - Frontend cards/filters → `assets/courses.js` + `assets/courses.css`
   - Sync behaviour → `includes/class-fia-sync.php`
   - Axcelerate field mapping → `includes/class-fia-axcelerate-client.php` (`map_course()`)
   - Course edit screen → `includes/class-fia-metabox.php`
   - Public JSON shape → `includes/class-fia-rest.php`
2. Syntax-check: `node --check fia-courses-v2\assets\courses.js` (and `php -l` on changed PHP files if PHP CLI is available).
3. Test against your local site (sync, edit a course, publish, view the page).
4. Commit with a descriptive message.

### Non-negotiable invariants

These are client-agreed behaviours. Do not change them without sign-off:

- **No auto-sync.** Sync runs only from the admin button.
- **No auto-publish.** Synced courses are always drafts.
- **Re-sync never overwrites admin edits** — it refreshes factual meta only (cost, delivery, duration, stream, code, image URL, enrol link). Title, description, featured image, status, and additional details are untouched.
- **Courses removed from Axcelerate are flagged, never deleted.**
- **Axcelerate tokens never reach the browser.** Only server-side code touches them.

### Code conventions

- PHP: WordPress coding style. ABSPATH guard at the top of every file, nonce + capability check on every admin action, sanitize input / escape output, meta keys prefixed `_fia_`.
- JS: vanilla, no frameworks. All dynamic HTML through `escapeHtml()`. Keep the `data-fia-init` guard and the Elementor `frontend/element_ready` hook intact.
- CSS: every selector namespaced under `.fia-courses` / `.fia-card` / `.fia-filter__*`. Brand colours only via the CSS variables on `.fia-courses`. FIA brand rules: red is identity, amber is action, never white text on amber.

## Releasing

1. Bump the version in **both** places in `fia-courses-v2/fia-courses.php`:
   - the `Version:` plugin header
   - the `FIA_COURSES_VERSION` constant (this cache-busts JS/CSS for visitors — skipping it ships stale assets)
2. Build the zip from the repo root:

   ```powershell
   Remove-Item "fia-courses-v2.zip" -Force; tar.exe -a -c -f "fia-courses-v2.zip" fia-courses-v2
   ```

   > ⚠️ **Never build the zip with PowerShell `Compress-Archive`.** It writes backslash path separators inside the archive; Linux WordPress servers extract that into a broken folder structure that wp-admin cannot even delete. `tar.exe` produces spec-compliant zips.

3. Deploy: target site's wp-admin → **Plugins → Add Plugin → Upload Plugin** → choose the zip → **"Replace current with uploaded"**. The plugin stays active and all settings/courses persist.
4. Hard-refresh the catalogue page and verify.

## Architecture (60-second version)

```
        Admin clicks "Sync from Axcelerate"           (manual, server-side)
                        │
                        ▼
   Axcelerate API ──► class-fia-sync.php ──► fia_course posts (DRAFTS)
   (paginated fetch,                          in wp_posts / wp_postmeta
    field mapping in                                  │
    class-fia-axcelerate-client.php)    admin curates & publishes in wp-admin
                                                      │
                                                      ▼
   Visitor's browser ──► GET /wp-json/fia/v1/courses (published only)
                                                      │
                                                      ▼
                          courses.js renders cards + filters into
                          [fia_courses] / Elementor widget mount point
```

No external database, no external services, no dependency on any other app. Everything lives inside the WordPress install.

## Environments

| Environment | URL | Notes |
|---|---|---|
| Local | LocalWP site | Junction to working copy; safe to trash data |
| Test/staging | cpdtracker.au | Jezweb/cPanel hosting; demo site shown to the client |
| Production | fia.edu.au | WordPress + Elementor Pro; replaces a third-party course plugin |

## Troubleshooting

- **"Plugin file does not exist" / can't delete the plugin** — almost always a zip built with backslash entries (see the `Compress-Archive` warning). Delete `wp-content/plugins/<folder>` via hosting file manager and re-upload a `tar`-built zip.
- **Catalogue page says "No courses are available right now"** — correct behaviour when nothing is published. Publish courses; the page reads published posts only.
- **A filter dropdown is "missing"** — dropdowns are data-aware and only render when the published data has more than one distinct value for that field. Not a bug.
- **Delivery badge/filter not showing for a course** — the value must be in the **Delivery mode** field in the Course details box, not in the Additional details repeater.
- **JS/CSS changes not visible after deploy** — the version constant wasn't bumped, so browsers are serving cached assets.
