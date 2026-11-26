<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * \file    freshui/core/tpl/login.tpl.php
 * \ingroup freshui
 * \brief   Login page of the theme fresh. The core template is used unchanged (captcha, 2FA, forgotten password,
 *          messages, hooks); only a brand panel is added and the layout is done in CSS.
 *          Included by dol_loginfunction() in the same scope as the core template.
 */

if (!defined('DOL_VERSION')) {
	exit(1);
}

$freshuiCoreTpl = DOL_DOCUMENT_ROOT.'/core/tpl/login.tpl.php';
if (!isset($conf->theme) || $conf->theme !== 'fresh') {
	include $freshuiCoreTpl;
	return;
}

// nobody is logged in yet, so the menu manager has not checked the theme copy: do it here (the browser asks for the
// stylesheet only after this page has been sent)
dol_include_once('/freshui/lib/freshui.lib.php');
freshuiEnsureTheme($db);

ob_start();
include $freshuiCoreTpl;
$freshuiHtml = (string) ob_get_clean();

$langs->load('freshui@freshui');
$freshuiClaim = getDolGlobalString('FRESHUI_LOGIN_CLAIM');
if ($freshuiClaim === '') {
	$freshuiClaim = $langs->transnoentitiesnoconv('FreshuiLoginDefaultClaim');
}
$freshuiName = (string) $mysoc->name;
$freshuiLogo = '';
if (!empty($mysoc->logo) && is_readable($conf->mycompany->dir_output.'/logos/'.$mysoc->logo)) {
	$freshuiLogo = DOL_URL_ROOT.'/viewimage.php?modulepart=mycompany&amp;file='.urlencode('logos/'.$mysoc->logo);
}

dol_include_once('/freshui/lib/freshui.lib.php');
$freshuiImage = freshuiLoginImageUrl();
if ($freshuiImage !== '') {
	$freshuiAside = '<aside class="fresh-login-aside has-image" style="background-image: url(\''.dol_escape_htmltag($freshuiImage).'\')">';
} else {
	$freshuiAside = '<aside class="fresh-login-aside">';
}
$freshuiAside .= '<div class="fresh-login-brand">';
if ($freshuiLogo) {
	$freshuiAside .= '<span class="fresh-login-logo"><img src="'.$freshuiLogo.'" alt=""></span>';
} else {
	$freshuiAside .= '<span class="fresh-brand-mark">'.dol_escape_htmltag(dol_strtoupper(dol_substr($freshuiName, 0, 1))).'</span>';
}
$freshuiAside .= '<span class="fresh-login-name">'.dol_escape_htmltag($freshuiName).'</span></div>';
$freshuiAside .= '<p class="fresh-login-claim">'.dol_escape_htmltag($freshuiClaim).'</p>';
$freshuiAside .= '<div class="fresh-login-foot">'.dol_escape_htmltag($freshuiName).' · '.dol_print_date(dol_now(), '%Y').'</div>';
$freshuiAside .= '</aside>';

// greeting above the fields; the Dolibarr default logo in the card is hidden by CSS (a company logo stays)
$freshuiHello = '<div class="fresh-login-hello"><h1>'.dol_escape_htmltag($langs->transnoentitiesnoconv('FreshuiLoginTitle')).'</h1>';
$freshuiHello .= '<p>'.dol_escape_htmltag($langs->transnoentitiesnoconv('FreshuiLoginSubtitle')).'</p></div>';
$freshuiHtml = preg_replace('/<div id="login_line1">/', str_replace('$', '\$', $freshuiHello).'<div id="login_line1">', $freshuiHtml, 1);
$freshuiHtml = preg_replace('/<body class="body bodylogin"/', '<body class="body bodylogin fresh-login"', $freshuiHtml, 1);
$freshuiHtml = preg_replace('/(<body[^>]*>)/', '$1'.str_replace('$', '\$', $freshuiAside), $freshuiHtml, 1);
print $freshuiHtml;
