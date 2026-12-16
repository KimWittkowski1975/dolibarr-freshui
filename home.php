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
 * \file    freshui/home.php
 * \ingroup freshui
 * \brief   Start page "Heute": greeting, key figures, next steps, quick create, recently changed, the user's widgets
 */

// Lexical path first: works when the module folder is a symlink into another instance
$res = 0;
$freshuiMain = dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), 3).'/main.inc.php';
if (is_file($freshuiMain)) {
	$res = @include $freshuiMain;
}
if (!$res && file_exists('../main.inc.php')) {
	$res = @include '../main.inc.php';
}
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/infobox.class.php';
dol_include_once('/freshui/class/freshuitoday.class.php');
dol_include_once('/freshui/lib/freshui.lib.php');

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 * @var Societe $mysoc
 */

$langs->loadLangs(array('main', 'freshui@freshui'));

if (!isModEnabled('freshui') || empty($user->id)) {
	accessforbidden();
}
$hookmanager->initHooks(array('freshuihome', 'index'));

// Add a widget from the select box when JavaScript is off (same as index.php, same zone 0 = start page)
if (GETPOST('addbox')) {
	$zone = GETPOSTINT('areacode');
	$boxorder = GETPOST('boxorder', 'aZ09').GETPOST('boxcombo', 'aZ09');
	if (InfoBox::saveboxorder($db, $zone, $boxorder, $user->id) > 0) {
		setEventMessages($langs->trans('BoxAdded'), null);
	}
}

$today = new FreshuiToday($db, $user);
$kpis = $today->kpis();
$steps = $today->steps(8);
$quick = $today->quickLinks();
$recent = $today->recent(6);
// Core widgets expect a global $form (e.g. box_scheduled_jobs::loadBox), index.php creates it the same way
if (!isset($form) || !is_object($form)) {
	$form = new Form($db);
}
$resultboxes = FormOther::getBoxesArea($user, '0');

/*
 * View
 */
llxHeader('', $langs->trans('FreshuiToday'), '', '', 0, 0, '', array('/freshui/css/home.css'), '', 'mod-freshui page-freshui-home');

$hour = (int) dol_print_date(dol_now(), '%H', 'tzuserrel');
$greetKey = $hour < 11 ? 'FreshuiGreetMorning' : ($hour < 18 ? 'FreshuiGreetDay' : 'FreshuiGreetEvening');
$name = $user->firstname !== '' ? $user->firstname : $user->login;

print '<div class="fhome">';

// greeting
print '<header class="fhome-head">';
print '<div><h1 class="fhome-hello">'.dol_escape_htmltag($langs->transnoentitiesnoconv($greetKey, $name)).'</h1>';
print '<p class="fhome-sub">'.dol_escape_htmltag($mysoc->name).'</p></div>';
print '<div class="fhome-date">'.dol_escape_htmltag(dol_print_date(dol_now(), '%A, %d. %B %Y', 'tzuserrel')).'</div>';
print '</header>';

// key figures
if ($kpis) {
	print '<section class="fhome-kpis" aria-label="'.dol_escape_htmltag($langs->trans('FreshuiTodayKeyFigures')).'">';
	foreach ($kpis as $k) {
		$done = ($k['value'] === 0);
		print '<a class="fhome-kpi tone-'.($done ? 'ok' : $k['tone']).'" href="'.dol_escape_htmltag($k['url']).'">';
		print '<span class="fhome-kpi-icon fas '.$k['icon'].'"></span>';
		print '<span class="fhome-kpi-label">'.dol_escape_htmltag($k['label']).'</span>';
		if ($done) {
			print '<span class="fhome-kpi-done"><span class="fas fa-check-circle"></span> '.dol_escape_htmltag($k['empty']).'</span>';
		} else {
			print '<span class="fhome-kpi-value">'.((int) $k['value']).'</span>';
			print '<span class="fhome-kpi-sub">'.dol_escape_htmltag($k['sub']).'</span>';
		}
		print '</a>';
	}
	print '</section>';
}

print '<div class="fhome-grid">';

