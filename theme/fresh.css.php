<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    freshui/theme/fresh.css.php
 * \ingroup freshui
 * \brief   The fresh layer, printed after the eldy stylesheet by htdocs/theme/fresh/style.css.php.
 *
 * Structure:
 *  1. design tokens (light, dark) - every colour below comes from a token
 *  2. eldy variables mapped onto the tokens (covers many places we do not style one by one)
 *  3. shell: sidebar, top bar, content area, mobile off-canvas
 *  4. components: typography, lists, cards, tabs, buttons, forms, badges, boxes, messages
 * The database is already closed here; settings come from $conf (getDolGlobalString).
 */

if (!defined('DOL_VERSION')) {
	exit;
}

// ---------------------------------------------------------------- settings
$freshAccent = getDolGlobalString('FRESHUI_ACCENT', '#2563EB');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $freshAccent)) {
	$freshAccent = '#2563EB';
}
$freshFontUrl = dol_buildpath('/freshui/css/fonts', 1);
$freshFont = (getDolGlobalString('FRESHUI_FONT', 'inter') === 'inter') ? "'InterFresh', " : '';

// Readable text on the accent: white unless the accent is light
$r = hexdec(substr($freshAccent, 1, 2));
$g = hexdec(substr($freshAccent, 3, 2));
$b = hexdec(substr($freshAccent, 5, 2));
$freshAccentInk = ((0.299 * $r + 0.587 * $g + 0.114 * $b) > 170) ? '#111827' : '#ffffff';

dol_include_once('/freshui/lib/freshui.lib.php');
$freshLooks = freshuiLooks();
$freshStd = $freshLooks['standard'] ?? array('light' => array(), 'dark' => array());

/**
 * Print a token block
 *
 * @param  string                $selector CSS selector
 * @param  array<string, string> $tokens   Tokens
 * @return void
 */
function freshuiPrintTokens($selector, $tokens)
{
	print $selector." {\n";
	foreach ($tokens as $k => $v) {
		if (preg_match('/^(--f-[a-z0-9-]+|color-scheme)$/', $k)) {
			print "\t".$k.': '.strtr((string) $v, array('{' => '', '}' => '', ';' => '', '<' => '')).";\n";
		}
	}
	print "}\n";
}
?>

/* ================================================================ freshui <?php echo DOL_VERSION; ?> */

@font-face {
	font-family: 'InterFresh';
	font-style: normal;
	font-weight: 100 900;
	font-display: swap;
	src: url('<?php echo $freshFontUrl; ?>/inter-latin-wght.woff2') format('woff2');
	unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
}
@font-face {
	font-family: 'InterFresh';
	font-style: normal;
	font-weight: 100 900;
	font-display: swap;
	src: url('<?php echo $freshFontUrl; ?>/inter-latin-ext-wght.woff2') format('woff2');
	unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF;
}

/* ---------------------------------------------------------------- 1. tokens (looks: theme/looks/*.php) */
:root {
	--f-accent: <?php echo $freshAccent; ?>;
	--f-accent-ink: <?php echo $freshAccentInk; ?>;
	--f-radius: 10px;
	--f-radius-sm: 6px;
	--f-font: <?php echo $freshFont; ?>system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
	--f-side-w: 252px;
	--f-top-h: 56px;
	/* sidebar follows the content colours unless a look sets its own */
	--f-side-bg: var(--f-surface);
	--f-side-border: var(--f-border);
	--f-side-text: var(--f-text-2);
	--f-side-strong: var(--f-text);
	--f-side-muted: var(--f-text-3);
	--f-side-hover: var(--f-hover);
	--f-side-active-bg: var(--f-accent-soft);
	--f-side-active-text: var(--f-accent-text);
	--f-side-current: var(--f-surface-3);
	--f-side-input: var(--f-surface);
}
<?php
freshuiPrintTokens(':root', $freshStd['light']);
freshuiPrintTokens('html[data-fresh-mode="dark"]', $freshStd['dark']);
print "@media (prefers-color-scheme: dark) {\n";
freshuiPrintTokens('html[data-fresh-mode="auto"], html:not([data-fresh-mode])', $freshStd['dark']);
print "}\n";
foreach ($freshLooks as $freshName => $freshLook) {
	if ($freshName === 'standard') {
		continue;
	}
	$freshSel = 'html[data-fresh-look="'.$freshName.'"]';
	// dark = complete standard dark + the look's dark values, so no light value of the look leaks into dark mode
	$freshLookDark = array_merge($freshStd['dark'], $freshLook['dark']);
	freshuiPrintTokens($freshSel, $freshLook['light']);
	freshuiPrintTokens($freshSel.'[data-fresh-mode="dark"]', $freshLookDark);
	print "@media (prefers-color-scheme: dark) {\n";
	freshuiPrintTokens($freshSel.'[data-fresh-mode="auto"], '.$freshSel.':not([data-fresh-mode])', $freshLookDark);
	print "}\n";
}
?>

/* ---------------------------------------------------------------- 2. eldy variables -> tokens */
:root, html[data-fresh-mode] {
	--colorbackhmenu1: var(--f-surface);
	--colorbackvmenu1: var(--f-surface);
	--colorbacktitle1: var(--f-surface-2);
	--colorbacktabcard1: var(--f-surface);
	--colorbacktabactive: var(--f-surface-3);
	--colorbacklineimpair1: var(--f-surface);
	--colorbacklineimpair2: var(--f-surface);
	--colorbacklinepair1: var(--f-surface);
	--colorbacklinepair2: var(--f-surface);
	--colorbacklinepairhover: var(--f-hover);
	--colorbacklinepairchecked: var(--f-accent-soft);
	--colorbacklinebreak: var(--f-surface-2);
	--colorbackbody: var(--f-bg);
	--colorbackmobilemenu: var(--f-surface);
	--colorbackgrey: var(--f-surface-3);
	--colortexttitlenotab: var(--f-text);
	--colortexttitlenotab2: var(--f-text-2);
	--colortexttitle: var(--f-text);
	--colortexttitlelink: var(--f-accent-text);
	--colortext: var(--f-text);
	--colortextlink: var(--f-accent-text);
	--colortextbackhmenu: var(--f-text-2);
	--colortextbackvmenu: var(--f-text-2);
	--colortopbordertitle1: var(--f-border);
	--listetotal: var(--f-text-3);
	--inputbackgroundcolor: var(--f-surface);
	--inputbackgroundcolordisabled: var(--f-surface-3);
	--inputcolordisabled: var(--f-text-3);
	--inputbordercolor: var(--f-border-strong);
	--tooltipbgcolor: var(--f-surface);
	--tooltipfontcolor: var(--f-text);
	--oddevencolor: var(--f-text);
	--colorboxstatsborder: var(--f-border);
	--fieldrequiredcolor: var(--f-text);
	--colortextbacktab: var(--f-text);
	--colorboxiconbg: var(--f-surface-3);
	--refidnocolor: var(--f-text-2);
	--tableforfieldcolor: var(--f-text-3);
	--amountremaintopaycolor: var(--f-danger);
	--amountpaymentcomplete: var(--f-success);
	--tablevalidbgcolor: var(--f-warning-soft);
	--infoboxmoduleenabledbgcolor: var(--f-surface);
	--butactionbg: var(--f-accent);
	--textbutaction: var(--f-accent-ink);
	--colorblack: var(--f-text);
	--colorwhite: var(--f-surface);
}

