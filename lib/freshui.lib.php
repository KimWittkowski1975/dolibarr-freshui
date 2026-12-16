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
 * \file    freshui/lib/freshui.lib.php
 * \ingroup freshui
 * \brief   Install/uninstall of the theme stub and shared helpers
 *
 * Why a copy in htdocs/theme/fresh: about 20 core files include
 * DOL_DOCUMENT_ROOT.'/theme/<theme>/theme_vars.inc.php' directly, without looking into module dirs.
 * The copy only contains small stub files plus the image/editor resources of the installed eldy;
 * the stubs load the real CSS and variables from the module, so a module update needs no new copy.
 */

/** Name of the theme */
define('FRESHUI_THEME', 'fresh');
/** Start page "Heute" as value of MAIN_LANDING_PAGE */
define('FRESHUI_HOME', '/freshui/home.php');
/** Maximum size of the login image in KB */
define('FRESHUI_LOGIN_IMAGE_MAXKB', 5120);
/** Name of the menu manager file */
define('FRESHUI_MENU', 'fresh_menu.php');

/**
 * Target directory of the theme copy
 *
 * @return string
 */
function freshuiThemeDir()
{
	return DOL_DOCUMENT_ROOT.'/theme/'.FRESHUI_THEME;
}

/**
 * Version of the module source of the stub (written into the marker file)
 *
 * @return string
 */
function freshuiStubVersion()
{
	$f = dol_buildpath('/freshui/themestub/VERSION', 0);
	return is_readable($f) ? trim((string) file_get_contents($f)) : '';
}

/**
 * State of the theme copy
 *
 * @return array{installed:bool, ours:bool, version:string, current:bool, writable:bool}
 */
function freshuiThemeStatus()
{
	$dir = freshuiThemeDir();
	$marker = $dir.'/.freshui';
	$installed = is_dir($dir);
	$ours = $installed && is_readable($marker);
	$version = $ours ? trim((string) file_get_contents($marker)) : '';

	return array(
		'installed' => $installed,
		'ours' => $ours,
		'version' => $version,
		'current' => $ours && $version === freshuiStubVersion(),
		'writable' => is_writable(DOL_DOCUMENT_ROOT.'/theme') && (!$installed || is_writable($dir)),
	);
}

/**
 * Copy the theme stub to htdocs/theme/fresh: first the resources of the installed eldy, then the stub files.
 *
 * @param  DoliDB $db Database handler
 * @return string     '' if OK, else a translated error message
 */
function freshuiInstallTheme($db)
{
	global $langs;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

	$status = freshuiThemeStatus();
	$dir = freshuiThemeDir();
	if ($status['installed'] && !$status['ours']) {
		// a folder theme/fresh that we did not create: never overwrite it
		return $langs->trans('FreshuiErrorForeignThemeDir', $dir);
	}
	if (!$status['writable']) {
		return $langs->trans('FreshuiErrorThemeDirNotWritable', DOL_DOCUMENT_ROOT.'/theme');
	}
	if ($status['ours']) {
		dol_delete_dir_recursive($dir);
	}

	$eldy = DOL_DOCUMENT_ROOT.'/theme/eldy';
	foreach (array('img', 'ckeditor', 'tinymce', 'tpl') as $sub) {
		if (is_dir($eldy.'/'.$sub) && dolCopyDir($eldy.'/'.$sub, $dir.'/'.$sub, '0', 1) < 0) {
			return $langs->trans('FreshuiErrorCopy', $eldy.'/'.$sub);
		}
	}
	$src = dol_buildpath('/freshui/themestub', 0);
	if (dolCopyDir($src, $dir, '0', 1) < 0) {
		return $langs->trans('FreshuiErrorCopy', $src);
	}
	file_put_contents($dir.'/.freshui', freshuiStubVersion());
	// the web server serves images / css of the theme directly: files must be readable for it, whatever MAIN_UMASK is
	// (e.g. 0660 on Plesk hosting gave 403 for the date picker icon)
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
		@chmod($f->getPathname(), $f->isDir() ? 0755 : 0644);
	}
	@chmod($dir, 0755);
	dol_syslog('freshui: theme stub installed in '.$dir, LOG_INFO);

	return '';
}

