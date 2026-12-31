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
 * \file    freshui/core/menus/standard/fresh_menu.php
 * \ingroup freshui
 * \brief   Menu manager "fresh": sidebar navigation for the theme fresh, plain eldy menu for every other theme.
 *
 * The menu manager is a global setting (MAIN_MENU_STANDARD), the theme is chosen per user. So this manager
 * behaves exactly like eldy_menu.php unless the theme of the current user is "fresh".
 * The menu data always comes from eldy.lib.php (rights, custom module entries, hook menuLeftMenuItems).
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/menu.class.php';

/**
 * Menu manager "fresh"
 */
class MenuManager
{
	/** @var DoliDB */
	public $db;
	/** @var int<0,1> 0 internal user, 1 external user */
	public $type_user;
	/** @var string */
	public $atarget = "";
	/** @var string */
	public $name = "fresh";
	/** @var Menu|null */
	public $menu;
	/** @var array<int, array<string, mixed>> */
	public $menu_array;
	/** @var array<int, array<string, mixed>> */
	public $menu_array_after;
	/** @var array<int, array<string, mixed>> */
	public $tabMenu;
	/** @var array<string,array{c:string,m:string}> colour marks of the current user (see freshuiMenuMarks) */
	private $marks = array();

	/**
	 * Constructor
	 *
	 * @param DoliDB   $db        Database handler
	 * @param int<0,1> $type_user Type of user
	 */
	public function __construct($db, $type_user)
	{
		$this->type_user = $type_user;
		$this->db = $db;
		if ($this->isFresh()) {
			dol_include_once('/freshui/lib/freshui.lib.php');
			freshuiEnsureTheme($db);
		}
	}

	/**
	 * Load this->tabMenu (same as eldy). With the theme fresh the main menu of the current page is
	 * derived from the page itself when the URL does not say it, so the sidebar never shows the menu of the
	 * previously visited area.
	 *
	 * @param  string $forcemainmenu To force mainmenu to load
	 * @param  string $forceleftmenu To force leftmenu to load
	 * @return void
	 */
	public function loadMenu($forcemainmenu = '', $forceleftmenu = '')
	{
		if (GETPOSTISSET("mainmenu")) {
			$_SESSION["mainmenu"] = GETPOST("mainmenu", 'aZ09');
			$_SESSION["leftmenuopened"] = "";
		} elseif ($this->isFresh()) {
			$guess = $this->guessMainMenu();
			if ($guess !== '' && $guess !== ($_SESSION["mainmenu"] ?? '')) {
				$_SESSION["mainmenu"] = $guess;
				$_SESSION["leftmenu"] = '';
				$_SESSION["leftmenuopened"] = "";
			}
		}
		if (GETPOSTISSET("idmenu")) {
			$_SESSION["idmenu"] = GETPOSTINT("idmenu");
		}
		$mainmenu = $forcemainmenu ? $forcemainmenu : ($_SESSION["mainmenu"] ?? '');

		if (GETPOSTISSET("leftmenu")) {
			$leftmenu = GETPOST("leftmenu", 'aZ09');
			$_SESSION["leftmenu"] = $leftmenu;
			if (($_SESSION["leftmenuopened"] ?? '') == $leftmenu) {
				$_SESSION["leftmenuopened"] = "";
			} else {
				$_SESSION["leftmenuopened"] = $leftmenu;
			}
		} else {
			$leftmenu = $_SESSION["leftmenu"] ?? '';
		}
		if ($forceleftmenu) {
			$leftmenu = $forceleftmenu;
		}

		require_once DOL_DOCUMENT_ROOT.'/core/class/menubase.class.php';
		$tabMenu = array();
		$menuArbo = new Menubase($this->db, 'eldy');
		$menuArbo->menuLoad($mainmenu, $leftmenu, $this->type_user, 'eldy', $tabMenu);
		$this->tabMenu = $tabMenu;
	}

	/**
	 * Is the current user on the theme fresh?
	 *
	 * @return bool
	 */
	public function isFresh()
	{
		global $conf;

		return isset($conf->theme) && $conf->theme === 'fresh' && !getDolGlobalString('MAIN_OPTIMIZEFORTEXTBROWSER');
	}

