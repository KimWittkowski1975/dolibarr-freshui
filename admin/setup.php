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
 * \file    freshui/admin/setup.php
 * \ingroup freshui
 * \brief   Setup of Fresh UI: theme files, activation for everybody, branding
 */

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
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/freshui/lib/freshui.lib.php');

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array('admin', 'freshui@freshui'));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

/*
 * Actions
 */
if ($action === 'reinstall') {
	$err = freshuiInstallTheme($db);
	if ($err === '') {
		freshuiBumpCssRevision($db);
		setEventMessages($langs->trans('FreshuiReinstalled'), null, 'mesgs');
	} else {
		setEventMessages($err, null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

if ($action === 'activateall') {
	if (!freshuiThemeStatus()['ours']) {
		$err = freshuiInstallTheme($db);
		if ($err !== '') {
			setEventMessages($err, null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		}
	}
	dolibarr_set_const($db, 'MAIN_THEME', FRESHUI_THEME, 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'MAIN_MENU_STANDARD', FRESHUI_MENU, 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'MAIN_MENU_SMARTPHONE', FRESHUI_MENU, 'chaine', 0, '', $conf->entity);
	freshuiBumpCssRevision($db);
	setEventMessages($langs->trans('FreshuiActivateForAllDone'), null, 'mesgs');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

if ($action === 'hometoday' || $action === 'homeclassic') {
	$current = getDolGlobalString('MAIN_LANDING_PAGE');
	if ($action === 'hometoday') {
		dolibarr_set_const($db, 'MAIN_LANDING_PAGE', FRESHUI_HOME, 'chaine', 0, '', $conf->entity);
	} elseif ($current === FRESHUI_HOME) {
		dolibarr_del_const($db, 'MAIN_LANDING_PAGE', $conf->entity);
	}
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	header('Location: '.$_SERVER['PHP_SELF'].'#hometoday');
	exit;
}

if ($action === 'deactivateall') {
	freshuiResetToClassic($db);
	setEventMessages($langs->trans('FreshuiDeactivateForAllDone'), null, 'mesgs');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

if ($action === 'uploadloginimage' && !empty($_FILES['loginimage']['name'])) {
	$err = freshuiStoreLoginImage($_FILES['loginimage']);
	if ($err === '') {
		setEventMessages($langs->trans('FreshuiLoginImageSaved'), null, 'mesgs');
	} else {
		setEventMessages($err, null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF'].'#loginimage');
	exit;
}

if ($action === 'removeloginimage') {
	freshuiRemoveLoginImage();
	setEventMessages($langs->trans('FreshuiLoginImageRemoved'), null, 'mesgs');
	header('Location: '.$_SERVER['PHP_SELF'].'#loginimage');
	exit;
}

if ($action === 'save') {
	$accent = strtoupper(GETPOST('FRESHUI_ACCENT', 'alphanohtml'));
	if ($accent !== '' && $accent[0] !== '#') {
		$accent = '#'.$accent;
	}
	if (preg_match('/^#[0-9A-F]{6}$/', $accent)) {
		dolibarr_set_const($db, 'FRESHUI_ACCENT', $accent, 'chaine', 0, '', $conf->entity);
	}
	$mode = GETPOST('FRESHUI_COLORMODE', 'aZ09');
	if (in_array($mode, array('auto', 'light', 'dark'), true)) {
		dolibarr_set_const($db, 'FRESHUI_COLORMODE', $mode, 'chaine', 0, '', $conf->entity);
	}
	$look = GETPOST('FRESHUI_LOOK', 'aZ09');
	if (array_key_exists($look, freshuiLooks())) {
		dolibarr_set_const($db, 'FRESHUI_LOOK', $look, 'chaine', 0, '', $conf->entity);
	}
	$font = GETPOST('FRESHUI_FONT', 'aZ09');
	if (in_array($font, array('inter', 'system'), true)) {
		dolibarr_set_const($db, 'FRESHUI_FONT', $font, 'chaine', 0, '', $conf->entity);
	}
	dolibarr_set_const($db, 'FRESHUI_LOGIN_CLAIM', GETPOST('FRESHUI_LOGIN_CLAIM', 'alphanohtml'), 'chaine', 0, '', $conf->entity);
	freshuiBumpCssRevision($db);
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

/*
 * View
 */
llxHeader('', $langs->trans('FreshuiSetup'), '', '', 0, 0, '', '', '', 'mod-freshui page-admin-setup');
$form = new Form($db);

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('FreshuiSetup'), $linkback, 'fa-paint-brush');
print dol_get_fiche_head(freshuiAdminPrepareHead(), 'settings', '', -1, '');

$status = freshuiThemeStatus();
$dir = freshuiThemeDir();

// Theme files + activation
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">'.$langs->trans('FreshuiActivation').'</td></tr>';

print '<tr class="oddeven"><td class="titlefield">'.$langs->trans('FreshuiThemeStatus').'</td><td>';
if ($status['current']) {
	print img_picto('', 'tick', 'class="pictofixedwidth"').$langs->trans('FreshuiThemeInstalled', $dir, $status['version']);
} elseif ($status['ours']) {
	print img_warning('', 'class="pictofixedwidth"').$langs->trans('FreshuiThemeOutdated', $dir, freshuiStubVersion());
} else {
	print img_error('', 'class="pictofixedwidth"').$langs->trans('FreshuiThemeMissing', $dir);
}
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" class="inline-block marginleftonly">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="reinstall">';
print '<input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('FreshuiReinstall')).'">';
print '</form></td></tr>';

$isDefault = (getDolGlobalString('MAIN_THEME') === FRESHUI_THEME && getDolGlobalString('MAIN_MENU_STANDARD') === FRESHUI_MENU);
print '<tr class="oddeven"><td>'.$langs->trans('FreshuiActivateForAll').'</td><td>';
print '<span class="opacitymedium">'.$langs->trans('FreshuiStatusDefault', getDolGlobalString('MAIN_THEME', 'eldy'), getDolGlobalString('MAIN_MENU_STANDARD', 'eldy_menu.php')).'</span><br>';
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" class="inline-block margintoponly">';
print '<input type="hidden" name="token" value="'.newToken().'">';
if ($isDefault) {
	print '<input type="hidden" name="action" value="deactivateall"><input type="submit" class="button button-cancel" value="'.dol_escape_htmltag($langs->trans('FreshuiDeactivateForAll')).'">';
} else {
	print '<input type="hidden" name="action" value="activateall"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('FreshuiActivateForAll')).'">';
}
print '</form><div class="opacitymedium small margintoponly">'.$langs->trans('FreshuiActivateForAllHelp').'</div></td></tr>';

// start page "Heute"
$landing = getDolGlobalString('MAIN_LANDING_PAGE');
print '<tr class="oddeven" id="hometoday"><td>'.$langs->trans('FreshuiHomeSetting').'</td><td>';
print '<a href="'.dol_buildpath(FRESHUI_HOME, 1).'">'.$langs->trans('FreshuiHomePreview').'</a><br>';
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" class="inline-block margintoponly">';
print '<input type="hidden" name="token" value="'.newToken().'">';
if ($landing === FRESHUI_HOME) {
	print '<input type="hidden" name="action" value="homeclassic"><input type="submit" class="button button-cancel" value="'.dol_escape_htmltag($langs->trans('FreshuiHomeOff')).'">';
} else {
	print '<input type="hidden" name="action" value="hometoday"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('FreshuiHomeOn')).'">';
}
print '</form><div class="opacitymedium small margintoponly">';
print $landing !== '' && $landing !== FRESHUI_HOME ? $langs->trans('FreshuiHomeOtherLanding', dol_escape_htmltag($landing)).' ' : '';
print $langs->trans('FreshuiHomeHelp').'</div></td></tr>';
print '</table></div><br>';

// Branding
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="save">';
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">'.$langs->trans('FreshuiBranding').'</td></tr>';

$looks = array();
foreach (array_keys(freshuiLooks()) as $lookName) {
	$looks[$lookName] = $langs->trans('FreshuiLook_'.$lookName);
}
print '<tr class="oddeven"><td class="titlefield">'.$langs->trans('FreshuiLook').'</td><td>';
print $form->selectarray('FRESHUI_LOOK', $looks, getDolGlobalString('FRESHUI_LOOK', 'standard'), 0, 0, 0, '', 0, 0, 0, '', 'minwidth200');
print ' <span class="opacitymedium small">'.$langs->trans('FreshuiLookHelp').'</span></td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans('FreshuiAccent').'</td><td>';
print '<input type="color" name="FRESHUI_ACCENT" value="'.dol_escape_htmltag(getDolGlobalString('FRESHUI_ACCENT', '#2563EB')).'"> ';
print '<span class="opacitymedium small">'.$langs->trans('FreshuiAccentHelp').'</span></td></tr>';

$modes = array('auto' => $langs->trans('FreshuiColorModeAuto'), 'light' => $langs->trans('FreshuiColorModeLight'), 'dark' => $langs->trans('FreshuiColorModeDark'));
print '<tr class="oddeven"><td>'.$langs->trans('FreshuiColorMode').'</td><td>';
print $form->selectarray('FRESHUI_COLORMODE', $modes, getDolGlobalString('FRESHUI_COLORMODE', 'auto'), 0, 0, 0, '', 0, 0, 0, '', 'minwidth200');
print '</td></tr>';

$fonts = array('inter' => $langs->trans('FreshuiFontInter'), 'system' => $langs->trans('FreshuiFontSystem'));
print '<tr class="oddeven"><td>'.$langs->trans('FreshuiFont').'</td><td>';
print $form->selectarray('FRESHUI_FONT', $fonts, getDolGlobalString('FRESHUI_FONT', 'inter'), 0, 0, 0, '', 0, 0, 0, '', 'minwidth300');
print '</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans('FreshuiLoginClaim').'</td><td>';
print '<input type="text" class="minwidth400" name="FRESHUI_LOGIN_CLAIM" maxlength="120" value="'.dol_escape_htmltag(getDolGlobalString('FRESHUI_LOGIN_CLAIM')).'"> ';
print '<span class="opacitymedium small">'.$langs->trans('FreshuiLoginClaimHelp').'</span></td></tr>';

print '</table></div>';
print '<div class="center margintoponly"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div>';
print '</form>';

// Login image (own form: file upload)
$loginImage = freshuiLoginImageUrl();
print '<br><div class="div-table-responsive-no-min" id="loginimage"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">'.$langs->trans('FreshuiLoginImage').'</td></tr>';
print '<tr class="oddeven"><td class="titlefield">'.$langs->trans('FreshuiPreview').'</td><td>';
if ($loginImage !== '') {
	print '<img src="'.dol_escape_htmltag($loginImage).'" alt="" class="freshui-setup-loginimg" style="max-width: 320px; max-height: 180px; border-radius: 8px; object-fit: cover; vertical-align: middle;">';
	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" class="inline-block marginleftonly">';
	print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="removeloginimage">';
	print '<input type="submit" class="button button-cancel smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('FreshuiLoginImageRemove')).'">';
	print '</form>';
} else {
	print '<span class="opacitymedium">'.$langs->trans('FreshuiLoginImageNone').'</span>';
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('FreshuiLoginImageUpload').'</td><td>';
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" enctype="multipart/form-data">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="uploadloginimage">';
print '<input type="file" name="loginimage" accept="image/jpeg,image/png,image/webp"> ';
print '<input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('FreshuiUploadButton')).'">';
print '<div class="opacitymedium small margintoponly">'.$langs->trans('FreshuiLoginImageHelp', FRESHUI_LOGIN_IMAGE_MAXKB / 1024).'</div>';
print '</form></td></tr>';
print '</table></div>';

print dol_get_fiche_end();
llxFooter();
$db->close();
