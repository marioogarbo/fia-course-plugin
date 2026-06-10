# FIA Courses — WordPress Plugin (v2)

Course catalogue with an **Axcelerate import workflow**, fully self-contained in WordPress:

1. **Sync** — an admin clicks *Sync from Axcelerate* (manual only, no cron). Courses are imported as **drafts**. Nothing is ever published automatically.
2. **Curate** — each course is a normal WordPress post: edit title, description, fields, featured image; add custom fields per course.
3. **Publish** — the standard WordPress Publish button. Only published courses appear on the website.

## Architecture

```
Admin clicks "Sync from Axcelerate"
   │  (server-side, tokens never exposed)
   ▼
Axcelerate API ──► fia_course posts (DRAFTS) in the WordPress database
                          │  admin reviews / edits / publishes
                          ▼
GET /wp-json/fia/v1/courses  ──►  [fia_courses] card grid (published only)
```

No external database, no external services. Courses live in `wp_posts` / `wp_postmeta` like every other WordPress content type.

## Setup

1. Zip the `fia-courses-v2` folder and upload via **Plugins → Add New → Upload Plugin** → Activate.
2. **Settings → FIA Courses** — enter the Axcelerate base URL, WS token, API token. Optionally limit *Training areas* and adjust the default enrolment-link template.
3. Go to **FIA Courses** in the admin menu → click **Sync from Axcelerate**.
4. Review drafts: open a course, edit anything, click **Publish**.
5. Put `[fia_courses]` (or the *FIA Courses* Elementor widget) on the catalogue page.

## Sync rules

- **New course in Axcelerate** → created as a draft.
- **Already-imported course** → only factual meta is refreshed (cost, delivery, duration, stream, code, image URL, enrol link). Title, description, featured image, publish status, and additional details are **never overwritten**.
- **Course removed from Axcelerate** → flagged "No longer in Axcelerate" in the course list and on its edit screen. Never auto-deleted or unpublished.
- Courses can also be created **manually** (Add Course) — they show as source "Manual" and are ignored by sync.

## Course fields

Every course edit screen has a **Course details** box:

- Code, Stream, Type, Delivery mode, Duration, Cost, Enrolment link, Image URL — all editable.
- **Hide price** — keeps the cost off the website for that course.
- **Additional details** — admin-defined label/value rows (e.g. `CPD Points: 12`). Add or remove freely; they render as chips on the course card.
- **Featured image** overrides the Axcelerate image URL.

## File map

| File | Purpose |
|---|---|
| `fia-courses.php` | Bootstrap, activation (rewrite flush + legacy cleanup) |
| `includes/class-fia-cpt.php` | `fia_course` post type, admin columns, sync button + notices |
| `includes/class-fia-sync.php` | Manual sync engine (create drafts / refresh facts / flag missing) |
| `includes/class-fia-metabox.php` | Course details meta box + additional-details repeater |
| `includes/class-fia-axcelerate-client.php` | Axcelerate fetch + pagination + field mapping |
| `includes/class-fia-rest.php` | Public endpoint `/wp-json/fia/v1/courses` (published only) |
| `includes/class-fia-settings.php` | Settings → FIA Courses (credentials, sync options) |
| `includes/class-fia-shortcode.php` | `[fia_courses]` shortcode + assets |
| `includes/class-fia-elementor.php` | Elementor widget |
| `assets/courses.js` / `courses.css` | Frontend cards, filters, FIA-branded styling |

## Theming

All frontend styles are namespaced (`.fia-courses`, `.fia-card`, `.fia-filter__*`). Brand colours are CSS variables on `.fia-courses` — override `--fia-brand`, `--fia-accent`, etc. to retheme.
