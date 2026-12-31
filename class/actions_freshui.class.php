<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * \file    freshui/class/actions_freshui.class.php
 * \ingroup freshui
 * \brief   Hooks of freshui
 */

/**
 * Hook class
 */
class ActionsFreshui
{
	/** @var DoliDB */
	public $db;
	/** @var string */
	public $resprints = '';
	/** @var array<string, mixed> */
	public $results = array();
	/** @var string */
	public $error = '';
	/** @var string[] */
	public $errors = array();

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * In <head>: set the colour mode before the page is painted (no flash), preload the font and load the Ctrl+K search.
	 * Only for the theme fresh.
	 *
	 * @param  array<string, mixed> $parameters Hook parameters
	 * @param  CommonObject|null    $object     Object
	 * @param  string               $action     Action
	 * @param  HookManager          $hookmanager Hook manager
	 * @return int
	 */
	public function addHtmlHeader($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user;

		if (!isset($conf->theme) || $conf->theme !== 'fresh') {
			return 0;
		}
		$mode = getDolUserString('FRESHUI_COLORMODE', getDolGlobalString('FRESHUI_COLORMODE', 'auto'));
		if (!in_array($mode, array('light', 'dark', 'auto'), true)) {
			$mode = 'auto';
		}
		dol_include_once('/freshui/lib/freshui.lib.php');
		$look = freshuiCurrentLook();
		$out = '<script nonce="'.getNonce().'">document.documentElement.setAttribute("data-fresh-mode", "'.$mode.'");';
		$out .= 'document.documentElement.setAttribute("data-fresh-look", "'.dol_escape_js($look).'");</script>'."\n";
		if (getDolGlobalString('FRESHUI_FONT', 'inter') === 'inter') {
			$out .= '<link rel="preload" href="'.dol_buildpath('/freshui/css/fonts/inter-latin-wght.woff2', 1).'" as="font" type="font/woff2" crossorigin>'."\n";
		}
		if (!empty($user->id)) {
			// the search is loaded with the file time in the URL: browsers must not mix old and new files after an update
			foreach (array('css/palette.css', 'js/palette.js') as $file) {
				$url = dol_escape_htmltag(dol_buildpath('/freshui/'.$file, 1).'?v='.((int) @filemtime(dol_buildpath('/freshui/'.$file, 0))));
				$out .= substr($file, 0, 3) === 'css' ? '<link rel="stylesheet" href="'.$url.'">'."\n" : '<script nonce="'.getNonce().'" src="'.$url.'" defer></script>'."\n";
			}
		}
		$this->resprints = $out;

		return 0;
	}
}