/* ---------------------------------------------------------------- 3. shell */
html, body {
	background: var(--f-bg) !important;
}
body, button, input, select, textarea, .select2-container, table, td, th, div, span, a {
	font-family: var(--f-font);
}
body {
	color: var(--f-text);
	font-size: 14px;
	line-height: 1.5;
	-webkit-font-smoothing: antialiased;
	-moz-osx-font-smoothing: grayscale;
	font-feature-settings: "cv11", "ss01";
}
a, a:link, a:visited {
	color: var(--f-accent-text);
}

/* top bar: right of the sidebar */
header#id-top.side-nav-vert {
	position: fixed;
	top: 0;
	left: var(--f-side-w);
	right: 0;
	height: var(--f-top-h);
	z-index: 1005;
	display: flex;
	align-items: center;
	background: color-mix(in srgb, var(--f-surface) 88%, transparent) !important;
	backdrop-filter: saturate(1.4) blur(8px);
	border-bottom: 1px solid var(--f-border);
	box-shadow: none;
}
#tmenu_tooltip.tmenu {
	flex: 1 1 auto;
	height: var(--f-top-h);
	padding: 0;
	background: transparent;
}
div.tmenudiv {
	height: 100%;
}
.fresh-topbar {
	display: flex;
	align-items: center;
	gap: 8px;
	height: 100%;
	padding: 0 16px 0 24px;
}
.fresh-topbar-spacer {
	flex: 1 1 auto;
}
.fresh-cmdk {
	display: inline-flex;
	align-items: center;
	gap: 10px;
	min-width: 280px;
	height: 36px;
	padding: 0 8px 0 12px;
	border: 1px solid var(--f-border);
	border-radius: 8px;
	background: var(--f-surface-2);
	color: var(--f-text-3);
	font-size: 13px;
	cursor: pointer;
	transition: border-color .15s, background .15s;
}
.fresh-cmdk:hover {
	border-color: var(--f-border-strong);
	background: var(--f-surface);
}
.fresh-cmdk-label {
	flex: 1 1 auto;
	text-align: left;
}
.fresh-cmdk kbd {
	font: 500 11px/1 var(--f-font);
	padding: 4px 6px;
	border: 1px solid var(--f-border);
	border-radius: 5px;
	background: var(--f-surface);
	color: var(--f-text-3);
}
.fresh-topbtn, .fresh-burger {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	height: 36px;
	min-width: 36px;
	justify-content: center;
	padding: 0 10px;
	border: 0;
	border-radius: 8px;
	background: transparent;
	color: var(--f-text-2) !important;
	font-size: 13px;
	cursor: pointer;
	text-decoration: none !important;
}
.fresh-topbtn:hover, .fresh-burger:hover {
	background: var(--f-hover);
	color: var(--f-text) !important;
}
.fresh-burger {
	display: none;
}
html[data-fresh-mode="dark"] .fresh-icon-dark, html[data-fresh-mode="light"] .fresh-icon-light, html[data-fresh-mode="auto"] .fresh-icon-light {
	display: none;
}
@media (prefers-color-scheme: dark) {
	html[data-fresh-mode="auto"] .fresh-icon-light { display: inline; }
	html[data-fresh-mode="auto"] .fresh-icon-dark { display: none; }
}

/* appearance menu (colour mode, look, classic view) */
.fresh-appear {
	position: relative;
}
.fresh-appear-caret {
	font-size: 11px;
	opacity: 0.7;
}
.fresh-appear-panel {
	position: absolute;
	right: 0;
	top: calc(100% + 6px);
	z-index: 1100;
	width: 264px;
	padding: 8px;
	background: var(--f-surface);
	border: 1px solid var(--f-border);
	border-radius: 12px;
	box-shadow: var(--f-shadow-lg, 0 12px 32px rgba(15, 23, 42, 0.16));
	color: var(--f-text);
	font: 400 13px/1.4 var(--f-font);
	text-align: left;
}
.fresh-appear-panel[hidden] {
	display: none;
}
.fresh-appear-title {
	padding: 6px 8px 4px;
	font-size: 11px;
	font-weight: 600;
	letter-spacing: 0.04em;
	text-transform: uppercase;
	color: var(--f-text-3);
}
.fresh-appear-seg {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 2px;
	margin: 0 4px 6px;
	padding: 3px;
	background: var(--f-surface-3);
	border-radius: 9px;
}
.fresh-appear-seg a {
	display: flex;
	align-items: center;
	justify-content: center;
	gap: 6px;
	height: 30px;
	border-radius: 7px;
	color: var(--f-text-2) !important;
	text-decoration: none !important;
	font-weight: 500;
}
.fresh-appear-seg a:hover {
	color: var(--f-text) !important;
}
.fresh-appear-seg a.is-on {
	background: var(--f-surface);
	color: var(--f-text) !important;
	box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
}
.fresh-appear-looks {
	display: flex;
	flex-direction: column;
	gap: 2px;
	margin-bottom: 6px;
}
.fresh-appear-look, .fresh-appear-classic {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 7px 8px;
	border-radius: 8px;
	color: var(--f-text) !important;
	text-decoration: none !important;
}
.fresh-appear-look:hover, .fresh-appear-classic:hover {
	background: var(--f-hover);
}
.fresh-swatch {
	position: relative;
	flex: 0 0 auto;
	width: 34px;
	height: 24px;
	border-radius: 6px;
	border: 1px solid var(--f-border-strong);
	overflow: hidden;
}
.fresh-swatch i {
	position: absolute;
	left: 0;
	top: 0;
	bottom: 0;
	width: 11px;
	border-right: 1px solid rgba(0, 0, 0, 0.08);
}
.fresh-swatch b {
	position: absolute;
	left: 15px;
	right: 4px;
	top: 5px;
	height: 9px;
	border-radius: 2px;
	box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.06);
}
.fresh-appear-look-name {
	flex: 1 1 auto;
	font-weight: 500;
}
.fresh-appear-look-name small {
	display: block;
	font-size: 12px;
	font-weight: 400;
	color: var(--f-text-3);
}
@media (max-width: 600px) {
	.fresh-appear {
		position: static;
	}
	.fresh-appear-panel {
		position: fixed;
		left: 12px;
		right: 12px;
		top: 64px;
		width: auto;
	}
}
.fresh-appear-check {
	visibility: hidden;
	color: var(--f-accent);
}
.fresh-appear-look.is-on .fresh-appear-check {
	visibility: visible;
}
.fresh-appear-classic {
	margin-top: 2px;
	border-top: 1px solid var(--f-border);
	border-radius: 0 0 8px 8px;
	padding-top: 10px;
	color: var(--f-text-2) !important;
}
.fresh-appear-classic .fas {
	width: 34px;
	text-align: center;
}