	/**
	 * Main menu of the current script: first menu entries in database (custom modules), then known core paths.
	 *
	 * @return string mainmenu code or ''
	 */
	public function guessMainMenu()
	{
		// SCRIPT_NAME, not PHP_SELF: PHP_SELF also contains the text a client appends (/page.php/any text).
		// Only plain script paths may reach the SQL below: the PostgreSQL driver rewrites MySQL syntax in the
		// whole query, also inside quoted values, so escape() alone does not protect there.
		$script = preg_replace('/^'.preg_quote(DOL_URL_ROOT, '/').'/', '', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
		if (!preg_match('/^\/[a-z0-9_.\/\-]+\.php$/iD', $script) || $script === '/index.php') {
			return '';
		}
		$script = preg_replace('/^\/custom\//', '/', $script);

		// custom modules: a left menu entry whose URL path is the current script
		$sql = "SELECT mainmenu FROM ".$this->db->prefix()."menu WHERE menu_handler IN ('all', 'eldy') AND type = 'left' AND mainmenu <> ''";
		$sql .= " AND (url = '".$this->db->escape($script)."' OR url LIKE '".$this->db->escape($script)."?%'";
		$sql .= " OR url = '/custom".$this->db->escape($script)."' OR url LIKE '/custom".$this->db->escape($script)."?%')";
		$sql .= " AND entity IN (0, ".((int) getEntity('menu', 0)).") ORDER BY position LIMIT 1";
		$resql = $this->db->query($sql);
		if ($resql && ($obj = $this->db->fetch_object($resql))) {
			return (string) $obj->mainmenu;
		}

		// core pages: longest matching path prefix wins
		$map = array(
			'/societe/' => 'companies', '/contact/' => 'companies', '/categories/' => 'companies',
			'/comm/propal/' => 'commercial', '/commande/' => 'commercial', '/comm/' => 'commercial', '/fourn/commande/' => 'commercial',
			'/supplier_proposal/' => 'commercial', '/contrat/' => 'commercial', '/fichinter/' => 'commercial', '/expedition/' => 'products',
			'/compta/facture/' => 'billing', '/compta/paiement/' => 'billing', '/fourn/facture/' => 'billing', '/compta/' => 'billing',
			'/compta/bank/' => 'bank', '/compta/paymentbybanktransfer/' => 'bank', '/compta/prelevement/' => 'bank',
			'/accountancy/' => 'accountancy',
			'/product/' => 'products', '/reception/' => 'products',
			'/bom/' => 'mrp', '/mrp/' => 'mrp',
			'/projet/' => 'project',
			'/holiday/' => 'hrm', '/expensereport/' => 'hrm', '/hrm/' => 'hrm', '/salaries/' => 'hrm', '/recruitment/' => 'hrm',
			'/comm/action/' => 'agenda',
			'/adherents/' => 'members',
			'/admin/' => 'home', '/user/' => 'home',
			'/core/tools.php' => 'tools', '/exports/' => 'tools', '/imports/' => 'tools', '/ecm/' => 'ecm',
			'/ticket/' => 'ticket', '/knowledgemanagement/' => 'ticket',
		);
		$best = '';
		$bestlen = 0;
		foreach ($map as $prefix => $mainmenu) {
			if (strpos($script, $prefix) === 0 && strlen($prefix) > $bestlen) {
				$best = $mainmenu;
				$bestlen = strlen($prefix);
			}
		}

		return $best;
	}

	/**
	 * Output menu on screen
	 *
	 * @param  'top'|'topnb'|'left'|'leftdropdown'|'jmobile' $mode     Mode
	 * @param  ?array<string,string>                          $moredata More data (searchform, bookmarks)
	 * @return int<0,max>                                               0 or nb of top menu entries if $mode = 'topnb'
	 */
	public function showmenu($mode, $moredata = null)
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/menus/standard/eldy.lib.php';

		if ($this->type_user == 1) {
			$conf->global->MAIN_SEARCHFORM_SOCIETE_DISABLED = 1;
			$conf->global->MAIN_SEARCHFORM_CONTACT_DISABLED = 1;
		}
		$this->menu = new Menu();

		if ($mode == 'topnb') {
			print_eldy_menu($this->db, $this->atarget, $this->type_user, $this->tabMenu, $this->menu, 1, $mode);
			return $this->menu->getNbOfVisibleMenuEntries();
		}
		if ($mode == 'jmobile') {
			include __DIR__.'/fresh_jmobile.inc.php';
			return 0;
		}

		if (!$this->isFresh()) {
			$this->showEldy($mode, $moredata);
		} elseif ($mode == 'top') {
			$this->showFreshTop();
		} elseif ($mode == 'left') {
			$this->showFreshSidebar($moredata);
		} elseif ($mode == 'leftdropdown') {
			print_left_eldy_menu($this->db, $this->menu_array, $this->menu_array_after, $this->tabMenu, $this->menu, 1, '', '', $moredata, $this->type_user);
		}
		$this->menu = null;

		return 0;
	}