/**
 * Self-healing theme copy: when the theme fresh is in use and htdocs/theme/fresh is missing (e.g. after moving the
 * database to another server) or older than the module (after a module update), copy it again.
 * Runs once per request, costs one small file read when everything is fine; a lock avoids parallel copies.
 *
 * @param  DoliDB $db Database handler
 * @return void
 */
function freshuiEnsureTheme($db)
{
	static $done = false;
	if ($done) {
		return;
	}
	$done = true;
	$status = freshuiThemeStatus();
	if ($status['current'] || ($status['installed'] && !$status['ours']) || !$status['writable']) {
		return;
	}
	$lockdir = DOL_DATA_ROOT.'/freshui';
	if (!is_dir($lockdir)) {
		@mkdir($lockdir, 0775, true);
	}
	$fp = @fopen($lockdir.'/theme.lock', 'c');
	if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
		return; // another request is copying right now
	}
	$err = freshuiInstallTheme($db);
	if ($err === '') {
		dol_syslog('freshui: theme copy was missing or outdated, installed again', LOG_NOTICE);
	} else {
		dol_syslog('freshui: theme copy missing, automatic install failed: '.$err, LOG_ERR);
	}
	flock($fp, LOCK_UN);
	fclose($fp);
}

/**
 * Remove htdocs/theme/fresh, but only when it carries our marker file
 *
 * @return void
 */
function freshuiUninstallTheme()
{
	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

	$status = freshuiThemeStatus();
	if ($status['ours']) {
		dol_delete_dir_recursive(freshuiThemeDir());
		dol_syslog('freshui: theme stub removed', LOG_INFO);
	}
}

/**
 * Point global settings and user preferences that use fresh back to eldy (on deactivation)
 *
 * @param  DoliDB $db Database handler
 * @return void
 */
function freshuiResetToClassic($db)
{
	$prefix = $db->prefix();
	$db->query("UPDATE ".$prefix."const SET value = 'eldy' WHERE name = 'MAIN_THEME' AND value = '".$db->escape(FRESHUI_THEME)."'");
	$db->query("UPDATE ".$prefix."const SET value = 'eldy_menu.php' WHERE name IN ('MAIN_MENU_STANDARD', 'MAIN_MENU_SMARTPHONE', 'MAIN_MENUFRONT_STANDARD', 'MAIN_MENUFRONT_SMARTPHONE') AND value = '".$db->escape(FRESHUI_MENU)."'");
	// users who picked fresh fall back to the global default; users who picked "classic" keep their choice
	$db->query("DELETE FROM ".$prefix."user_param WHERE param = 'MAIN_THEME' AND value = '".$db->escape(FRESHUI_THEME)."'");
	// the start page "Heute" is part of this module: point landing pages back to the core start page
	$db->query("DELETE FROM ".$prefix."const WHERE name = 'MAIN_LANDING_PAGE' AND value = '".$db->escape(FRESHUI_HOME)."'");
	$db->query("DELETE FROM ".$prefix."user_param WHERE param = 'MAIN_LANDING_PAGE' AND value = '".$db->escape(FRESHUI_HOME)."'");
	freshuiBumpCssRevision($db);
}

/**
 * Change the revision parameter of the stylesheet URL so browsers load the new CSS at once
 *
 * @param  DoliDB $db Database handler
 * @return void
 */
function freshuiBumpCssRevision($db)
{
	global $conf;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
	dolibarr_set_const($db, 'MAIN_IHM_PARAMS_REV', getDolGlobalInt('MAIN_IHM_PARAMS_REV') + 1, 'chaine', 0, '', $conf->entity);
}

/**
 * Is the fresh look active for the current page (theme fresh)?
 *
 * @return bool
 */
function freshuiIsActive()
{
	global $conf;

	return isset($conf->theme) && $conf->theme === FRESHUI_THEME;
}

