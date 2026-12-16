# 43 · School colour, logo, and the help and support pages

Main code: `settings\BrandingController`, `app/Support/BrandPalette.php`, `layouts/sections/styles.blade.php`; help pages are plain views routed in `routes/web.php`. Menu: **Settings → School look → School colour**; footer links.

---

## 1. School colour and logo — `/settings/branding`

1. **One colour per school** (no per-user colours). Permission: `edit school settings`. No colour set → the SchoolPlus default `#4F46E5`.
2. From the one colour, `BrandPalette` builds a full range of shades (50–900, in OKLCH), checks text contrast, and makes a matching dark-mode set. These are put on every page as CSS variables (`--brand-*`, which also feed `--tk-primary*`).
3. Solid fills use `--brand` / `--brand-ink` (they change in dark mode); gradients use `--brand-grad-ink` (the same in both modes). **No page may hard-code a colour;** it uses the variables.
4. **Logo:** upload or remove; used on every printed document and the page header.
5. **Watermark:** how faint the logo appears behind printed documents (`logo_watermark`, default "faint").
6. Live preview before saving; **Reset** returns to the default colour.

## 2. Help and support pages

| Page | Address | Contents |
|---|---|---|
| Help | `/help` | How to get help, common tasks |
| Contact | `/contact` | Support phone, hours, address, website (details only, no form) |
| Privacy | `/privacy` | Draft privacy notice |
| Terms of use | `/terms-of-use` | Draft terms |

Rules: facts that aren't known are shown as marked placeholders and filled from settings (`SUPPORT_PHONE`, `SUPPORT_HOURS`, `SUPPORT_ADDRESS`, `SUPPORT_WEBSITE`, `LEGAL_UPDATED`, `GOVERNING_LAW`), never invented in the page. Privacy and Terms are drafts and only shown when signed in.

## 3. Out of scope or developer-only

- **AI assistant** (`/ai`): a chat panel calling an AI API. Optional.
- **Developer monitoring** (`/developer-monitoring/...`), Telescope, Horizon, logs: developer tools, not part of the school product.
- **Migration API** (`/api/migration/...`): exports a school's data (students, staff, fee structures, roles…) to move it to another system. Worth a look if the desktop app needs to import from the web app.

## 4. Compare with the desktop app

- [ ] Can the school set its colour and logo once, and does everything (screens and printouts) follow it?
- [ ] Is dark mode built from the same colour?
- [ ] Could the migration API be used to bring a school's web data into the desktop app?