/* user block (printed by main.inc.php) sits in the top bar */
header#id-top div.login_block {
	position: static;
	display: flex;
	align-items: center;
	height: var(--f-top-h);
	padding: 0 16px 0 0;
	line-height: normal;
	background: transparent;
}
header#id-top div.login_block a, header#id-top div.login_block span.aversion {
	color: var(--f-text-2);
}
header#id-top .login_block_other, header#id-top .login_block_user {
	display: flex;
	align-items: center;
}
header#id-top .login_block_tools {
	display: none;
}
header#id-top div.login_block .atoploginusername {
	max-width: 160px;
	color: var(--f-text);
	font-weight: 500;
}

/* sidebar */
#id-container {
	display: block;
	width: auto;
	padding-left: var(--f-side-w);
	padding-top: var(--f-top-h);
	box-sizing: border-box;
}
.side-nav {
	position: fixed;
	top: 0;
	bottom: 0;
	left: 0;
	width: var(--f-side-w);
	display: block;
	overflow-y: auto;
	overscroll-behavior: contain;
	z-index: 1010;
	padding: 0;
	background: var(--f-side-bg);
	border-right: 1px solid var(--f-side-border);
	border-bottom: 0;
	box-shadow: none;
	scrollbar-width: thin;
}
#id-left {
	display: block;
	padding: 0;
	background: transparent;
}
#id-left div.vmenu, #id-left .fresh-nav {
	width: auto;
	float: none;
	padding: 0;
	margin: 0;
	background: transparent;
	border: 0;
	box-shadow: none;
}
/* eldy floats div.vmenu and adds padding-right:10px !important: the sidebar content then was 20px wider than the
   sidebar and ran under its scrollbar (entity select, search) */
#id-left div.vmenu {
	padding-right: 0 !important;
	box-sizing: border-box;
}
#id-right {
	display: block;
	width: auto;
	padding: 24px 32px 48px;
	background: var(--f-bg);
	box-sizing: border-box;
}
.fresh-brand {
	display: flex;
	align-items: center;
	gap: 10px;
	height: var(--f-top-h);
	padding: 0 20px;
	border-bottom: 1px solid var(--f-side-border);
	color: var(--f-side-strong) !important;
	font-weight: 650;
	font-size: 15px;
	text-decoration: none !important;
}
.fresh-brand img {
	max-height: 30px;
	max-width: 120px;
}
.fresh-brand-mark {
	display: inline-grid;
	place-items: center;
	width: 30px;
	height: 30px;
	border-radius: 8px;
	background: var(--f-accent);
	color: var(--f-accent-ink);
	font-weight: 700;
}
.fresh-brand-name {
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
/* entity switcher (module multicompany) directly below the brand */
.fresh-entity {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 12px 14px 0;
}
.fresh-entity-icon {
	color: var(--f-side-muted);
	cursor: pointer;
}
html .fresh-entity select.fresh-entity-select {
	flex: 1 1 auto;
	min-width: 0;
	width: 100%;
	max-width: 100%;
	height: 34px;
	padding: 4px 8px;
	border: 1px solid var(--f-side-border) !important;
	border-radius: 8px;
	background-color: var(--f-side-input) !important;
	color: var(--f-side-strong) !important;
	font-weight: 600;
	cursor: pointer;
}
.fresh-entity.is-busy {
	opacity: .6;
	pointer-events: none;
}
.fresh-search {
	padding: 12px 14px 4px;
}
.fresh-search, .fresh-search * {
	box-sizing: border-box;
}
.fresh-search .select2-container, .fresh-search select, .fresh-search input {
	width: 100% !important;
	max-width: 100% !important;
}
/* the version number in the top bar is noise for users */
header#id-top div.login_block span.aversion {
	display: none;
}
/* news banner of the module news: calm accent instead of red */
div.news-banner, div.news-banner.news-banner-important {
	background: var(--f-accent-soft) !important;
	border: 1px solid color-mix(in srgb, var(--f-accent) 25%, var(--f-border)) !important;
	border-left: 4px solid var(--f-accent) !important;
	border-radius: var(--f-radius) !important;
	color: var(--f-text) !important;
	box-shadow: none !important;
}
div.news-banner a, div.news-banner span {
	color: var(--f-accent-text) !important;
}
.fresh-areas, .fresh-sub {
	list-style: none;
	margin: 0;
	padding: 0;
}
.fresh-areas {
	padding: 8px 10px 24px;
}
.fresh-area-link {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 7px 10px;
	border-radius: 8px;
	color: var(--f-side-text) !important;
	font-weight: 500;
	text-decoration: none !important;
	transition: background .12s, color .12s;
}
.fresh-area-link:hover {
	background: var(--f-side-hover);
	color: var(--f-side-strong) !important;
}
.fresh-area-icon {
	display: inline-grid;
	place-items: center;
	width: 20px;
	color: var(--f-side-muted);
	font-size: 15px;
}
.fresh-area-icon .pictofixedwidth, .fresh-area-icon .fa, .fresh-area-icon .fas {
	width: auto;
	margin: 0 !important;
	padding: 0 !important;
	color: inherit !important;
	opacity: 1 !important;
}
.fresh-area.is-active > .fresh-area-link {
	background: var(--f-side-active-bg);
	color: var(--f-side-active-text) !important;
	font-weight: 600;
}
.fresh-area.is-active .fresh-area-icon {
	color: var(--f-side-active-text);
}
.fresh-sub {
	margin: 4px 0 10px 19px;
	padding-left: 12px;
	border-left: 1px solid var(--f-side-border);
}
.fresh-sub-item a, .fresh-sub-item span {
	display: block;
	padding: 5px 10px;
	border-radius: 6px;
	color: var(--f-side-text) !important;
	font-size: 13px;
	line-height: 1.35;
	text-decoration: none !important;
}
.fresh-sub-item a:hover {
	background: var(--f-side-hover);
	color: var(--f-side-strong) !important;
}
.fresh-sub-item.is-group > a, .fresh-sub-item.is-group > span {
	margin-top: 8px;
	color: var(--f-side-strong) !important;
	font-weight: 600;
}
.fresh-sub-item.is-group:first-child > a, .fresh-sub-item.is-group:first-child > span {
	margin-top: 0;
}
.fresh-sub-item.level1 a, .fresh-sub-item.level1 span {
	padding-left: 18px;
}
.fresh-sub-item.level2 a, .fresh-sub-item.level2 span {
	padding-left: 28px;
	font-size: 12.5px;
}
.fresh-sub-item.is-current > a {
	background: var(--f-side-current);
	color: var(--f-side-strong) !important;
	font-weight: 600;
}
.fresh-sub-item.is-disabled span {
	opacity: .5;
}
.freshui-backlink {
	display: none;
}

