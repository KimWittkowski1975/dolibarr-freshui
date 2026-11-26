# Changelog

## [0.3.3] - 2026-11-26

### Added
- README with screenshots (`docs/screenshots/`) and a German section; first public release on GitHub

### Fixed
- Sidebar missing without a way to open it between 901px and eldy's "reduction 3" width (top menu entries × 47 + 130px, e.g. 1446px with 28 entries): tablets, phones in landscape, narrow desktop windows and pages a phone browser zooms out of. Above 900px the sidebar is now always docked; up to 900px the burger opens it as before.

## [0.3.2] - 2026-11-21

### Changed
- The sidebar keeps its scroll position when a menu entry is clicked (before, every page load started it at the top again, so entries further down had to be scrolled to again). Without a stored position (link, bookmark, Ctrl+K) the current entry is scrolled into view. Stored per browser tab (sessionStorage).

## [0.3.1] - 2026-11-20

### Changed
- Self-healing theme copy: when the theme fresh is in use and `htdocs/theme/fresh` is missing (database moved to another server) or older than the module (after an update), the menu manager or the login page copies it again (with a lock against parallel copies). Before, such a page was shown without any styling until "Reinstall theme files" was clicked.

## [0.3.0] - 2026-11-20

### Added
- Inter licence text `css/fonts/OFL.txt`

## [0.2.0] - 2026-11-20

### Added
- Start page "Heute" (`home.php`, menu Start → Heute): greeting, 4 key figures (open proposals, overdue invoices, my tasks today, stock below minimum; orders as fallback), "my next steps" (own events and open to-dos, own tasks, expiring proposals, overdue invoices, sorted late → today → soon), quick create, recently changed, and the user's core widgets (zone 0, same as the classic start page) in a folded section
- Every figure and line only with module enabled and right granted, per entity (getEntity) and restricted to own customers without "see all customers"
- Setup: "Heute" as start page for everybody (MAIN_LANDING_PAGE); the company name and "Start" in the sidebar then lead to "Heute"; deactivating the module resets this landing page

## [0.1.0] - 2026-11-20

### Added
- Theme "fresh" as stub on top of eldy, design tokens for light and dark mode, eldy variables mapped onto the tokens
- Menu manager `fresh_menu.php`: sidebar with all main areas, active area derived from the current page, eldy fallback for other themes
- Top bar with Ctrl+K menu palette and an appearance menu (per user): colour mode light/dark/auto, look with colour swatch, "Classic view"; applied at once, saved in the background, works without JavaScript as plain links
- Setup page: theme files status/reinstall, activation for everybody, accent colour, colour mode, font, login claim
- Login image upload on the setup page (JPG/PNG/WebP checked by content, max. 5 MB, antivirus via dol_move_uploaded_file); stored as `mycompany/logos/freshui_login_<time>.<ext>` so Dolibarr serves it before login; darkened top/bottom for readable text
- Theme thumbnail of the fresh look for the theme selection (theme stub 0.1.1)
- Lists: compact empty lists, visible filter fields, cells fit next to the sidebar; cancel/delete buttons in light and dark
- Agenda calendar on the colour tokens (dark mode), today badge in accent colour
- Inter font shipped locally (no external request)
- Looks: colour token sets in `theme/looks/*.php` (Standard, Graphit with dark sidebar, Warm with sand tones), each with light and dark mode; default on the setup page, per user in the appearance menu
- Sidebar uses its own tokens (`--f-side-*`)