// next steps
print '<section class="fhome-card fhome-steps">';
print '<h2>'.$langs->trans('FreshuiTodayNextSteps').'</h2>';
if ($steps) {
	print '<ul>';
	foreach ($steps as $s) {
		if ($s['tone'] === 'late') {
			$when = $langs->trans('FreshuiTodayLate');
		} elseif ($s['tone'] === 'today') {
			$when = $s['allday'] ? $langs->trans('Today') : dol_print_date($s['date'], 'hour', 'tzuserrel');
		} else {
			$when = dol_print_date($s['date'], $s['allday'] ? '%a %d.%m.' : '%a %H:%M', 'tzuserrel');
		}
		print '<li class="tone-'.$s['tone'].'"><a href="'.dol_escape_htmltag($s['url']).'">';
		print '<span class="fhome-step-icon fas '.$s['icon'].'"></span>';
		print '<span class="fhome-step-text"><span class="fhome-step-title">'.dol_escape_htmltag($s['title']).'</span>';
		if ($s['meta'] !== '') {
			print '<span class="fhome-step-meta">'.dol_escape_htmltag($s['meta']).'</span>';
		}
		print '</span><span class="fhome-step-when">'.dol_escape_htmltag($when).'</span></a></li>';
	}
	print '</ul>';
} else {
	print '<div class="fhome-empty"><span class="fas fa-mug-hot"></span>'.$langs->trans('FreshuiTodayNothingDue').'</div>';
}
print '</section>';

print '<div class="fhome-side">';
// quick create
if ($quick) {
	print '<section class="fhome-card fhome-quick">';
	print '<h2>'.$langs->trans('FreshuiTodayQuick').'</h2><div class="fhome-quick-grid">';
	foreach ($quick as $q) {
		print '<a href="'.dol_escape_htmltag($q['url']).'"><span class="fas '.$q['icon'].'"></span>'.dol_escape_htmltag($q['label']).'</a>';
	}
	print '</div></section>';
}
// recently changed
if ($recent) {
	print '<section class="fhome-card fhome-recent">';
	print '<h2>'.$langs->trans('FreshuiTodayRecent').'</h2><ul>';
	foreach ($recent as $r) {
		print '<li><a href="'.dol_escape_htmltag($r['url']).'"><span class="fas '.$r['icon'].'"></span>';
		print '<span class="fhome-recent-ref">'.dol_escape_htmltag($r['ref']).'</span>';
		print '<span class="fhome-recent-meta">'.dol_escape_htmltag($r['meta']).'</span>';
		print '<span class="fhome-recent-date">'.dol_escape_htmltag(freshuiRelativeDay($r['date'], $today->todayStart)).'</span></a></li>';
	}
	print '</ul></section>';
}
print '</div>'; // fhome-side
print '</div>'; // fhome-grid

// the user's widgets: core boxes of the start page (zone 0), same order and settings as the classic start page.
// Folded by default so the page keeps its focus; the browser remembers the state (localStorage, per device).
$nbBoxes = is_array($resultboxes['boxactivated'] ?? null) ? count($resultboxes['boxactivated']) : 0;
print '<details class="fhome-widgets" id="fhome-widgets">';
print '<summary><span class="fas fa-th-large"></span><span class="fhome-widgets-title">'.$langs->trans('FreshuiTodayWidgets').'</span>';
print '<span class="fhome-widgets-count">'.$nbBoxes.'</span><span class="fas fa-angle-down fhome-widgets-caret"></span></summary>';
print '<div class="fhome-widgets-add">'.$resultboxes['selectboxlist'].'</div>';
print '<div class="fichecenter fichecenterbis"><div class="twocolumns">';
print '<div class="firstcolumn fichehalfleft boxhalfleft" id="boxhalfleft">'.$resultboxes['boxlista'].'</div>';
print '<div class="secondcolumn fichehalfright boxhalfright" id="boxhalfright">'.$resultboxes['boxlistb'].'</div>';
print '</div></div>';
print '</details>';
print '<script>(function () {
	var d = document.getElementById("fhome-widgets"), k = "freshui.home.widgets";
	try { if (localStorage.getItem(k) === "1") { d.open = true; } } catch (e) {}
	d.addEventListener("toggle", function () { try { localStorage.setItem(k, d.open ? "1" : "0"); } catch (e) {} });
})();</script>';

print '</div>'; // fhome

llxFooter();
$db->close();
