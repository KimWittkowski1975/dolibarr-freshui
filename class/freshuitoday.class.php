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
 * \file    freshui/class/freshuitoday.class.php
 * \ingroup freshui
 * \brief   Data of the start page "Heute": key figures, next steps, recently changed, quick links
 *
 * Every query checks the module, the right of the user, the entity (getEntity) and the restriction
 * to own customers for users without the right "see all customers" (like the core load_board()).
 */

/**
 * Data provider of the start page "Heute"
 */
class FreshuiToday
{
	/** @var DoliDB */
	public $db;

	/** @var User */
	public $user;

	/** @var int Start of today (user time zone) */
	public $todayStart;

	/** @var int Start of tomorrow (user time zone) */
	public $tomorrowStart;

	/** @var string|null Ids of the projects the user may see, comma separated (loaded on first use) */
	private $projectIds = null;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db   Database handler
	 * @param User   $user Current user
	 */
	public function __construct($db, $user)
	{
		$this->db = $db;
		$this->user = $user;
		// today of the user (his time zone), as timestamp of 00:00
		list($y, $m, $d) = array_map('intval', explode('-', dol_print_date(dol_now(), '%Y-%m-%d', 'tzuserrel')));
		$this->todayStart = (int) dol_mktime(0, 0, 0, $m, $d, $y, 'tzuserrel');
		$this->tomorrowStart = $this->todayStart + 86400;
	}

	/**
	 * SQL restriction to the customers the user may see (empty when he sees all)
	 *
	 * @param  string $alias Table alias with a column fk_soc
	 * @return string
	 */
	private function socFilter($alias)
	{
		if (!empty($this->user->socid)) {
			return " AND ".$alias.".fk_soc = ".((int) $this->user->socid);
		}
		if (!$this->user->hasRight('societe', 'client', 'voir')) {
			return " AND EXISTS (SELECT 1 FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = ".$alias.".fk_soc AND sc.fk_user = ".((int) $this->user->id).")";
		}
		return '';
	}

	/**
	 * SQL restriction for agenda events, same rule as the core agenda: internal users restricted to their own
	 * customers also see events without a customer, external users only events of their company
	 *
	 * @param  string $alias Table alias of actioncomm
	 * @return string
	 */
	private function eventSocFilter($alias)
	{
		$filter = $this->socFilter($alias);
		if ($filter === '' || !empty($this->user->socid)) {
			return $filter;
		}
		return " AND (".$alias.".fk_soc IS NULL OR ".$alias.".fk_soc = 0 OR ".substr($filter, strlen(' AND ')).")";
	}

	/**
	 * SQL restriction to the projects the user may see (empty when he sees all), same rule as the core task list.
	 * Being assigned to a task does not give access to a private project.
	 *
	 * @param  string $field Column with the project id
	 * @return string
	 */
	private function projectFilter($field)
	{
		if ($this->user->hasRight('projet', 'all', 'lire')) {
			return '';
		}
		if ($this->projectIds === null) {
			require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
			$project = new Project($this->db);
			$this->projectIds = (string) $project->getProjectsAuthorizedForUser($this->user, 0, 1, 0);
		}
		return " AND ".$field." IN (".$this->db->sanitize($this->projectIds).")";
	}

	/**
	 * Run a query and return all rows as objects ([] on error, logged)
	 *
	 * @param  string $sql SQL
	 * @return array<int, stdClass>
	 */
	private function rows($sql)
	{
		$out = array();
		$res = $this->db->query($sql);
		if (!$res) {
			dol_syslog('freshui today: '.$this->db->lasterror(), LOG_WARNING);
			return $out;
		}
		while ($obj = $this->db->fetch_object($res)) {
			$out[] = $obj;
		}
		$this->db->free($res);
		return $out;
	}