	/**
	 * Classic output, identical to eldy_menu.php, plus a small link back to the fresh look
	 *
	 * @param  string                $mode     Mode
	 * @param  ?array<string,string> $moredata More data
	 * @return void
	 */
	private function showEldy($mode, $moredata)
	{
		global $conf, $langs, $user;

		if (!getDolGlobalString('MAIN_MENU_INVERT')) {
			if ($mode == 'top') {
				print_eldy_menu($this->db, $this->atarget, $this->type_user, $this->tabMenu, $this->menu, 0, $mode);
			}
			if ($mode == 'left') {
				print_left_eldy_menu($this->db, $this->menu_array, $this->menu_array_after, $this->tabMenu, $this->menu, 0, '', '', $moredata, $this->type_user);
			}
			if ($mode == 'leftdropdown') {
				print_left_eldy_menu($this->db, $this->menu_array, $this->menu_array_after, $this->tabMenu, $this->menu, 1, '', '', $moredata, $this->type_user);
			}
		} else {
			$conf->global->MAIN_SHOW_LOGO = 0;
			if ($mode == 'top') {
				print_left_eldy_menu($this->db, $this->menu_array, $this->menu_array_after, $this->tabMenu, $this->menu, 0, '', '', $moredata, $this->type_user);
			}
			if ($mode == 'left') {
				print_eldy_menu($this->db, $this->atarget, $this->type_user, $this->tabMenu, $this->menu, 0, $mode);
			}
		}

		// Way back to the modern look for users who switched to the classic view
		if ($mode == 'left' && !empty($user->id) && isModEnabled('freshui') && is_dir(DOL_DOCUMENT_ROOT.'/theme/fresh')) {
			$langs->load('freshui@freshui');
			print '<div class="blockvmenu freshui-backlink"><a class="vmenu" href="'.dol_escape_htmltag(dol_buildpath('/freshui/ajax/prefs.php', 1).'?action=theme&value=fresh&token='.newToken().'&backtopage='.urlencode($_SERVER['REQUEST_URI'] ?? '')).'">';
			print '<span class="fas fa-magic pictofixedwidth"></span>'.$langs->trans('FreshuiSwitchToFresh').'</a></div>';
		}
	}

	/**
	 * Top bar of the theme fresh: command palette trigger, colour mode and classic view switches.
	 * The user block (login_block) is printed by main.inc.php next to it.
	 *
	 * @return void
	 */
	private function showFreshTop()
	{
		global $langs, $user;

		$langs->load('freshui@freshui');
		$prefs = dol_buildpath('/freshui/ajax/prefs.php', 1);
		$back = urlencode($_SERVER['REQUEST_URI'] ?? '');

		print '<div class="fresh-topbar" data-menu-url="'.dol_escape_htmltag(dol_buildpath('/freshui/ajax/menu.php', 1)).'" data-placeholder="'.dol_escape_htmltag($langs->trans('FreshuiCmdkPlaceholder')).'" data-empty="'.dol_escape_htmltag($langs->trans('FreshuiCmdkEmpty')).'"';
		print ' data-search-url="'.dol_escape_htmltag(dol_buildpath('/freshui/ajax/search.php', 1)).'" data-menu-label="'.dol_escape_htmltag($langs->trans('FreshuiMenu')).'"';
		print ' data-searching="'.dol_escape_htmltag($langs->trans('FreshuiCmdkSearching')).'" data-more="'.dol_escape_htmltag($langs->trans('FreshuiCmdkMore')).'" data-error="'.dol_escape_htmltag($langs->trans('FreshuiCmdkError')).'">';
		print '<button type="button" class="fresh-burger" aria-label="'.dol_escape_htmltag($langs->trans('FreshuiMenu')).'" aria-controls="id-left" aria-expanded="false"><span class="fas fa-bars"></span></button>';
		print '<button type="button" class="fresh-cmdk" data-freshui-search="1" title="'.dol_escape_htmltag($langs->trans('FreshuiCmdkHint')).'">';
		print '<span class="fas fa-search"></span><span class="fresh-cmdk-label">'.$langs->trans('FreshuiCmdkLabel').'</span><kbd>Ctrl K</kbd></button>';
		print '<span class="fresh-topbar-spacer"></span>';
		if (!empty($user->id)) {
			$this->printMarkButton($prefs);
			$this->printAppearanceMenu($prefs, $back);
		}
		print '</div>';
	}