/* mobile and small tablets: sidebar becomes an off-canvas panel, eldy's body.sidebar-collapse = closed */
@media only screen and (max-width: 900px) {
	header#id-top.side-nav-vert {
		left: 0;
	}
	#id-container {
		padding-left: 0;
	}
	.fresh-burger {
		display: inline-flex;
	}
	.fresh-topbar {
		padding-left: 8px;
	}
	.fresh-cmdk {
		min-width: 0;
		width: 40px;
		padding: 0;
		justify-content: center;
	}
	.fresh-cmdk-label, .fresh-cmdk kbd, .fresh-classic-label, .fresh-appear-label, .fresh-appear-caret {
		display: none;
	}
	.side-nav, body.sidebar-collapse .side-nav {
		display: block;
		position: fixed;
		padding: 0;
		width: min(86vw, 300px);
		transform: translateX(0);
		transition: transform .2s ease;
		box-shadow: var(--f-shadow-lg);
	}
	body.sidebar-collapse .side-nav {
		transform: translateX(-105%);
		box-shadow: none;
	}
	body.sidebar-collapse header#id-top div.login_block, header#id-top div.login_block {
		display: flex;
		position: static;
		padding: 0 8px 0 0;
		top: auto;
	}
	#id-right {
		padding: 16px 14px 40px;
	}
	body:not(.sidebar-collapse):has(.fresh-nav)::after {
		content: "";
		position: fixed;
		inset: 0;
		z-index: 1006;
		background: rgba(15, 17, 21, .35);
	}
}

/* above 900px the sidebar is always docked. eldy hides it with body.sidebar-collapse up to
   (top menu entries x 47 + 130)px, e.g. 1446px with 28 entries; the burger only exists up to 900px,
   so between both widths there was neither a sidebar nor a way to open it (tablets, phones in landscape,
   narrow desktop windows, pages a phone browser zooms out of). */
@media only screen and (min-width: 901px) {
	body.sidebar-collapse .side-nav, .side-nav {
		display: block;
	}
}

/* ---------------------------------------------------------------- 4. components */

/* titles */
div.titre, .titre, table.centpercent.notopnoleftnoright.table-fiche-title .titre, div.titre.inline-block {
	color: var(--f-text) !important;
	font-weight: 650;
	font-size: 20px;
	letter-spacing: -0.01em;
}
.table-fiche-title {
	margin-bottom: 12px !important;
}
.pictotitle, .table-fiche-title .pictotitle {
	color: var(--f-text-3) !important;
	opacity: 1;
}

/* lists */
div.div-table-responsive, div.div-table-responsive-no-min {
	background: var(--f-surface);
	border: 1px solid var(--f-border);
	border-radius: var(--f-radius);
	box-shadow: var(--f-shadow);
}
div.div-table-responsive > table.liste, div.div-table-responsive-no-min > table.noborder, table.liste, table.noborder {
	border: 0 !important;
	border-radius: var(--f-radius);
	background: var(--f-surface);
}
/* full-page lists: eldy keeps min-height 392px on the wrapper so dropdowns have room; the card is drawn by the table
   so a short list does not show a large empty card (the wrapper stays transparent, padding keeps the shadow visible) */
@media only screen and (min-width: 601px) {
	div.fiche > form > div.div-table-responsive, div.fiche > div.tabBar > form > div.div-table-responsive {
		background: transparent;
		border: 0;
		box-shadow: none;
		border-radius: 0;
		padding: 1px 4px 10px;
		margin: -1px -4px 0;
	}
	div.fiche > form > div.div-table-responsive > table.liste, div.fiche > div.tabBar > form > div.div-table-responsive > table.liste {
		border: 1px solid var(--f-border) !important;
		border-collapse: separate !important;
		border-spacing: 0;
		box-shadow: var(--f-shadow);
		overflow: hidden;
	}
}
table.liste tr.liste_titre th, table.liste tr.liste_titre td, tr.liste_titre th, tr.liste_titre td, table.noborder tr.liste_titre td {
	background: var(--f-surface-2) !important;
	color: var(--f-text-3) !important;
	font-size: 12px;
	font-weight: 600;
	text-transform: none;
	border-bottom: 1px solid var(--f-border) !important;
	border-top: 0 !important;
}
tr.liste_titre th a, tr.liste_titre td a, tr.liste_titre th a:link {
	color: var(--f-text-3) !important;
}
tr.liste_titre_filter td.liste_titre, tr.liste_titre_filter th {
	background: var(--f-surface) !important;
	border-bottom: 1px solid var(--f-border) !important;
	padding-top: 8px !important;
	padding-bottom: 8px !important;
}
table.liste tr.oddeven td, table.noborder tr.oddeven td, .oddeven > td {
	border-bottom: 1px solid var(--f-border) !important;
	border-top: 0 !important;
	padding-top: 10px !important;
	padding-bottom: 10px !important;
	color: var(--f-text);
}
table.liste tr.oddeven:last-of-type td, table.noborder tr.oddeven:last-of-type td {
	border-bottom: 0 !important;
}
tr.oddeven:hover td, tr.oddeven:hover {
	background: var(--f-hover) !important;
}
tr.liste_total td, tr.liste_total_wrap td {
	background: var(--f-surface-2) !important;
	color: var(--f-text) !important;
	font-weight: 600;
	border-top: 1px solid var(--f-border) !important;
}
.liste_titre input, .liste_titre select, tr.liste_titre_filter input[type=text] {
	border-radius: 6px !important;
}
/* filter row: eldy draws its fields almost borderless; give them the same frame as the select boxes next to them */
tr.liste_titre_filter, div.liste_titre_bydiv {
	/* eldy colours these fields with an ID-weighted rule through these variables */
	--colorbacktitle1: var(--f-border-strong);
	--inputbordercolor: var(--f-border-strong);
}
html tr.liste_titre_filter input[type=text]:not(.select2-search__field), html tr.liste_titre_filter input:not([type]):not(.select2-search__field), html tr.liste_titre_filter input[type=search]:not(.select2-search__field), html tr.liste_titre_filter input[type=number] {
	border: 1px solid var(--f-border-strong) !important;
	background-color: var(--f-surface) !important;
	height: 30px;
	padding: 0 8px !important;
}
html tr.liste_titre_filter input:not(.select2-search__field):focus {
	border-color: var(--f-accent) !important;
	box-shadow: 0 0 0 3px color-mix(in srgb, var(--f-accent) 18%, transparent) !important;
	outline: none;
}
/* slightly narrower cells so typical lists fit next to the sidebar without horizontal scrolling */
@media only screen and (min-width: 901px) {
	table.liste > tbody > tr > td, table.liste > tbody > tr > th, table.liste > thead > tr > th {
		padding-left: 7px !important;
		padding-right: 7px !important;
	}
}
div.liste_titre_bydiv, .liste_titre_bydiv {
	background: var(--f-surface-2) !important;
	border: 0 !important;
}