	/**
	 * Key figures: the first 4 available ones (module enabled and right granted)
	 *
	 * @return array<int, array{key:string, icon:string, label:string, value:int, sub:string, url:string, tone:string, empty:string}>
	 */
	public function kpis()
	{
		global $langs, $conf;

		$p = $this->db->prefix();
		$tiles = array();
		$today = $this->db->idate($this->todayStart);

		if (isModEnabled('propal') && $this->user->hasRight('propal', 'lire')) {
			$r = $this->rows("SELECT COUNT(*) as nb, SUM(p.total_ht) as amount, SUM(CASE WHEN p.fin_validite < '".$this->db->idate($this->todayStart + 8 * 86400)."' THEN 1 ELSE 0 END) as soon FROM ".$p."propal as p WHERE p.entity IN (".getEntity('propal').") AND p.fk_statut = 1".$this->socFilter('p'));
			$o = $r[0] ?? null;
			$nb = (int) ($o->nb ?? 0);
			$sub = $nb ? price((float) $o->amount, 0, $langs, 1, -1, 0, $conf->currency) : '';
			if ($nb && (int) $o->soon > 0) {
				$sub .= ' · '.$langs->trans('FreshuiTodayExpireSoon', (int) $o->soon);
			}
			$tiles[] = array('key' => 'propal', 'icon' => 'fa-file-signature', 'label' => $langs->trans('FreshuiTodayOpenProposals'), 'value' => $nb, 'sub' => $sub,
				'url' => DOL_URL_ROOT.'/comm/propal/list.php?search_status=1&mainmenu=commercial', 'tone' => 'accent', 'empty' => $langs->trans('FreshuiTodayNoOpenProposals'));
		}

		if (isModEnabled('invoice') && $this->user->hasRight('facture', 'lire')) {
			$r = $this->rows("SELECT COUNT(*) as nb, SUM(f.total_ttc) as amount FROM ".$p."facture as f WHERE f.entity IN (".getEntity('invoice').") AND f.fk_statut = 1 AND f.paye = 0 AND f.type IN (0, 1, 3) AND f.date_lim_reglement < '".$today."'".$this->socFilter('f'));
			$o = $r[0] ?? null;
			$nb = (int) ($o->nb ?? 0);
			$tiles[] = array('key' => 'invoice', 'icon' => 'fa-file-invoice-dollar', 'label' => $langs->trans('FreshuiTodayOverdueInvoices'), 'value' => $nb,
				'sub' => $nb ? price((float) $o->amount, 0, $langs, 1, -1, 0, $conf->currency) : '',
				'url' => DOL_URL_ROOT.'/compta/facture/list.php?search_status=1&search_option=late&mainmenu=billing', 'tone' => $nb ? 'danger' : 'ok', 'empty' => $langs->trans('FreshuiTodayNoOverdueInvoices'));
		}

		if (isModEnabled('project') && $this->user->hasRight('projet', 'lire')) {
			$r = $this->rows("SELECT COUNT(DISTINCT t.rowid) as nb, COUNT(DISTINCT CASE WHEN t.datee < '".$today."' THEN t.rowid END) as late"
				.$this->myTasksFrom()." AND t.datee < '".$this->db->idate($this->tomorrowStart)."'");
			$o = $r[0] ?? null;
			$nb = (int) ($o->nb ?? 0);
			$tiles[] = array('key' => 'tasks', 'icon' => 'fa-tasks', 'label' => $langs->trans('FreshuiTodayMyTasks'), 'value' => $nb,
				'sub' => ($nb && (int) $o->late) ? $langs->trans('FreshuiTodayLateCount', (int) $o->late) : '',
				'url' => DOL_URL_ROOT.'/projet/tasks/list.php?mode=mine&mainmenu=project', 'tone' => ($nb && (int) $o->late) ? 'warning' : 'accent', 'empty' => $langs->trans('FreshuiTodayNoTasks'));
		}

		if (isModEnabled('stock') && $this->user->hasRight('stock', 'lire') && $this->user->hasRight('produit', 'lire')) {
			$r = $this->rows("SELECT COUNT(*) as nb FROM ".$p."product as pr WHERE pr.entity IN (".getEntity('product').") AND pr.fk_product_type = 0 AND pr.seuil_stock_alerte > 0 AND COALESCE(pr.stock, 0) < pr.seuil_stock_alerte");
			$nb = (int) ($r[0]->nb ?? 0);
			$tiles[] = array('key' => 'stock', 'icon' => 'fa-box-open', 'label' => $langs->trans('FreshuiTodayLowStock'), 'value' => $nb, 'sub' => '',
				'url' => DOL_URL_ROOT.'/product/reassort.php?search_toolowstock=1&mainmenu=products', 'tone' => $nb ? 'warning' : 'ok', 'empty' => $langs->trans('FreshuiTodayNoLowStock'));
		}

		if (count($tiles) < 4 && isModEnabled('order') && $this->user->hasRight('commande', 'lire')) {
			$r = $this->rows("SELECT COUNT(*) as nb FROM ".$p."commande as c WHERE c.entity IN (".getEntity('commande').") AND c.fk_statut IN (1, 2)".$this->socFilter('c'));
			$nb = (int) ($r[0]->nb ?? 0);
			$tiles[] = array('key' => 'order', 'icon' => 'fa-file-alt', 'label' => $langs->trans('FreshuiTodayOrdersToShip'), 'value' => $nb, 'sub' => '',
				'url' => DOL_URL_ROOT.'/commande/list.php?search_status=-2&mainmenu=commercial', 'tone' => 'accent', 'empty' => $langs->trans('FreshuiTodayNoOrders'));
		}

		return array_slice($tiles, 0, 4);
	}