/**
 * Tabs of the setup page
 *
 * @return array<int, array<int, string>>
 */
function freshuiAdminPrepareHead()
{
	global $langs;

	$h = 0;
	$head = array();
	$head[$h][0] = dol_buildpath('/freshui/admin/setup.php', 1);
	$head[$h][1] = $langs->trans('Settings');
	$head[$h][2] = 'settings';
	$h++;

	return $head;
}

/**
 * Available looks (theme/looks/<name>.php), sorted by their 'order'
 *
 * @return array<string, array{order:int, light:array<string,string>, dark:array<string,string>}>
 */
function freshuiLooks()
{
	static $looks = null;
	if ($looks !== null) {
		return $looks;
	}
	$looks = array();
	$dir = dol_buildpath('/freshui/theme/looks', 0);
	foreach ((array) glob($dir.'/*.php') as $file) {
		$name = basename((string) $file, '.php');
		if (!preg_match('/^[a-z0-9]+$/', $name)) {
			continue;
		}
		$data = include $file;
		if (is_array($data) && isset($data['light']) && isset($data['dark'])) {
			$data['order'] = (int) ($data['order'] ?? 99);
			$looks[$name] = $data;
		}
	}
	uasort($looks, function ($a, $b) {
		return $a['order'] <=> $b['order'];
	});

	return $looks;
}

/**
 * Look of the current user: user param FRESHUI_LOOK, else the global default, else "standard"
 *
 * @return string
 */
function freshuiCurrentLook()
{
	$look = getDolUserString('FRESHUI_LOOK', getDolGlobalString('FRESHUI_LOOK', 'standard'));
	return array_key_exists($look, freshuiLooks()) ? $look : 'standard';
}

/**
 * Colours a user can mark a menu entry with (code => CSS colour)
 *
 * @return array<string,string>
 */
function freshuiMarkColors()
{
	return array(
		'red' => '#e5484d',
		'orange' => '#f76b15',
		'yellow' => '#e2b300',
		'green' => '#30a46c',
		'blue' => '#0090ff',
		'purple' => '#8e4ec6',
	);
}

/**
 * CSS colour of a mark: a preset code (see freshuiMarkColors) or an own colour of the user as #rrggbb
 *
 * @param  string $color Colour code or #rrggbb
 * @return string        CSS colour, '' when invalid
 */
function freshuiMarkCss($color)
{
	$colors = freshuiMarkColors();
	if (isset($colors[$color])) {
		return $colors[$color];
	}
	return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : '';
}

/**
 * Stable key of a menu URL: path plus query without the navigation parameters mainmenu/leftmenu/idmenu
 *
 * @param  string $url Menu URL (absolute path, may contain &amp;)
 * @return string      12 hex characters
 */
function freshuiMenuMarkKey($url)
{
	$url = html_entity_decode((string) $url, ENT_QUOTES);
	$path = (string) parse_url($url, PHP_URL_PATH);
	$query = array();
	parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
	unset($query['mainmenu'], $query['leftmenu'], $query['idmenu']);
	ksort($query);
	return substr(md5($path.'?'.http_build_query($query)), 0, 12);
}

/**
 * Marked menu entries of the current user (user param FRESHUI_MENUMARKS, JSON)
 *
 * @return array<string,array{c:string,m:string}> key => colour code and main menu
 */
function freshuiMenuMarks()
{
	$data = json_decode(getDolUserString('FRESHUI_MENUMARKS'), true);
	if (!is_array($data)) {
		return array();
	}
	$marks = array();
	foreach ($data as $key => $mark) {
		if (preg_match('/^[a-f0-9]{12}$/', (string) $key) && is_array($mark) && freshuiMarkCss((string) ($mark['c'] ?? '')) !== '') {
			$marks[$key] = array('c' => (string) $mark['c'], 'm' => (string) ($mark['m'] ?? ''));
		}
	}
	return $marks;
}

/**
 * Folder of the login image: the company logo folder, which Dolibarr serves without login (viewimage.php modulepart=mycompany, file=logos/...)
 *
 * @return string
 */
