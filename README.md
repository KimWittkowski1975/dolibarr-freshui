# Fresh UI for Dolibarr

A modern look for Dolibarr ERP/CRM 24: the theme **fresh**, a sidebar navigation with a Ctrl+K search for menu entries and records,
a new login page, light and dark mode and a mobile layout. It changes the structure of the screen, not only the colours.

![Dolibarr eldy (left) and Fresh UI (right), same invoice list](docs/screenshots/compare.png)

| Start page "Heute" | Dark mode |
|---|---|
| ![Start page](docs/screenshots/today.png) | ![Dark mode](docs/screenshots/dark.png) |
| **Login page** | **Phone** |
| ![Login](docs/screenshots/login.png) | ![Phone](docs/screenshots/mobile.png) |

*Screenshots with fictional sample data (German user interface).*

## Features

- **Theme "fresh"** built on top of the installed eldy theme and driven by design tokens (one accent colour, neutral greys,
  status colours). eldy updates keep working because fresh loads eldy first and only adds its own layer.
- **Sidebar navigation**: all main areas with full names, the area of the current page unfolded. The area follows the
  page you are on, not the last one you visited.
- **Ctrl+K search**: type a few letters and jump to any menu entry, customer, product or document the user is allowed to
  open. Works with barcode scanners.
- **Appearance menu** in the top bar, per user: light, dark or automatic colour mode, the look, and the switch to the
  classic Dolibarr view (and back).
- **Looks**: colour worlds on top of the tokens — *Standard* (cool grey), *Graphit* (dark sidebar), *Warm* (sand tones),
  each with light and dark mode. A new look is one PHP file with token values in `theme/looks/`.
- **Start page "Heute"** (Home → Heute): greeting, four key figures, "my next steps" (own events and tasks, expiring
  proposals, overdue invoices), quick create, recently changed, and the user's usual Dolibarr widgets in a folded section.
  Every number respects module, rights, entity and the restriction to own customers. Can be set as start page for everybody.
- **Login page** with company name, claim and an optional photo.
- **Mobile**: the sidebar becomes a slide-in panel, list rows become small cards.
- **Branding** on the setup page: look, accent colour, colour mode, font, login claim and login image.

## How it works

Dolibarr picks the menu manager globally and the theme per user. The menu manager `fresh_menu.php` therefore shows the
sidebar only to users on the theme fresh and behaves exactly like eldy for everybody else.

About 20 core files include `htdocs/theme/<theme>/theme_vars.inc.php` directly. On activation the module therefore copies a
small stub to `htdocs/theme/fresh` (plus the images of the installed eldy); the stub loads the real CSS from the module.
No core file is changed. On deactivation the copy is removed and every setting that pointed to fresh goes back to eldy.

## Installation

1. Copy the folder `freshui` to `htdocs/custom/`.
2. Activate **Fresh UI** in *Home → Setup → Modules*. The web server needs write permission on `htdocs/theme`
   (otherwise copy `freshui/themestub` to `htdocs/theme/fresh` by hand).
3. In *Setup → Fresh UI* click **Use Fresh UI as default for everybody**, or let single users choose the theme "fresh"
   in their display settings.
4. Optional: in the same place **Use as start page for everybody** for the page "Heute", and upload a login image.

After an update of the module, or when the database was moved to another server, the theme copy is renewed automatically on the next page view (the button **Reinstall theme files** on the setup page does the same by hand).

## Requirements

- Dolibarr 24.0 or later
- PHP 7.4 or later

## Licence

GPL-3.0-or-later, see [LICENSE](LICENSE).
The font Inter (Rasmus Andersson) in `css/fonts` is licensed under the SIL Open Font License 1.1, see [css/fonts/OFL.txt](css/fonts/OFL.txt).

## Author

Copyright (C) 2026 Kim Wittkowski — kim@wittkowski-it.de

---

## Deutsch

**Fresh UI** gibt Dolibarr 24 ein modernes Aussehen: Theme „fresh“, Navigation als Seitenleiste mit Suche (Strg+K) nach Menüpunkten, Kunden, Artikeln und Belegen,
neue Anmeldeseite, Hell-/Dunkelmodus, Looks (Standard, Graphit, Warm), Handy-Ansicht und die Startseite „Heute“
mit Kennzahlen, nächsten Schritten, Schnellanlage und den gewohnten Widgets.

Es setzt auf dem installierten eldy auf und verändert keine Datei des Dolibarr-Kerns. Jeder Benutzer kann über
„Darstellung“ jederzeit zur klassischen Ansicht zurückwechseln; beim Deaktivieren des Moduls geht alles auf eldy zurück.

**Installation:** Ordner `freshui` nach `htdocs/custom/` kopieren (oder das ZIP aus den Releases entpacken), unter
*Start → Einrichtung → Module* „Fresh UI“ aktivieren (Schreibrecht auf `htdocs/theme` nötig), danach unter
*Einrichtung → Fresh UI* „Für alle als Standard verwenden“ und optional „Als Startseite für alle verwenden“.

Voraussetzungen: Dolibarr 24.0 oder neuer, PHP 7.4 oder neuer. Lizenz GPL-3.0-or-later.