	/**
	 * FROM/WHERE part for open tasks assigned to the current user in open projects he may see
	 *
	 * @return string
	 */
	private function myTasksFrom()
	{
		$p = $this->db->prefix();
		return " FROM ".$p."projet_task as t"
			." INNER JOIN ".$p."projet as pj ON pj.rowid = t.fk_projet"
			." INNER JOIN ".$p."element_contact as ec ON ec.element_id = t.rowid AND ec.fk_socpeople = ".((int) $this->user->id)
			." INNER JOIN ".$p."c_type_contact as tc ON tc.rowid = ec.fk_c_type_contact AND tc.element = 'project_task' AND tc.source = 'internal'"
			." WHERE pj.entity IN (".getEntity('project').") AND pj.fk_statut = 1 AND (t.progress IS NULL OR t.progress < 100)"
			.$this->projectFilter('pj.rowid');
	}

	/**
	 * Next steps of the user, most urgent first: late, today, soon
	 *
	 * @param  int $limit Max number of lines
	 * @return array<int, array{tone:string, date:int, allday:bool, icon:string, title:string, meta:string, url:string}>
	 */
	public function steps($limit = 8)
	{
		global $langs;

		$p = $this->db->prefix();
		$now = dol_now();
		$soon = $this->db->idate($this->todayStart + 3 * 86400);
		$items = array();

		// own agenda events: open to-dos in the past and everything of the next days
		if (isModEnabled('agenda') && $this->user->hasRight('agenda', 'myactions', 'read')) {
			$uid = (int) $this->user->id;
			$sql = "SELECT a.id, a.label, a.datep, a.fulldayevent, a.percent, s.nom as socname"
				." FROM ".$p."actioncomm as a LEFT JOIN ".$p."societe as s ON s.rowid = a.fk_soc"
				// automatic events written by triggers (record created, password changed ...) are no next steps
				." LEFT JOIN ".$p."c_actioncomm as ca ON ca.id = a.fk_action"
				." WHERE a.entity IN (".getEntity('agenda').")"
				." AND (a.fk_user_action = ".$uid." OR EXISTS (SELECT 1 FROM ".$p."actioncomm_resources as ar WHERE ar.fk_actioncomm = a.id AND ar.element_type = 'user' AND ar.fk_element = ".$uid."))"
				.$this->eventSocFilter('a')
				." AND (ca.type IS NULL OR ca.type <> 'systemauto') AND a.code NOT LIKE 'AC_OTH_AUTO%' AND a.percent <> 100"
				." AND ((a.percent BETWEEN 0 AND 99 AND a.datep < '".$this->db->idate($this->todayStart)."') OR (a.datep >= '".$this->db->idate($this->todayStart)."' AND a.datep < '".$soon."'))"
				." ORDER BY a.datep LIMIT 20";
			foreach ($this->rows($sql) as $o) {
				$d = (int) $this->db->jdate($o->datep);
				$items[] = array('tone' => $this->tone($d), 'date' => $d, 'allday' => !empty($o->fulldayevent), 'icon' => 'fa-calendar-alt',
					'title' => (string) $o->label, 'meta' => (string) $o->socname, 'url' => DOL_URL_ROOT.'/comm/action/card.php?id='.((int) $o->id));
			}
		}

		// own tasks due in the next days or late
		if (isModEnabled('project') && $this->user->hasRight('projet', 'lire')) {
			$sql = "SELECT DISTINCT t.rowid, t.ref, t.label, t.datee, pj.ref as pjref, pj.title as pjtitle".$this->myTasksFrom()
				." AND t.datee IS NOT NULL AND t.datee < '".$soon."' ORDER BY t.datee LIMIT 20";
			foreach ($this->rows($sql) as $o) {
				$d = (int) $this->db->jdate($o->datee);
				$items[] = array('tone' => $this->tone($d), 'date' => $d, 'allday' => true, 'icon' => 'fa-tasks',
					'title' => $langs->trans('FreshuiTodayTaskDue', $o->label), 'meta' => $o->pjref.' · '.$o->pjtitle, 'url' => DOL_URL_ROOT.'/projet/tasks/task.php?id='.((int) $o->rowid).'&withproject=1');
			}
		}

		// proposals that expire within a week or have expired
		if (isModEnabled('propal') && $this->user->hasRight('propal', 'lire')) {
			$sql = "SELECT p.rowid, p.ref, p.fin_validite, s.nom as socname FROM ".$p."propal as p LEFT JOIN ".$p."societe as s ON s.rowid = p.fk_soc"
				." WHERE p.entity IN (".getEntity('propal').") AND p.fk_statut = 1 AND p.fin_validite IS NOT NULL"
				." AND p.fin_validite < '".$this->db->idate($this->todayStart + 8 * 86400)."'".$this->socFilter('p')
				." ORDER BY p.fin_validite LIMIT 10";
			foreach ($this->rows($sql) as $o) {
				$d = (int) $this->db->jdate($o->fin_validite);
				$late = $d < $now;
				$items[] = array('tone' => $late ? 'late' : ($d < $this->todayStart + 3 * 86400 ? 'today' : 'soon'), 'date' => $d, 'allday' => true, 'icon' => 'fa-file-signature',
					'title' => $langs->trans($late ? 'FreshuiTodayProposalExpired' : 'FreshuiTodayProposalExpires', $o->ref), 'meta' => (string) $o->socname,
					'url' => DOL_URL_ROOT.'/comm/propal/card.php?id='.((int) $o->rowid));
			}
		}

		// overdue customer invoices, oldest first
		if (isModEnabled('invoice') && $this->user->hasRight('facture', 'lire')) {
			$sql = "SELECT f.rowid, f.ref, f.date_lim_reglement, f.total_ttc, s.nom as socname FROM ".$p."facture as f LEFT JOIN ".$p."societe as s ON s.rowid = f.fk_soc"
				." WHERE f.entity IN (".getEntity('invoice').") AND f.fk_statut = 1 AND f.paye = 0 AND f.type IN (0, 1, 3)"
				." AND f.date_lim_reglement < '".$this->db->idate($this->todayStart)."'".$this->socFilter('f')
				." ORDER BY f.date_lim_reglement LIMIT 5";
			foreach ($this->rows($sql) as $o) {
				$d = (int) $this->db->jdate($o->date_lim_reglement);
				$days = (int) floor(($this->todayStart - $d) / 86400) + 1;
				$items[] = array('tone' => 'late', 'date' => $d, 'allday' => true, 'icon' => 'fa-file-invoice-dollar',
					'title' => $langs->trans('FreshuiTodayInvoiceOverdue', $o->ref, $days), 'meta' => trim($o->socname.' · '.price((float) $o->total_ttc, 0, $langs, 1, -1, 0, 'auto'), ' ·'),
					'url' => DOL_URL_ROOT.'/compta/facture/card.php?id='.((int) $o->rowid));
			}
		}

		$rank = array('late' => 0, 'today' => 1, 'soon' => 2);
		usort($items, function ($a, $b) use ($rank) {
			return array($rank[$a['tone']], $a['date']) <=> array($rank[$b['tone']], $b['date']);
		});

		return array_slice($items, 0, $limit);
	}

