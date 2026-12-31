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
 * \file    freshui/core/modules/modFreshui.class.php
 * \ingroup freshui
 * \brief   Module descriptor for Fresh UI (theme "fresh", sidebar menu manager, login template)
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Module descriptor
 */
class modFreshui extends DolibarrModules
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 501350;
		$this->rights_class = 'freshui';
		$this->family = "interface";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "Fresh UI: a modern look for Dolibarr - theme \"fresh\", sidebar navigation, new login page, light/dark mode and mobile layout";
		$this->descriptionlong = "Installs the theme \"fresh\" (built on top of the installed eldy theme and driven by design tokens), a sidebar menu manager with a Ctrl+K search for menu entries, customers, products and documents and a modern login page. Logo, accent colour, login image and claim are set on the setup page. Every user can switch back to the classic look from the user menu. No core files are modified: on activation the theme stub is copied to htdocs/theme/fresh and removed again on deactivation.";
		$this->editor_name = 'Kim Wittkowski';
		$this->editor_url = 'kim@wittkowski-it.de';
		$this->version = '0.4.1';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-paint-brush';

		$this->module_parts = array(
			'triggers' => 0,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 1,
			'tpl' => 1,
			'barcode' => 0,
			'models' => 0,
			'printing' => 0,
			'theme' => 0,
			'css' => array(),
			'js' => array('/freshui/js/freshui.js'),
			'hooks' => array('data' => array('main', 'login'), 'entity' => '0'),
			'moduleforexternal' => 0,
		);

		$this->dirs = array('/freshui/temp');
		$this->config_page_url = array('setup.php@freshui');

		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();

		$this->langfiles = array("freshui@freshui");

		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(24, 0);

		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		$this->const = array(
			0 => array('FRESHUI_ACCENT', 'chaine', '#2563EB', 'Accent colour of the fresh theme', 0, 'current', 0),
			1 => array('FRESHUI_COLORMODE', 'chaine', 'auto', 'Colour mode: auto (follow the device), light, dark', 0, 'current', 0),
			2 => array('FRESHUI_FONT', 'chaine', 'inter', 'Font: inter (shipped) or system', 0, 'current', 0),
			3 => array('FRESHUI_LOGIN_CLAIM', 'chaine', '', 'Claim shown on the login page', 0, 'current', 0),
			4 => array('FRESHUI_LOGIN_IMAGE', 'chaine', '', 'Image of the login page (file in the module documents dir)', 0, 'current', 0),
			5 => array('FRESHUI_LOOK', 'chaine', 'standard', 'Default look (file name in theme/looks)', 0, 'current', 0),
		);
		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
		$this->menu[] = array(
			'fk_menu' => 'fk_mainmenu=home',
			'type' => 'left',
			'titre' => 'FreshuiToday',
			'prefix' => img_picto('', 'fa-sun', 'class="paddingright pictofixedwidth"'),
			'mainmenu' => 'home',
			'leftmenu' => 'freshui_today',
			'url' => '/freshui/home.php?mainmenu=home&leftmenu=freshui_today',
			'langs' => 'freshui@freshui',
			'position' => 50,
			'enabled' => 'isModEnabled("freshui")',
			'perms' => '1',
			'target' => '',
			'user' => 0,
		);
	}

	/**
	 * Called when module is enabled: copy the theme stub to htdocs/theme/fresh.
	 * Constants are only inserted if missing, so re-activation keeps the setup.
	 *
	 * @param  string $options Options when enabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $langs;

		dol_include_once('/freshui/lib/freshui.lib.php');
		$langs->load('freshui@freshui');

		// clean menus/constants of a previous activation without resetting users to classic (that is what remove() does)
		$this->_remove(array(), $options);
		$result = $this->_init(array(), $options);
		if ($result <= 0) {
			return $result;
		}
		$err = freshuiInstallTheme($this->db);
		if ($err !== '') {
			$this->error = $err;
			setEventMessages($err, null, 'warnings');
		}
		freshuiBumpCssRevision($this->db);

		return 1;
	}

	/**
	 * Called when module is disabled: switch everything that points to fresh back to eldy and remove the theme copy.
	 *
	 * @param  string $options Options when disabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		dol_include_once('/freshui/lib/freshui.lib.php');

		freshuiResetToClassic($this->db);
		freshuiUninstallTheme();

		return $this->_remove(array(), $options);
	}
}
