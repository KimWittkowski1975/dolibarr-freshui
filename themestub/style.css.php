<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * Theme "fresh" - stylesheet stub, copied to htdocs/theme/fresh by the module freshui.
 * 1. The installed eldy stylesheet is output first (it boots main.inc.php, prints eldy and closes the database).
 * 2. The freshui layer from the module follows; it reads its settings from $conf, which is still loaded.
 * If the module folder is missing, the theme simply looks like eldy.
 */
require __DIR__.'/../eldy/style.css.php';

if (function_exists('dol_buildpath')) {
	$freshuiCss = dol_buildpath('/freshui/theme/fresh.css.php', 0);
	if (is_readable($freshuiCss)) {
		include $freshuiCss;
	}
}