/* cards */
div.fiche {
	margin: 0;
}
div.tabBar, div.tabBar.tabBarWithBottom {
	background: var(--f-surface);
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius);
	box-shadow: var(--f-shadow);
	padding: 20px 24px;
}
div.arearef, div.arearefnobottom {
	padding-bottom: 16px;
	margin-bottom: 8px;
	border-bottom: 1px solid var(--f-border);
}
div.refid, div.refidno, .refid {
	color: var(--f-text);
}
div.refid {
	font-size: 20px;
	font-weight: 650;
	letter-spacing: -0.01em;
}
div.refidno {
	color: var(--f-text-2);
	font-size: 13px;
}
.photoref, div.photoref {
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius) !important;
	background: var(--f-surface-2) !important;
	box-shadow: none !important;
}
table.border.tableforfield > tbody > tr > td, table.tableforfield > tbody > tr > td, table.border > tbody > tr > td {
	border-color: var(--f-border) !important;
	padding-top: 8px !important;
	padding-bottom: 8px !important;
}
/* label cells contain a small table (label + edit pencil): no extra padding there */
table.tableforfield table.nobordernopadding td, table.border table.nobordernopadding td {
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	border: 0 !important;
}
table.border.tableforfield, table.tableforfield {
	border-collapse: collapse;
}
td.titlefield, td.titlefieldcreate, .tableforfield td.titlefield, table.tableforfield td:first-child {
	color: var(--f-text-3) !important;
	font-weight: 500;
}
/* empty value cells are visually quieter */
table.tableforfield tr:has(> td:last-child:empty) td:first-child {
	color: color-mix(in srgb, var(--f-text-3) 65%, transparent) !important;
}

/* tabs */
div.tabs {
	border-bottom: 1px solid var(--f-border);
	margin-bottom: 16px !important;
	padding: 0 !important;
}
div.tabs a.tab, div.tabs .tabsElem a, .tabsElem a.tab {
	background: transparent !important;
	border: 0 !important;
	border-bottom: 2px solid transparent !important;
	border-radius: 0 !important;
	color: var(--f-text-2) !important;
	font-weight: 500;
	padding: 10px 2px !important;
	margin-right: 18px !important;
}
div.tabs a.tab:hover {
	color: var(--f-text) !important;
}
div.tabs a.tabactive, div.tabs a.tab#active, .tabsElem a.tabactive {
	color: var(--f-text) !important;
	border-bottom-color: var(--f-accent) !important;
	font-weight: 600;
}
div.tabsElem {
	margin-top: 0;
}
.tabs .badge {
	background: var(--f-surface-3) !important;
	color: var(--f-text-2) !important;
}

/* agenda month/week/day: eldy writes fixed light colours; map them onto the tokens (light and dark) */
table.cal_month {
	background: var(--f-surface);
	border-color: var(--f-border) !important;
}
.cal_current_month, .cal_current_month_peruserleft, .cal_today, .cal_today_peruser, .cal_today_peruser_peruserleft {
	background: var(--f-surface) !important;
	border-color: var(--f-border) !important;
}
.cal_other_month, .cal_other_month_right {
	background: var(--f-surface-2) !important;
	border-color: var(--f-border) !important;
}
.cal_past_month {
	background: var(--f-surface-3) !important;
	border-color: var(--f-border) !important;
}
.cal_current_month_right, .cal_current_month_oneday {
	border-color: var(--f-border) !important;
}
td.cal_today, td.cal_today_peruser {
	background: color-mix(in srgb, var(--f-accent) 7%, var(--f-surface)) !important;
}
.badgeliketopmenu {
	background: var(--f-accent) !important;
	color: var(--f-accent-ink) !important;
}
table.cal_month td, table.cal_month th {
	color: var(--f-text);
}

/* buttons */
.butAction, a.butAction, .button, input.button, button.button, a.button, .butActionNew {
	background: var(--f-accent) !important;
	color: var(--f-accent-ink) !important;
	border: 1px solid transparent !important;
	border-radius: 8px !important;
	box-shadow: var(--f-shadow) !important;
	font-weight: 550;
	text-transform: none !important;
	padding: 7px 14px !important;
	text-decoration: none !important;
	transition: filter .12s, box-shadow .12s;
}
.butAction:hover, a.butAction:hover, .button:hover, input.button:hover {
	filter: brightness(1.06);
	box-shadow: 0 2px 6px color-mix(in srgb, var(--f-accent) 30%, transparent) !important;
}
.butActionDelete, a.butActionDelete {
	background: var(--f-surface) !important;
	color: var(--f-danger) !important;
	border: 1px solid color-mix(in srgb, var(--f-danger) 35%, var(--f-border)) !important;
	border-radius: 8px !important;
	box-shadow: none !important;
	text-transform: none !important;
	padding: 7px 14px !important;
}
.butActionRefused, a.butActionRefused, .butActionNewRefused {
	background: var(--f-surface-3) !important;
	color: var(--f-text-3) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: 8px !important;
	box-shadow: none !important;
	text-transform: none !important;
	padding: 7px 14px !important;
}
input.button.button-cancel, .button-cancel, input.button[name=cancel] {
	background: var(--f-surface) !important;
	color: var(--f-text) !important;
	border: 1px solid var(--f-border-strong) !important;
	box-shadow: none !important;
}
/* eldy's own rules are more specific (:link, :not(.buttongen)); the html prefix wins over them in light and dark mode */
html .butActionDelete, html .butActionDelete:link, html .butActionDelete:visited, html .butActionDelete:hover, html .butActionDelete:active, html .buttonDelete {
	background: var(--f-surface) !important;
	color: var(--f-danger) !important;
	border: 1px solid color-mix(in srgb, var(--f-danger) 35%, var(--f-border)) !important;
}
html .butActionDelete:hover, html .buttonDelete:hover {
	background: var(--f-danger-soft) !important;
}
html .button.button-cancel:not(.buttongen), html .button.button-cancel:not(.buttongen):link, html .button.button-cancel:not(.buttongen):visited, html .button.button-cancel:not(.buttongen):active {
	background: var(--f-surface) !important;
	color: var(--f-text) !important;
	border: 1px solid var(--f-border-strong) !important;
	box-shadow: none !important;
}
html .button.button-cancel:not(.buttongen):hover {
	background: var(--f-hover) !important;
	color: var(--f-text) !important;
}
div.tabsAction {
	margin: 20px 0 8px;
	gap: 8px;
}