	/**
	 * Urgency of a date: late (before today), today, soon
	 *
	 * @param  int $date Timestamp
	 * @return string
	 */
	private function tone($date)
	{
		if ($date < $this->todayStart) {
			return 'late';
		}
		if ($date < $this->tomorrowStart) {
			return 'today';
		}
		return 'soon';
	}

	/**
	 * Recently changed customer documents and third parties (any user), newest first
	 *
	 * @param  int $limit Max number of lines
	 * @return array<int, array{icon:string, ref:string, meta:string, date:int, url:string}>
	 */
	public function recent($limit = 6)
	{
		$p = $this->db->prefix();
		$parts = array();
		if (isModEnabled('propal') && $this->user->hasRight('propal', 'lire')) {
			$parts[] = "SELECT 'propal' as type, x.rowid, x.ref, x.tms, s.nom as socname FROM ".$p."propal as x LEFT JOIN ".$p."societe as s ON s.rowid = x.fk_soc WHERE x.entity IN (".getEntity('propal').")".$this->socFilter('x');
		}
		if (isModEnabled('order') && $this->user->hasRight('commande', 'lire')) {
			$parts[] = "SELECT 'order' as type, x.rowid, x.ref, x.tms, s.nom as socname FROM ".$p."commande as x LEFT JOIN ".$p."societe as s ON s.rowid = x.fk_soc WHERE x.entity IN (".getEntity('commande').")".$this->socFilter('x');
		}
		if (isModEnabled('invoice') && $this->user->hasRight('facture', 'lire')) {
			$parts[] = "SELECT 'invoice' as type, x.rowid, x.ref, x.tms, s.nom as socname FROM ".$p."facture as x LEFT JOIN ".$p."societe as s ON s.rowid = x.fk_soc WHERE x.entity IN (".getEntity('invoice').")".$this->socFilter('x');
		}
		if (isModEnabled('societe') && $this->user->hasRight('societe', 'lire')) {
			$filter = $this->socFilter('x');
			$filter = str_replace('x.fk_soc', 'x.rowid', $filter);
			$parts[] = "SELECT 'societe' as type, x.rowid, x.nom as ref, x.tms, x.town as socname FROM ".$p."societe as x WHERE x.entity IN (".getEntity('societe').")".$filter;
		}
		if (empty($parts)) {
			return array();
		}
		// each part limited first, so the union stays small on large databases
		$sql = "SELECT * FROM (";
		foreach ($parts as $i => $part) {
			$sql .= ($i ? " UNION ALL " : "")."(".$part." ORDER BY x.tms DESC LIMIT ".((int) $limit).")";
		}
		$sql .= ") as u ORDER BY u.tms DESC LIMIT ".((int) $limit);

		$icons = array('propal' => 'fa-file-signature', 'order' => 'fa-file-alt', 'invoice' => 'fa-file-invoice-dollar', 'societe' => 'fa-building');
		$urls = array('propal' => '/comm/propal/card.php?id=', 'order' => '/commande/card.php?id=', 'invoice' => '/compta/facture/card.php?id=', 'societe' => '/societe/card.php?socid=');
		$out = array();
		foreach ($this->rows($sql) as $o) {
			$out[] = array('icon' => $icons[$o->type], 'ref' => (string) $o->ref, 'meta' => (string) $o->socname, 'date' => (int) $this->db->jdate($o->tms), 'url' => DOL_URL_ROOT.$urls[$o->type].((int) $o->rowid));
		}
		return $out;
	}

