<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * \file    freshui/ajax/menu.php
 * \ingroup freshui
 * \brief   All menu entries the user may open, as JSON for the Ctrl+K palette (read only).
 */

if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}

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
require_once DOL_DOCUMENT_ROOT.'/core/class/menu.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/menubase.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/menus/standard/eldy.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var User $user
 */

if (!isModEnabled('freshui') || empty($user->id)) {
	accessforbidden();
}

$typeUser = empty($user->socid) ? 0 : 1;
$tabMenu = array();
$menuArbo = new Menubase($db, 'eldy');
$menuArbo->menuLoad('', '', $typeUser, 'eldy', $tabMenu);

$top = new Menu();
print_eldy_menu($db, '', $typeUser, $tabMenu, $top, 1, 'jmobile');

$substit = array('__LOGIN__' => $user->login, '__USER_ID__' => $user->id, '__USERID__' => $user->id, '__USER_SUPERVISOR_ID__' => $user->fk_user);
$out = array();
$seen = array();
$add = function ($title, $url, $group) use (&$out, &$seen, $substit) {
	$title = trim(dol_string_nohtmltag((string) $title));
	if ($title === '' || $url === '' || $url === '#') {
		return;
	}
	// eldy writes some menu URLs HTML-encoded ("&amp;"); JSON needs the plain URL
	$url = html_entity_decode(make_substitutions($url, $substit), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	$abs = preg_match('/^(https?:)?\/\//i', $url) ? $url : dol_buildpath($url, 1);
	$key = $group.'|'.$title.'|'.$abs;
	if (isset($seen[$key])) {
		return;
	}
	$seen[$key] = 1;
	$out[] = array('t' => $title, 'g' => $group, 'u' => $abs);
};

foreach ($top->liste as $entry) {
	if ((int) $entry['enabled'] !== 1 || empty($entry['mainmenu']) || $entry['url'] === '#') {
		continue;
	}
	$group = dol_string_nohtmltag((string) $entry['titre']);
	$add($group, (string) $entry['url'], $group);
	$sub = new Menu();
	print_left_eldy_menu($db, array(), array(), $tabMenu, $sub, 1, (string) $entry['mainmenu'], 'all', null, $typeUser);
	$parent = '';
	foreach ($sub->liste as $item) {
		if (empty($item['enabled'])) {
			continue;
		}
		$title = dol_string_nohtmltag((string) $item['titre']);
		if ((int) $item['level'] === 0) {
			$parent = $title;
			$add($title, (string) $item['url'], $group);
		} else {
			$add(($parent !== '' ? $parent.' › ' : '').$title, (string) $item['url'], $group);
		}
	}
}

top_httphead('application/json');
header('Cache-Control: private, max-age=300');
print json_encode($out);