/* forms */
input[type=text], input[type=password], input[type=email], input[type=number], input[type=tel], input[type=url], input[type=search], input[type=date], textarea, select, .select2-container--default .select2-selection--single, .select2-container--default .select2-selection--multiple {
	border: 1px solid var(--f-border-strong) !important;
	border-radius: 7px !important;
	background-color: var(--f-surface) !important;
	color: var(--f-text) !important;
	box-shadow: none;
}
input[type=text], input[type=password], input[type=email], input[type=number], input[type=tel], input[type=search], select {
	min-height: 32px;
	padding: 4px 9px;
}
.select2-container--default .select2-selection--single {
	min-height: 32px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
	color: var(--f-text) !important;
	line-height: 30px !important;
}
input:focus, textarea:focus, select:focus, .select2-container--focus .select2-selection, .select2-container--open .select2-selection {
	outline: none !important;
	border-color: var(--f-accent) !important;
	box-shadow: 0 0 0 3px color-mix(in srgb, var(--f-accent) 22%, transparent) !important;
}
.select2-dropdown {
	background: var(--f-surface) !important;
	border-color: var(--f-border-strong) !important;
	border-radius: 8px !important;
	box-shadow: var(--f-shadow-lg) !important;
	color: var(--f-text);
}
.select2-results__option--highlighted, .select2-container--default .select2-results__option--highlighted[aria-selected] {
	background: var(--f-accent-soft) !important;
	color: var(--f-text) !important;
}
::placeholder {
	color: var(--f-text-3) !important;
	opacity: 1;
}

/* badges and status */
.badge {
	border-radius: 999px !important;
	font-weight: 600;
	padding: 3px 9px !important;
	letter-spacing: 0;
}
.badge-status4, .badge-status6 {
	background: var(--f-success-soft) !important;
	color: var(--f-success) !important;
	border: 0 !important;
}
.badge-status1 {
	background: var(--f-warning-soft) !important;
	color: var(--f-warning) !important;
	border: 0 !important;
}
.badge-status8, .badge-status9 {
	background: var(--f-danger-soft) !important;
	color: var(--f-danger) !important;
	border: 0 !important;
}
.badge-status0, .badge-status5 {
	background: var(--f-surface-3) !important;
	color: var(--f-text-2) !important;
	border: 0 !important;
}
.badge-status3, .badge-status7 {
	background: var(--f-accent-soft) !important;
	color: var(--f-accent-text) !important;
	border: 0 !important;
}

/* dashboard boxes */
.info-box, div.info-box, .box-flex-item .info-box {
	background: var(--f-surface) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius) !important;
	box-shadow: var(--f-shadow) !important;
	min-height: 0;
}
.info-box-icon {
	background: var(--f-surface-2) !important;
	border-radius: var(--f-radius) 0 0 var(--f-radius) !important;
}
.info-box-icon .fa, .info-box-icon i, .info-box-icon span {
	color: var(--f-text-3) !important;
	opacity: 1 !important;
}
.info-box-title {
	color: var(--f-text-3) !important;
	font-size: 11.5px;
	font-weight: 600;
	letter-spacing: .04em;
}
div.box, .boxtable, table.boxtable {
	background: var(--f-surface) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius) !important;
	box-shadow: var(--f-shadow) !important;
	overflow: hidden;
}
.boxstats, a.boxstatsindicator .boxstats {
	background: var(--f-surface) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius) !important;
	box-shadow: var(--f-shadow) !important;
}

/* messages */
div.ok, div.info, div.warning, div.error {
	border-radius: var(--f-radius) !important;
	border: 1px solid var(--f-border) !important;
	box-shadow: none !important;
	padding: 12px 16px !important;
}
div.warning {
	background: var(--f-warning-soft) !important;
	color: var(--f-text) !important;
	border-color: color-mix(in srgb, var(--f-warning) 30%, var(--f-border)) !important;
}
div.error {
	background: var(--f-danger-soft) !important;
	color: var(--f-text) !important;
	border-color: color-mix(in srgb, var(--f-danger) 30%, var(--f-border)) !important;
}
div.info {
	background: var(--f-accent-soft) !important;
	color: var(--f-text) !important;
}
.jnotify-container .jnotify-notification .jnotify-background {
	border-radius: var(--f-radius) !important;
	box-shadow: var(--f-shadow-lg) !important;
}

/* pagination */
div.pagination li a, div.pagination li span, .pagination li a {
	border-radius: 6px !important;
	border-color: var(--f-border) !important;
	color: var(--f-text-2) !important;
	background: var(--f-surface) !important;
}
div.pagination li.pagination span.active, div.pagination li a.active {
	background: var(--f-accent) !important;
	color: var(--f-accent-ink) !important;
	border-color: var(--f-accent) !important;
}

/* dropdowns, tooltips */
.dropdown-menu, .login_block .dropdown-menu, .tmenu .dropdown-menu {
	background: var(--f-surface) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: var(--f-radius) !important;
	box-shadow: var(--f-shadow-lg) !important;
	color: var(--f-text);
}
.ui-tooltip, .classfortooltip + .ui-tooltip, div.ui-tooltip {
	background: var(--f-surface) !important;
	color: var(--f-text) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: 8px !important;
	box-shadow: var(--f-shadow-lg) !important;
}
.ui-dialog, .ui-widget-content {
	background: var(--f-surface) !important;
	color: var(--f-text) !important;
	border-color: var(--f-border) !important;
}
.ui-dialog {
	border-radius: 12px !important;
	box-shadow: var(--f-shadow-lg) !important;
}
.ui-widget-header {
	background: var(--f-surface-2) !important;
	border: 0 !important;
	color: var(--f-text) !important;
}