function freshuiLoginImageDir()
{
	global $conf;

	return $conf->mycompany->dir_output.'/logos';
}

/**
 * Public URL of the login image, '' if none is set or the file is missing
 *
 * @return string
 */
function freshuiLoginImageUrl()
{
	$file = getDolGlobalString('FRESHUI_LOGIN_IMAGE');
	if ($file === '' || !preg_match('/^freshui_login_\d+\.(jpg|png|webp)$/', $file) || !is_readable(freshuiLoginImageDir().'/'.$file)) {
		return '';
	}

	return DOL_URL_ROOT.'/viewimage.php?modulepart=mycompany&file='.urlencode('logos/'.$file);
}

/**
 * Store an uploaded login image (JPG, PNG or WebP, checked by content) and replace the previous one
 *
 * @param  array<string,mixed> $upload Entry of $_FILES
 * @return string                      '' if OK, else a translated error message
 */
function freshuiStoreLoginImage($upload)
{
	global $conf, $db, $langs;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
	require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

	if (!empty($upload['error']) || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
		return $langs->trans('ErrorFileNotUploaded');
	}
	if ($upload['size'] > FRESHUI_LOGIN_IMAGE_MAXKB * 1024) {
		return $langs->trans('ErrorFileSizeTooLarge');
	}
	// trust the content, not the name or the browser's mime type
	$info = @getimagesize($upload['tmp_name']);
	$types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp');
	if (!is_array($info) || !isset($types[$info[2]])) {
		return $langs->trans('FreshuiLoginImageBadType');
	}

	$dir = freshuiLoginImageDir();
	if (dol_mkdir($dir) < 0) {
		return $langs->trans('ErrorCanNotCreateDir', $dir);
	}
	$name = 'freshui_login_'.dol_now().'.'.$types[$info[2]];
	$res = dol_move_uploaded_file($upload['tmp_name'], $dir.'/'.$name, 1, 0, $upload['error']);
	if ($res !== 1 && $res !== true) {
		return is_string($res) ? $langs->trans($res) : $langs->trans('ErrorFileNotUploaded');
	}

	freshuiRemoveLoginImage();
	dolibarr_set_const($db, 'FRESHUI_LOGIN_IMAGE', $name, 'chaine', 0, '', $conf->entity);

	return '';
}

/**
 * Remove the current login image (only files named by this module) and clear the setting
 *
 * @return void
 */
function freshuiRemoveLoginImage()
{
	global $conf, $db;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
	require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

	$file = getDolGlobalString('FRESHUI_LOGIN_IMAGE');
	if (preg_match('/^freshui_login_\d+\.(jpg|png|webp)$/', $file)) {
		dol_delete_file(freshuiLoginImageDir().'/'.$file, 0, 0, 0, null, false, 0);
	}
	dolibarr_set_const($db, 'FRESHUI_LOGIN_IMAGE', '', 'chaine', 0, '', $conf->entity);
}

/**
 * Is the start page "Heute" the landing page of the current user (own setting or global default)?
 *
 * @return bool
 */
function freshuiHomeIsStart()
{
	return getDolUserString('MAIN_LANDING_PAGE', getDolGlobalString('MAIN_LANDING_PAGE')) === FRESHUI_HOME;
}

/**
 * Short date relative to today: "heute 14:05", "gestern 09:12", else the date
 *
 * @param  int $date       Timestamp
 * @param  int $todayStart Timestamp of today 00:00 (user time zone)
 * @return string
 */
function freshuiRelativeDay($date, $todayStart)
{
	global $langs;

	if ($date >= $todayStart && $date < $todayStart + 86400) {
		return $langs->trans('FreshuiTodayAt', dol_print_date($date, 'hour', 'tzuserrel'));
	}
	if ($date >= $todayStart - 86400 && $date < $todayStart) {
		return $langs->trans('FreshuiYesterdayAt', dol_print_date($date, 'hour', 'tzuserrel'));
	}
	return dol_print_date($date, 'day', 'tzuserrel');
}

