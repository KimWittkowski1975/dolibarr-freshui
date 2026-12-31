# Changelog

## [0.4.1] - 2026-12-31

### Security
- PostgreSQL only: SQL injection in the menu manager. The page path including text appended by the client was used in a
  query. Only the plain script path is used now. MySQL and MariaDB are not affected. All earlier versions are affected,
  please update if you use PostgreSQL.
- PostgreSQL only: the Ctrl+K search (new in 0.4.0) no longer passes texts to the database that the PostgreSQL driver of
  Dolibarr would rewrite as SQL statements.
- Start page "Heute": own agenda events respect the restriction to own customers and external users only see events of
  their company. Events without a customer stay visible for internal users.
- Start page "Heute": tasks (list and key figure) are only shown if the user may see the project.

## [0.4.0] - 2026-12-28

### Added
- The Ctrl+K search also finds records: customers, prospects and suppliers (name, code, e-mail, phone, town), products and
  services (reference, label, barcode, supplier reference) and documents (proposals, orders, shipments, invoices, supplier
  proposals, supplier orders, supplier invoices) by their reference or the reference of the partner. Shipments are also
  found by tracking number. With several words documents are found by company name, too ("miller 2612").
- Up to five hits per group, exact hits first, "Show all hits" opens the Dolibarr list with the same text.
- Text and Enter from a barcode scanner open the record directly if the hit is unambiguous.
- Every query respects module, rights, entity, the restriction to own customers and external users.

### Changed
- The search has its own files `js/palette.js` and `css/palette.css`, loaded with the file time in the URL, so an update
  works at once without clearing the browser cache.
- With two or more characters the six best menu entries are shown above the records.

## [0.3.10] - 2026-12-16

### Added
- Own colour for menu marks: below the six preset colours the pin panel offers "Own colour…" (colour picker,
  live preview, saved when the picker closes). Stored as `#rrggbb` per mark; existing marks keep working.

## [0.3.9] - 2026-12-16

### Added
- Colour marks in the sidebar: the pin button in the top bar marks the menu entry of the current page with one of six
  colours (a second click on the same colour or "Remove mark" takes it away). Marked entries get a coloured bar and
  background; closed main areas show a small dot per colour so marked pages in other areas are easy to find.
  Stored per user (user param `FRESHUI_MENUMARKS`). CSS and script are printed inline so the feature works right
  after an update without waiting for browser caches.

## [0.3.8] - 2026-12-06

### Fixed
- Sidebar content was 20px wider than the sidebar (eldy floats `div.vmenu` and forces `padding-right: 10px`), so
  with a classic scrollbar (Windows) the scrollbar covered the right edge of the entity select and the search field.

## [0.3.7] - 2026-12-06

### Fixed
- Entity switcher in the sidebar did nothing after an update from 0.3.5: browsers kept the old freshui.js (Dolibarr
  loads module js without a version in the URL). The switcher's script is now printed inline with the sidebar.

## [0.3.6] - 2026-12-06

### Added
- Entity switcher in the sidebar (module multicompany): a select directly below the company name; choosing an
  entity switches at once and reloads the current page - no globe dialog, no OK button. Same visibility and entity
  list as multicompany's globe (transverse mode or admin), the switch uses multicompany's own ajax endpoint.
  Hidden when there is only one entity; can be turned off with the constant `FRESHUI_HIDE_ENTITY_SWITCH`.

## [0.3.5] - 2026-12-02

### Fixed
- Start page "Heute": HTTP 500 when the core widget "Scheduled jobs" is active (box_scheduled_jobs expects a
  global `$form`, which core index.php creates before loading the widgets; home.php now does the same).

## [0.3.4] - 2026-11-28

### Fixed
- Theme copy readable for the web server: files 0644 / folders 0755 regardless of MAIN_UMASK. With a umask of 0660
  (Plesk hosting) the copied images answered 403 (e.g. the date picker icon showed as broken image).
- Spanish translation (es_ES).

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