/* dark mode: images and fixed light backgrounds of eldy */
html[data-fresh-mode="dark"] .photoref img, html[data-fresh-mode="dark"] img.photoref {
	filter: brightness(.9);
}

/* Ctrl+K palette */
.fresh-pal {
	position: fixed;
	inset: 0;
	z-index: 100000;
	display: none;
	align-items: flex-start;
	justify-content: center;
	padding-top: 12vh;
	background: rgba(15, 17, 21, .4);
	backdrop-filter: blur(2px);
}
.fresh-pal.is-open {
	display: flex;
}
.fresh-pal-box {
	width: min(640px, calc(100vw - 24px));
	background: var(--f-surface);
	border: 1px solid var(--f-border);
	border-radius: 14px;
	box-shadow: var(--f-shadow-lg);
	overflow: hidden;
}
input.fresh-pal-input, .fresh-pal-box input[type=search].fresh-pal-input {
	width: 100%;
	box-sizing: border-box;
	height: 54px;
	padding: 0 18px !important;
	border: 0 !important;
	border-bottom: 1px solid var(--f-border) !important;
	border-radius: 0 !important;
	background: var(--f-surface) !important;
	color: var(--f-text) !important;
	font-size: 16px;
	box-shadow: none !important;
}
.fresh-pal-list {
	list-style: none;
	margin: 0;
	padding: 6px;
	max-height: min(60vh, 460px);
	overflow-y: auto;
}
.fresh-pal-item a {
	display: flex;
	align-items: baseline;
	justify-content: space-between;
	gap: 16px;
	padding: 9px 12px;
	border-radius: 8px;
	color: var(--f-text) !important;
	text-decoration: none !important;
}
.fresh-pal-item.is-active a {
	background: var(--f-accent-soft);
}
.fresh-pal-group {
	color: var(--f-text-3);
	font-size: 12px;
	white-space: nowrap;
}
.fresh-pal-empty {
	padding: 18px 12px;
	color: var(--f-text-3);
	text-align: center;
}

/* sidebar details */
#id-left .blockvmenusearch, #id-left #blockvmenusearch {
	width: auto !important;
	margin: 0 !important;
	border: 0 !important;
	background: transparent !important;
}
.fresh-sub-item.level3 a, .fresh-sub-item.level3 span {
	padding-left: 38px;
	font-size: 12.5px;
}

/* small screens: compact top bar */
@media only screen and (max-width: 900px) {
	.fresh-topbar {
		gap: 2px;
		padding: 0 4px;
	}
	.fresh-topbar > * {
		flex: 0 0 auto;
		width: auto !important;
		margin: 0 !important;
	}
	.fresh-topbar > .fresh-topbar-spacer {
		flex: 1 1 auto;
	}
	.fresh-topbtn, .fresh-burger, .fresh-cmdk {
		min-width: 40px;
		height: 40px;
		padding: 0 8px;
	}
	header#id-top .login_block_other, header#id-top div.login_block .atoploginusername {
		display: none !important;
	}
	header#id-top div.login_block {
		flex: 0 0 auto;
	}
	div.titre, .titre {
		font-size: 18px;
	}
}

/* phones: list rows become small cards (name first, other values below) */
@media only screen and (max-width: 600px) {
	div.liste_titre_bydiv, table.liste tr.liste_titre_filter, table.liste tr.liste_titre {
		display: none !important;
	}
	div.div-table-responsive {
		overflow: visible;
	}
	table.liste, table.liste > tbody {
		display: block;
		width: 100% !important;
	}
	table.liste tr.oddeven, table.liste tr.liste_total {
		display: flex;
		flex-wrap: wrap;
		align-items: baseline;
		gap: 2px 12px;
		padding: 12px 14px;
		border-bottom: 1px solid var(--f-border);
	}
	table.liste tr.oddeven:last-of-type {
		border-bottom: 0;
	}
	table.liste tr.oddeven > td, table.liste tr.liste_total > td {
		display: block;
		width: auto !important;
		max-width: 100% !important;
		min-width: 0 !important;
		padding: 0 !important;
		border: 0 !important;
		white-space: normal;
		color: var(--f-text-2);
		font-size: 13px;
		text-align: left !important;
	}
	table.liste tr.oddeven > td:empty, table.liste tr.oddeven > td:has(> input[type=checkbox]) {
		display: none !important;
	}
	table.liste tr.oddeven > td:has(> input[type=checkbox]) + td, table.liste tr.oddeven > td:first-child:not(:has(> input[type=checkbox])) {
		flex: 1 0 100%;
		color: var(--f-text);
		font-size: 15px;
		font-weight: 600;
	}
}

