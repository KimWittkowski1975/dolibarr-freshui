<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * \file    freshui/ajax/prefs.php
 * \ingroup freshui
 * \brief   Per-user switches: classic/fresh look (user param MAIN_THEME) and colour mode (user param FRESHUI_COLORMODE).
 *          Called as link (redirect to backtopage) or by fetch (answers JSON). Needs a valid CSRF token.
 */

if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}

// Lexical path first: works when the module folder is a symlink into another instance
$res = 0;
$freshuiMain = dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), 4).'/main.inc.php';
if (is_file($freshuiMain)) {
	$res = @include $freshuiMain;
}
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/freshui/lib/freshui.lib.php');

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var User $user
 */

if (!isModEnabled('freshui') || empty($user->id)) {
	accessforbidden();
}

// main.inc.php already removed 'action' when the token was wrong; an absent token is refused too
$action = GETPOST('action', 'aZ09');
$value = GETPOST('value', 'aZ09');
$backtopage = GETPOST('backtopage', 'localurl');
$isFetch = (GETPOST('format', 'aZ09') === 'json');
if (GETPOST('token', 'alpha') === '') {
	$action = '';
}

$result = array('ok' => false);
if ($action === 'theme' && in_array($value, array('fresh', 'eldy'), true)) {
	if ($value === 'fresh' && !freshuiThemeStatus()['ours']) {
		$result['error'] = 'theme not installed';
	} else {
		$tab = array('MAIN_THEME' => $value);
		$result['ok'] = (dol_set_user_param($db, $conf, $user, $tab) > 0);
	}
} elseif ($action === 'mode' && in_array($value, array('light', 'dark', 'auto', 'toggle'), true)) {
	if ($value === 'toggle') {
		$current = getDolUserString('FRESHUI_COLORMODE', getDolGlobalString('FRESHUI_COLORMODE', 'auto'));
		$value = ($current === 'dark') ? 'light' : 'dark';
	}
	$tab = array('FRESHUI_COLORMODE' => $value);
	$result['ok'] = (dol_set_user_param($db, $conf, $user, $tab) > 0);
	$result['mode'] = $value;
}

if ($action === 'look' && array_key_exists($value, freshuiLooks())) {
	$tab = array('FRESHUI_LOOK' => $value);
	$result['ok'] = (dol_set_user_param($db, $conf, $user, $tab) > 0);
	$result['look'] = $value;
}

// colour mark of a menu entry: value = colour code, own colour as 6 hex digits (without #) or "none" to remove it
if ($action === 'mark') {
	$key = GETPOST('key', 'aZ09');
	$mainmenu = GETPOST('mainmenu', 'aZ09');
	if (preg_match('/^[0-9a-fA-F]{6}$/', $value)) {
		$value = '#'.strtolower($value);
	}
	if (preg_match('/^[a-f0-9]{12}$/', $key) && ($value === 'none' || freshuiMarkCss($value) !== '')) {
		$marks = freshuiMenuMarks();
		unset($marks[$key]);
		if ($value !== 'none') {
			if (count($marks) >= 200) {
				array_shift($marks);	// keep the list small, the oldest mark goes
			}
			$marks[$key] = array('c' => $value, 'm' => $mainmenu);
		}
		$tab = array('FRESHUI_MENUMARKS' => (empty($marks) ? '' : json_encode($marks)));
		$result['ok'] = (dol_set_user_param($db, $conf, $user, $tab) >= 0);
		$result['mark'] = $value;
	}
}

if ($isFetch) {
	top_httphead('application/json');
	print json_encode($result);
	exit;
}
header('Location: '.($backtopage ? $backtopage : DOL_URL_ROOT.'/index.php'));
exit;