	/**
	 * Pin button in the top bar: marks the menu entry of the current page with a colour.
	 * Hidden until the sidebar script finds a current menu entry (the sidebar is printed after the top bar).
	 *
	 * @param  string $prefs URL of ajax/prefs.php
	 * @return void
	 */
	private function printMarkButton($prefs)
	{
		global $langs;

		dol_include_once('/freshui/lib/freshui.lib.php');
		print '<div class="fresh-mark" hidden data-url="'.dol_escape_htmltag($prefs).'" data-token="'.dol_escape_htmltag(newToken()).'">';
		print '<button type="button" class="fresh-topbtn fresh-mark-btn" aria-haspopup="true" aria-expanded="false" title="'.dol_escape_htmltag($langs->trans('FreshuiMarkPage')).'">';
		print '<span class="fas fa-thumbtack"></span></button>';
		print '<div class="fresh-appear-panel fresh-mark-panel" role="menu" hidden>';
		print '<div class="fresh-appear-title">'.$langs->trans('FreshuiMarkPage').'</div>';
		print '<div class="fresh-mark-colors">';
		foreach (freshuiMarkColors() as $code => $css) {
			print '<button type="button" role="menuitemradio" aria-checked="false" class="fresh-mark-color" data-color="'.$code.'" style="--fresh-mark:'.$css.'" title="'.dol_escape_htmltag($langs->trans('FreshuiMarkColor_'.$code)).'"><span class="fas fa-check"></span></button>';
		}
		print '</div>';
		print '<label class="fresh-mark-custom"><input type="color" value="#0090ff"><span>'.$langs->trans('FreshuiMarkCustom').'</span><span class="fas fa-check"></span></label>';
		print '<button type="button" role="menuitem" class="fresh-appear-classic fresh-mark-remove" data-color="none"><span class="fas fa-times"></span>'.$langs->trans('FreshuiMarkRemove').'</button>';
		print '</div></div>';
	}

	/**
	 * Appearance menu in the top bar: colour mode, look and the switch to the classic view.
	 * Every choice is a normal link (works without JavaScript); freshui.js applies it at once and saves via fetch.
	 *
	 * @param  string $prefs URL of ajax/prefs.php
	 * @param  string $back  urlencoded URL of the current page
	 * @return void
	 */
	private function printAppearanceMenu($prefs, $back)
	{
		global $langs;

		dol_include_once('/freshui/lib/freshui.lib.php');
		$token = newToken();
		$link = function ($action, $value) use ($prefs, $back, $token) {
			return dol_escape_htmltag($prefs.'?action='.$action.'&value='.$value.'&token='.$token.'&backtopage='.$back);
		};
		$mode = getDolUserString('FRESHUI_COLORMODE', getDolGlobalString('FRESHUI_COLORMODE', 'auto'));
		$look = freshuiCurrentLook();
		$looks = freshuiLooks();
		$std = $looks['standard'] ?? array('light' => array());

		print '<div class="fresh-appear">';
		print '<button type="button" class="fresh-topbtn fresh-appear-btn" aria-haspopup="true" aria-expanded="false" title="'.dol_escape_htmltag($langs->trans('FreshuiAppearance')).'">';
		print '<span class="fas fa-palette"></span><span class="fresh-appear-label">'.$langs->trans('FreshuiAppearance').'</span><span class="fas fa-angle-down fresh-appear-caret"></span></button>';
		print '<div class="fresh-appear-panel" role="menu" hidden>';

		print '<div class="fresh-appear-title">'.$langs->trans('FreshuiColorModeShort').'</div>';
		print '<div class="fresh-appear-seg">';
		foreach (array('light' => 'fa-sun', 'dark' => 'fa-moon', 'auto' => 'fa-adjust') as $m => $icon) {
			$key = 'FreshuiColorMode'.ucfirst($m).($m === 'auto' ? 'Short' : '');
			print '<a role="menuitemradio" aria-checked="'.($mode === $m ? 'true' : 'false').'" class="'.($mode === $m ? 'is-on' : '').'" href="'.$link('mode', $m).'" data-freshui-pref="mode" data-value="'.$m.'">';
			print '<span class="fas '.$icon.'"></span>'.$langs->trans($key).'</a>';
		}
		print '</div>';

		if (count($looks) > 1) {
			print '<div class="fresh-appear-title">'.$langs->trans('FreshuiLook').'</div>';
			print '<div class="fresh-appear-looks">';
			foreach ($looks as $name => $data) {
				$tok = $data['light'] + $std['light'];
				$side = $tok['--f-side-bg'] ?? '#ffffff';
				$bg = $tok['--f-bg'] ?? '#f4f5f7';
				$surface = $tok['--f-surface'] ?? '#ffffff';
				$label = $langs->trans('FreshuiLook_'.$name);
				if ($label === 'FreshuiLook_'.$name) {
					$label = ucfirst($name);
				}
				print '<a role="menuitemradio" aria-checked="'.($look === $name ? 'true' : 'false').'" class="fresh-appear-look'.($look === $name ? ' is-on' : '').'" href="'.$link('look', $name).'" data-freshui-pref="look" data-value="'.dol_escape_htmltag($name).'">';
				print '<span class="fresh-swatch" style="background:'.dol_escape_htmltag($bg).'"><i style="background:'.dol_escape_htmltag($side).'"></i><b style="background:'.dol_escape_htmltag($surface).'"></b></span>';
				// "Graphit (dunkle Seitenleiste)" -> name and hint on two lines
				$hint = '';
				if (preg_match('/^(.+?)\s*\((.+)\)$/u', $label, $m)) {
					$label = $m[1];
					$hint = $m[2];
				}
				print '<span class="fresh-appear-look-name">'.dol_escape_htmltag($label).($hint !== '' ? '<small>'.dol_escape_htmltag($hint).'</small>' : '').'</span><span class="fas fa-check fresh-appear-check"></span></a>';
			}
			print '</div>';
		}

		print '<a class="fresh-appear-classic" role="menuitem" href="'.$link('theme', 'eldy').'" title="'.dol_escape_htmltag($langs->trans('FreshuiSwitchToClassicHint')).'"><span class="fas fa-history"></span>'.$langs->trans('FreshuiSwitchToClassic').'</a>';
		print '</div></div>';
	}

