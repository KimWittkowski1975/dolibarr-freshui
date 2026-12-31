<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * \file    freshui/ajax/search.php
 * \ingroup freshui
 * \brief   Customers, products and documents for the Ctrl+K palette, as JSON (read only).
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
dol_include_once('/freshui/class/freshuisearch.class.php');

/**
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

if (!isModEnabled('freshui') || empty($user->id)) {
	accessforbidden();
}
// a running search must not block other pages of the same session
if (session_status() === PHP_SESSION_ACTIVE) {
	session_write_close();
}
$langs->loadLangs(array('companies', 'products', 'propal', 'orders', 'sendings', 'bills', 'supplier_proposal', 'suppliers'));

$search = new FreshuiSearch($db, $user);
$groups = $search->search(GETPOST('q', 'alphanohtml'));

if ($search->error !== '') {
	http_response_code(500);
}
top_httphead('application/json');
header('Cache-Control: private, no-store');
print json_encode($groups, JSON_INVALID_UTF8_SUBSTITUTE);
$db->close();