	/**
	 * Quick create links the user is allowed to use
	 *
	 * @return array<int, array{icon:string, label:string, url:string}>
	 */
	public function quickLinks()
	{
		global $langs;

		$u = $this->user;
		$links = array();
		if (isModEnabled('propal') && $u->hasRight('propal', 'creer')) {
			$links[] = array('icon' => 'fa-file-signature', 'label' => $langs->trans('FreshuiQuickProposal'), 'url' => DOL_URL_ROOT.'/comm/propal/card.php?action=create&mainmenu=commercial');
		}
		if (isModEnabled('societe') && $u->hasRight('societe', 'creer')) {
			$links[] = array('icon' => 'fa-building', 'label' => $langs->trans('FreshuiQuickThirdparty'), 'url' => DOL_URL_ROOT.'/societe/card.php?action=create&mainmenu=companies');
		}
		if (isModEnabled('invoice') && $u->hasRight('facture', 'creer')) {
			$links[] = array('icon' => 'fa-file-invoice-dollar', 'label' => $langs->trans('FreshuiQuickInvoice'), 'url' => DOL_URL_ROOT.'/compta/facture/card.php?action=create&mainmenu=billing');
		}
		if (isModEnabled('agenda') && $u->hasRight('agenda', 'myactions', 'create')) {
			$links[] = array('icon' => 'fa-calendar-plus', 'label' => $langs->trans('FreshuiQuickEvent'), 'url' => DOL_URL_ROOT.'/comm/action/card.php?action=create&mainmenu=agenda');
		}
		if (isModEnabled('project') && $u->hasRight('projet', 'lire')) {
			$links[] = array('icon' => 'fa-clock', 'label' => $langs->trans('FreshuiQuickTime'), 'url' => DOL_URL_ROOT.'/projet/activity/perweek.php?mainmenu=project');
		}
		if (isModEnabled('order') && $u->hasRight('commande', 'creer')) {
			$links[] = array('icon' => 'fa-file-alt', 'label' => $langs->trans('FreshuiQuickOrder'), 'url' => DOL_URL_ROOT.'/commande/card.php?action=create&mainmenu=commercial');
		}
		return array_slice($links, 0, 6);
	}
}
