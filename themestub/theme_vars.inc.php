<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * Theme "fresh" - variables stub, copied to htdocs/theme/fresh by the module freshui.
 * Core pages include this file directly (badge and graph colours). eldy values first, freshui overrides after.
 */
include __DIR__.'/../eldy/theme_vars.inc.php';

if (function_exists('dol_buildpath')) {
	$freshuiVarsFile = dol_buildpath('/freshui/theme/theme_vars.inc.php', 0);
	if (is_readable($freshuiVarsFile)) {
		include $freshuiVarsFile;
	}
}