	/**
	 * Entity switcher of the module multicompany directly in the sidebar (one select, no dialog).
	 * Same visibility as multicompany's globe (transverse mode or admin) and the same entity list
	 * (ActionsMulticompany::select_entities); the switch itself goes through multicompany's own ajax endpoint.
	 *
	 * @return void
	 */
	private function printEntitySwitch()
	{
		global $conf, $langs, $user;

		if (!isModEnabled('multicompany') || getDolGlobalInt('FRESHUI_HIDE_ENTITY_SWITCH')) {
			return;
		}
		if (!getDolGlobalString('MULTICOMPANY_TRANSVERSE_MODE') && empty($user->admin)) {
			return;
		}
		if (!dol_include_once('/multicompany/class/actions_multicompany.class.php') || !class_exists('ActionsMulticompany')) {
			return;
		}
		$mc = new ActionsMulticompany($this->db);
		$select = $mc->select_entities($conf->entity, 'freshui_entity', '', false, false, false, false, '', 'fresh-entity-select', false, false);
		if (substr_count($select, '<option') < 2) {
			return;	// nothing to switch to
		}
		$langs->loadLangs(array('freshui@freshui'));
		print '<div class="fresh-entity" data-switch-url="'.dol_escape_htmltag(dol_buildpath('/multicompany/core/ajax/functions.php', 1)).'" data-token="'.dol_escape_htmltag(currentToken()).'">';
		print '<label for="freshui_entity" class="fresh-entity-icon" title="'.dol_escape_htmltag($langs->trans('FreshuiEntitySwitch')).'"><span class="fas fa-globe"></span></label>';
		print $select;
		print '</div>';
		// inline on purpose: module js files carry no version in their URL (only ?lang=), so browsers would keep
		// an old freshui.js for hours after an update and the select would do nothing
		print '<script nonce="'.getNonce().'">'.<<<'JS'
(function () {
	var ent = document.currentScript.previousElementSibling;
	var sel = ent ? ent.querySelector('select') : null;
	if (!sel) {
		return;
	}
	sel.addEventListener('change', function () {
		ent.classList.add('is-busy');
		var data = new URLSearchParams();
		data.append('action', 'switchEntity');
		data.append('id', sel.value);
		data.append('token', ent.getAttribute('data-token') || '');
		fetch(ent.getAttribute('data-switch-url'), {method: 'POST', body: data, credentials: 'same-origin'})
			.then(function (r) { return r.text(); })
			.then(function (txt) {
				if (String(txt).trim() !== '1') {
					throw new Error(txt);
				}
				var url = new URL(window.location.href);
				['action', 'switchentityautoopen', 'valid_change_chart', 'chartofaccounts', 'entitytoclone', 'uploadform', 'token', 'confirm'].forEach(function (k) {
					url.searchParams.delete(k);
				});
				url.hash = '';
				window.location.href = url.toString();
			})
			.catch(function () {
				window.location.reload();
			});
	});
})();
JS
		.'</script>';
	}