/* login page */
body.bodylogin.fresh-login {
	display: grid;
	grid-template-columns: minmax(320px, 44%) 1fr;
	min-height: 100vh;
	margin: 0;
	background: var(--f-bg) !important;
	background-image: none !important;
}
.fresh-login-aside {
	position: relative;
	display: flex;
	flex-direction: column;
	justify-content: space-between;
	padding: 48px 56px;
	overflow: hidden;
	color: #ffffff;
	background:
		radial-gradient(1200px 600px at -10% -20%, color-mix(in srgb, var(--f-accent) 55%, #ffffff) 0%, transparent 55%),
		radial-gradient(900px 500px at 120% 120%, color-mix(in srgb, var(--f-accent) 60%, #000000) 0%, transparent 60%),
		linear-gradient(160deg, color-mix(in srgb, var(--f-accent) 92%, #000000), color-mix(in srgb, var(--f-accent) 55%, #0b1020));
}
.fresh-login-aside::after {
	content: "";
	position: absolute;
	inset: 0;
	background-image: radial-gradient(rgba(255, 255, 255, .14) 1px, transparent 1px);
	background-size: 22px 22px;
	mask-image: linear-gradient(180deg, rgba(0, 0, 0, .9), transparent 75%);
	pointer-events: none;
}
.fresh-login-aside.has-image {
	background-size: cover;
	background-position: center;
}
/* photo: darken top and bottom so name and claim stay readable, no dot pattern */
.fresh-login-aside.has-image::after {
	background-image: linear-gradient(180deg, rgba(8, 12, 20, .55) 0%, rgba(8, 12, 20, .05) 40%, rgba(8, 12, 20, .15) 60%, rgba(8, 12, 20, .7) 100%);
	background-size: auto;
	mask-image: none;
}
.fresh-login-aside > * {
	position: relative;
	z-index: 1;
}
.fresh-login-brand {
	display: flex;
	align-items: center;
	gap: 12px;
	font-size: 17px;
	font-weight: 650;
	z-index: 1;
}
.fresh-login-logo {
	display: inline-grid;
	place-items: center;
	padding: 8px 12px;
	border-radius: 10px;
	background: #ffffff;
}
.fresh-login-logo img {
	max-height: 34px;
	max-width: 150px;
}
.fresh-login-aside .fresh-brand-mark {
	background: rgba(255, 255, 255, .18);
	color: #ffffff;
	width: 38px;
	height: 38px;
	border-radius: 10px;
	font-size: 18px;
}
.fresh-login-claim {
	max-width: 440px;
	margin: 0;
	font-size: clamp(28px, 3.2vw, 42px);
	line-height: 1.15;
	font-weight: 700;
	letter-spacing: -0.02em;
	z-index: 1;
}
.fresh-login-foot {
	font-size: 13px;
	opacity: .75;
	z-index: 1;
}
body.fresh-login div.login_center {
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 100vh;
	padding: 32px 20px;
	background: transparent !important;
	background-image: none !important;
	box-sizing: border-box;
}
body.fresh-login div.login_vertical_align {
	width: 100%;
	max-width: 400px;
	padding: 0;
}
body.fresh-login .login_table_title {
	display: none !important;
}
body.fresh-login div.login_table {
	width: 100% !important;
	margin: 0 !important;
	padding: 36px 32px 28px !important;
	background: var(--f-surface) !important;
	border: 1px solid var(--f-border) !important;
	border-radius: 16px !important;
	box-shadow: var(--f-shadow-lg) !important;
	box-sizing: border-box;
}
body.fresh-login #login_line1, body.fresh-login #login_left, body.fresh-login #login_right {
	display: block !important;
	float: none !important;
	width: 100% !important;
	min-width: 0 !important;
	text-align: left;
}
body.fresh-login #login_left {
	margin-bottom: 24px;
	text-align: left;
}
body.fresh-login #img_logo {
	max-height: 44px;
	max-width: 180px;
}
body.fresh-login .trinputlogin {
	display: flex;
	align-items: center;
	margin: 0 0 12px !important;
}
body.fresh-login .trinputlogin .tdinputlogin, body.fresh-login .tdinputlogin {
	width: 100%;
	display: flex;
	align-items: center;
	gap: 0;
}
body.fresh-login .tdinputlogin .fa, body.fresh-login .tdinputlogin .fas, body.fresh-login .tdinputlogin span.fa-user, body.fresh-login .tdinputlogin span.fa-key {
	position: absolute;
	margin-left: 13px;
	color: var(--f-text-3);
	z-index: 1;
}
body.fresh-login input#username, body.fresh-login input#password, body.fresh-login input#securitycode {
	width: 100% !important;
	max-width: none !important;
	height: 44px;
	padding-left: 38px !important;
	font-size: 15px;
	border-radius: 10px !important;
	background: var(--f-surface-2) !important;
}
body.fresh-login #login-submit-wrapper {
	margin-top: 8px;
}
body.fresh-login input.butActionLogin, body.fresh-login .butActionLogin {
	width: 100% !important;
	height: 44px;
	margin: 0 !important;
	font-size: 15px !important;
	font-weight: 600 !important;
	border-radius: 10px !important;
	letter-spacing: 0;
}
body.fresh-login #login_line2 {
	margin-top: 4px;
}
body.fresh-login #login_line2 a, body.fresh-login .loginbuttonexternal a {
	color: var(--f-text-3) !important;
	font-size: 13px;
}
body.fresh-login div.login_main_home {
	max-width: 400px !important;
	margin: 16px auto 0;
	border-radius: var(--f-radius);
	background: var(--f-surface);
	border: 1px solid var(--f-border);
	color: var(--f-text-2);
}
@media only screen and (max-width: 860px) {
	body.bodylogin.fresh-login {
		grid-template-columns: 1fr;
		grid-template-rows: auto 1fr;
	}
	.fresh-login-aside {
		padding: 22px 22px 26px;
		gap: 14px;
	}
	.fresh-login-claim {
		font-size: 24px;
	}
	.fresh-login-foot {
		display: none;
	}
	body.fresh-login div.login_center {
		min-height: 0;
		align-items: flex-start;
		padding-top: 24px;
	}
}
body.fresh-login .fresh-login-hello h1 {
	margin: 0 0 4px;
	color: var(--f-text);
	font-size: 24px;
	font-weight: 700;
	letter-spacing: -0.01em;
}
body.fresh-login .fresh-login-hello p {
	margin: 0 0 22px;
	color: var(--f-text-3);
}
body.fresh-login #img_logo[src*="dolibarr_logo"], body.fresh-login #login_left:has(#img_logo[src*="dolibarr_logo"]) {
	display: none !important;
}
body.fresh-login #login_line1, body.fresh-login #login_right, body.fresh-login #login_left, body.fresh-login .trinputlogin, body.fresh-login .tdinputlogin {
	margin-left: 0 !important;
	margin-right: 0 !important;
	padding-left: 0 !important;
	padding-right: 0 !important;
}
body.fresh-login #login_line2, body.fresh-login #login_line2 br {
	line-height: 1;
}
body.fresh-login #login_line2 {
	padding: 0 !important;
}
body.fresh-login #login-submit-wrapper {
	margin-top: 4px !important;
	padding: 0 !important;
}
body.fresh-login #login_right > div:empty, body.fresh-login #login_line2 > br {
	display: none;
}

/* dashboard tiles: icon and content always the same height */
.info-box, div.info-box.info-box-sm {
	display: flex !important;
	align-items: stretch;
	overflow: hidden;
	min-height: 0 !important;
}
.info-box .info-box-icon, .info-box-sm .info-box-icon {
	float: none !important;
	flex: 0 0 72px;
	height: auto !important;
	min-height: 84px;
	display: flex !important;
	align-items: center;
	justify-content: center;
	line-height: normal !important;
	border-radius: 0 !important;
}
.info-box .info-box-content, .info-box-sm .info-box-content {
	flex: 1 1 auto;
	min-width: 0;
	height: auto !important;
	margin-left: 0 !important;
	padding: 10px 14px !important;
	background: transparent !important;
	box-shadow: none !important;
	border: 0 !important;
}

/* sidebar search on sidebar colours (dark sidebars of some looks) */
.fresh-search .select2-container--default .select2-selection--single, .fresh-search input, .fresh-search select {
	background-color: var(--f-side-input) !important;
	border-color: var(--f-side-border) !important;
	color: var(--f-side-strong) !important;
}
.fresh-search .select2-selection__placeholder, .fresh-search .select2-selection__rendered {
	color: var(--f-side-muted) !important;
}