	/**
	 * Sidebar of the theme fresh: brand, search, all main areas; the active area is unfolded with its left menu.
	 *
	 * @param  ?array<string,string> $moredata searchform/bookmarks from main.inc.php
	 * @return void
	 */
	private function showFreshSidebar($moredata)
	{
		global $conf, $langs, $mysoc, $user;

		// top entries (index 0 is eldy's hamburger, skipped)
		$top = new Menu();
		print_eldy_menu($this->db, $this->atarget, $this->type_user, $this->tabMenu, $top, 1, 'top');
		$active = $_SESSION["mainmenu"] ?? 'home';

		print '<nav class="fresh-nav" aria-label="'.dol_escape_htmltag($langs->trans('FreshuiMenu')).'">';

		// brand: company logo or name
		dol_include_once('/freshui/lib/freshui.lib.php');
		$homeIsToday = freshuiHomeIsStart();
		$home = $homeIsToday ? dol_buildpath(FRESHUI_HOME, 1).'?mainmenu=home' : DOL_URL_ROOT.'/index.php?mainmenu=home&leftmenu=home';
		print '<a class="fresh-brand" href="'.$home.'">';
		if (!empty($mysoc->logo_small) && is_readable($conf->mycompany->dir_output.'/logos/thumbs/'.$mysoc->logo_small)) {
			print '<img src="'.DOL_URL_ROOT.'/viewimage.php?modulepart=mycompany&amp;file='.urlencode('logos/thumbs/'.$mysoc->logo_small).'" alt="">';
		} else {
			print '<span class="fresh-brand-mark">'.dol_escape_htmltag(dol_strtoupper(dol_substr((string) $mysoc->name, 0, 1))).'</span>';
		}
		print '<span class="fresh-brand-name">'.dol_escape_htmltag((string) $mysoc->name).'</span>';
		print '</a>';

		$this->printEntitySwitch();

		if (is_array($moredata) && !empty($moredata['searchform'])) {
			print '<div id="blockvmenusearch" class="blockvmenusearch fresh-search">'.$moredata['searchform'].'</div>';
		}

		// colour marks of the user, grouped by main area for the dots next to the area names
		$this->marks = freshuiMenuMarks();
		$areaMarks = array();
		foreach ($this->marks as $mark) {
			$areaMarks[$mark['m']][$mark['c']] = true;
		}

		print '<ul class="fresh-areas">';
		foreach ($top->liste as $entry) {
			if (empty($entry['mainmenu']) || $entry['mainmenu'] === 'xxx' || $entry['url'] === '#') {
				continue;
			}
			if ((int) $entry['enabled'] !== 1) {
				continue;
			}
			$isActive = ($entry['mainmenu'] === $active);
			$url = ($homeIsToday && $entry['mainmenu'] === 'home') ? $home : $this->url((string) $entry['url']);
			$title = dol_string_nohtmltag((string) $entry['titre']);
			print '<li class="fresh-area'.($isActive ? ' is-active' : '').'" data-mainmenu="'.dol_escape_htmltag((string) $entry['mainmenu']).'">';
			print '<a class="fresh-area-link" href="'.dol_escape_htmltag($url).'"'.($isActive ? ' aria-current="true"' : '').'>';
			print '<span class="fresh-area-icon">'.$this->icon((string) $entry['prefix']).'</span>';
			print '<span class="fresh-area-label">'.dol_escape_htmltag($title).'</span>';
			if (!$isActive && !empty($areaMarks[$entry['mainmenu']])) {
				print '<span class="fresh-area-marks">';
				foreach (array_keys($areaMarks[$entry['mainmenu']]) as $c) {
					print '<i style="--fresh-mark:'.freshuiMarkCss((string) $c).'"></i>';
				}
				print '</span>';
			}
			print '</a>';
			if ($isActive) {
				$this->printSubmenu((string) $entry['mainmenu']);
			}
			print '</li>';
		}
		print '</ul>';
		print '</nav>';
		$this->printMarkAssets();
	}

	/**
	 * CSS and script of the colour marks, inline on purpose: the theme CSS is cached for hours and module js carries
	 * no version in its URL, so a new feature in freshui.js / fresh.css.php would not work right after an update.
	 *
	 * @return void
	 */
	private function printMarkAssets()
	{
		$colors = json_encode(freshuiMarkColors());
		print '<style nonce="'.getNonce().'">'.<<<'CSS'
.fresh-mark{position:relative}
.fresh-mark[hidden]{display:none}
.fresh-mark.is-marked .fresh-mark-btn{color:var(--fresh-mark)!important}
.fresh-mark-panel{width:236px}
.fresh-mark-colors{display:grid;grid-template-columns:repeat(6,1fr);gap:6px;padding:4px 8px 10px}
.fresh-mark-color{width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:var(--fresh-mark);color:#fff;cursor:pointer;display:grid;place-items:center;padding:0;box-shadow:0 0 0 1px rgba(0,0,0,.08)}
.fresh-mark-color .fas{visibility:hidden;font-size:12px}
.fresh-mark-color[aria-checked="true"]{box-shadow:0 0 0 2px var(--f-surface),0 0 0 4px var(--fresh-mark)}
.fresh-mark-color[aria-checked="true"] .fas{visibility:visible}
.fresh-mark-remove{width:100%;border:0;background:none;font:inherit;cursor:pointer;text-align:left}
.fresh-mark:not(.is-marked) .fresh-mark-remove{display:none}
.fresh-mark-custom{display:flex;align-items:center;gap:10px;margin:0 0 4px;padding:6px 8px;border-radius:8px;cursor:pointer;color:var(--f-text)}
.fresh-mark-custom:hover{background:var(--f-hover)}
.fresh-mark-custom input{width:28px;height:28px;padding:0;border:0;border-radius:50%;background:none;cursor:pointer;flex:0 0 auto}
.fresh-mark-custom input::-webkit-color-swatch-wrapper{padding:0}
.fresh-mark-custom input::-webkit-color-swatch{border:0;border-radius:50%;box-shadow:0 0 0 1px rgba(0,0,0,.12)}
.fresh-mark-custom input::-moz-color-swatch{border:0;border-radius:50%}
.fresh-mark-custom span:first-of-type{flex:1 1 auto}
.fresh-mark-custom .fas{visibility:hidden;color:var(--f-accent)}
.fresh-mark-custom.is-on .fas{visibility:visible}
.fresh-sub-item.is-marked>a{box-shadow:inset 3px 0 0 var(--fresh-mark);background:color-mix(in srgb,var(--fresh-mark) 16%,transparent)}
.fresh-sub-item.is-marked.is-current>a{background:color-mix(in srgb,var(--fresh-mark) 28%,transparent)}
.fresh-area-marks{margin-left:auto;display:inline-flex;gap:3px}
.fresh-area-marks i{width:7px;height:7px;border-radius:50%;background:var(--fresh-mark)}
CSS
			.'</style>';
		print '<script nonce="'.getNonce().'">var freshuiMarkColors = '.$colors.';'.<<<'JS'
(function () {
	var box = document.querySelector('.fresh-mark');
	var cur = document.querySelector('.fresh-sub-item.is-current[data-mark-key]');
	if (!box || !cur) {
		return;
	}
	var btn = box.querySelector('.fresh-mark-btn');
	var panel = box.querySelector('.fresh-mark-panel');
	var custom = panel.querySelector('.fresh-mark-custom');
	var picker = custom ? custom.querySelector('input') : null;
	var cssOf = function (color) {
		return freshuiMarkColors[color] || (/^#[0-9a-f]{6}$/.test(color) ? color : '');
	};
	var apply = function (color) {
		var css = cssOf(color);
		cur.classList.toggle('is-marked', !!css);
		box.classList.toggle('is-marked', !!css);
		cur.style.setProperty('--fresh-mark', css);
		box.style.setProperty('--fresh-mark', css);
		cur.setAttribute('data-mark', css ? color : '');
		panel.querySelectorAll('.fresh-mark-color').forEach(function (b) {
			b.setAttribute('aria-checked', b.getAttribute('data-color') === color ? 'true' : 'false');
		});
		if (custom) {
			var own = color.charAt(0) === '#';
			custom.classList.toggle('is-on', own);
			if (own) {
				picker.value = color;
			}
		}
	};
	var save = function (color) {
		var data = new URLSearchParams();
		data.append('action', 'mark');
		data.append('key', cur.getAttribute('data-mark-key'));
		data.append('mainmenu', cur.getAttribute('data-mainmenu') || '');
		data.append('value', color.replace('#', ''));
		data.append('format', 'json');
		data.append('token', box.getAttribute('data-token') || '');
		fetch(box.getAttribute('data-url'), {method: 'POST', body: data, credentials: 'same-origin'}).catch(function () {});
	};
	if (picker) {
		// live preview while choosing, saved when the picker closes
		picker.addEventListener('input', function () {
			var css = picker.value.toLowerCase();
			cur.style.setProperty('--fresh-mark', css);
			cur.classList.add('is-marked');
		});
		picker.addEventListener('change', function () {
			var color = picker.value.toLowerCase();
			apply(color);
			setOpen(false);
			save(color);
		});
	}
	var setOpen = function (on) {
		if (!on) {
			apply(cur.getAttribute('data-mark') || '');	// drop a live preview that was not saved
		}
		panel.hidden = !on;
		btn.setAttribute('aria-expanded', on ? 'true' : 'false');
	};
	apply(cur.getAttribute('data-mark') || '');
	box.hidden = false;
	btn.addEventListener('click', function (e) {
		e.stopPropagation();
		setOpen(panel.hidden);
	});
	document.addEventListener('click', function (e) {
		if (!panel.hidden && !e.target.closest('.fresh-mark')) {
			setOpen(false);
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !panel.hidden) {
			setOpen(false);
			btn.focus();
		}
	});
	panel.querySelectorAll('[data-color]').forEach(function (b) {
		b.addEventListener('click', function () {
			var color = b.getAttribute('data-color');
			if (color !== 'none' && cur.getAttribute('data-mark') === color) {
				color = 'none';	// second click on the active colour removes the mark
			}
			apply(color === 'none' ? '' : color);
			setOpen(false);
			save(color);
		});
	});
})();
JS
		.'</script>';
	}

	/**
	 * Left menu of one main area as nested list (levels of eldy kept)
	 *
	 * @param  string $mainmenu Main menu code
	 * @return void
	 */
	private function printSubmenu($mainmenu)
	{
		global $user;

		$sub = new Menu();
		print_left_eldy_menu($this->db, $this->menu_array, $this->menu_array_after, $this->tabMenu, $sub, 1, $mainmenu, '', null, $this->type_user);
		if (empty($sub->liste)) {
			return;
		}
		$substit = array('__LOGIN__' => $user->login, '__USER_ID__' => $user->id, '__USERID__' => $user->id, '__USER_SUPERVISOR_ID__' => $user->fk_user);

		// only ONE entry is "current": the one whose path matches and whose query parameters all appear in the request
		$reqPath = preg_replace('/\?.*$/', '', (string) ($_SERVER['REQUEST_URI'] ?? ''));
		$reqQuery = array();
		parse_str((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY), $reqQuery);
		$items = array();
		$best = -1;
		$bestScore = -1;
		foreach ($sub->liste as $k => $item) {
			$url = $item['url'] ? $this->url(make_substitutions((string) $item['url'], $substit)) : '';
			$items[$k] = $url;
			if ($url === '' || preg_replace('/\?.*$/', '', $url) !== $reqPath) {
				continue;
			}
			$q = array();
			parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
			unset($q['mainmenu'], $q['leftmenu'], $q['idmenu']);
			$score = 0;
			foreach ($q as $qk => $qv) {
				if (!isset($reqQuery[$qk]) || (string) $reqQuery[$qk] !== (string) $qv) {
					$score = -1;
					break;
				}
				$score++;
			}
			if ($score > $bestScore) {
				$bestScore = $score;
				$best = $k;
			}
		}

		print '<ul class="fresh-sub">';
		foreach ($sub->liste as $k => $item) {
			if (empty($item['enabled']) && getDolGlobalString('MAIN_MENU_HIDE_UNAUTHORIZED')) {
				continue;
			}
			$level = (int) $item['level'];
			$title = dol_string_nohtmltag((string) $item['titre']);
			$url = $items[$k];
			$current = ($k === $best);
			$markKey = ($url !== '' && !empty($item['enabled'])) ? freshuiMenuMarkKey($url) : '';
			$mark = ($markKey !== '' && isset($this->marks[$markKey])) ? $this->marks[$markKey]['c'] : '';
			$cls = 'fresh-sub-item level'.$level.($level == 0 ? ' is-group' : '').($current ? ' is-current' : '').(empty($item['enabled']) ? ' is-disabled' : '').($mark !== '' ? ' is-marked' : '');
			print '<li class="'.$cls.'"';
			if ($markKey !== '') {
				print ' data-mark-key="'.$markKey.'" data-mainmenu="'.dol_escape_htmltag($mainmenu).'" data-mark="'.$mark.'"';
			}
			if ($mark !== '') {
				print ' style="--fresh-mark:'.freshuiMarkCss($mark).'"';
			}
			print '>';
			if ($url !== '' && !empty($item['enabled'])) {
				print '<a href="'.dol_escape_htmltag($url).'"'.($item['target'] ? ' target="'.dol_escape_htmltag((string) $item['target']).'"' : '').($current ? ' aria-current="page"' : '').'>'.dol_escape_htmltag($title).'</a>';
			} else {
				print '<span>'.dol_escape_htmltag($title).'</span>';
			}
			print '</li>';
		}
		print '</ul>';
	}

	/**
	 * Absolute URL of a menu entry
	 *
	 * @param  string $url URL as stored in the menu
	 * @return string
	 */
	private function url($url)
	{
		if (preg_match('/^(https?:)?\/\//i', $url)) {
			return $url;
		}
		return dol_buildpath($url, 1);
	}

	/**
	 * Icon of a main area: eldy gives either an img_picto span or a font awesome span
	 *
	 * @param  string $prefix HTML prefix from eldy
	 * @return string
	 */
	private function icon($prefix)
	{
		if ($prefix === '') {
			return '<span class="fas fa-circle"></span>';
		}
		if (preg_match('/^(fa[rsb]? )?fa-/', $prefix)) {
			return '<span class="'.dol_escape_htmltag(strpos($prefix, ' ') === false ? 'fa '.$prefix : $prefix).'"></span>';
		}
		return $prefix;
	}
}
