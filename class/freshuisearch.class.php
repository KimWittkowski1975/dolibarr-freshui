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
 * \file    freshui/class/freshuisearch.class.php
 * \ingroup freshui
 * \brief   Search for customers, products and documents for the Ctrl+K palette (read only)
 *
 * Every query checks the module, the right of the user, the entity (getEntity) and the restriction
 * to own customers for users without the right "see all customers", like the lists of the core.
 */

/**
 * Data provider of the Ctrl+K search
 */
class FreshuiSearch
{
	/** Hits shown per group */
	const LIMIT = 5;

	/** Shortest search text */
	const MINLENGTH = 2;

	/** @var DoliDB */
	public $db;

	/** @var User */
	public $user;

	/** @var string Last SQL error */
	public $error = '';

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
	}

	/**
	 * Search everything the user may read
	 *
	 * @param  string $q Search text
	 * @return array<int, array{key:string, label:string, items:array<int, array{t:string, s:string, u:string, off:int, x:int}>, more:string}> Groups with at least one hit
	 */
	public function search($q)
	{
		$q = trim($q);
		if (dol_strlen($q) < self::MINLENGTH || !$this->isSafeForDriver($q)) {
			return array();
		}
		$groups = array_merge(array($this->thirdparties($q), $this->products($q)), $this->documents($q));

		return array_values(array_filter($groups, function ($g) {
			return !empty($g['items']);
		}));
	}

	/**
	 * The PostgreSQL driver of Dolibarr rewrites MySQL syntax in the whole query, also inside quoted values, so
	 * escape() does not protect against a search text that contains such syntax. These texts find nothing there.
	 *
	 * @param  string $q Search text
	 * @return bool
	 */
	private function isSafeForDriver($q)
	{
		if ($this->db->type !== 'pgsql') {
			return true;
		}
		return !preg_match('/(alter|create|drop)[\W_]*table|group_concat|string_agg/i', $q);
	}

	/**
	 * SQL restriction to the third parties the user may see (empty when he sees all)
	 *
	 * @param  string $field Column with the third party id
	 * @return string
	 */
	private function socFilter($field)
	{
		if (!empty($this->user->socid)) {
			return " AND ".$field." = ".((int) $this->user->socid);
		}
		if (!$this->user->hasRight('societe', 'client', 'voir')) {
			return " AND EXISTS (SELECT 1 FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = ".$field." AND sc.fk_user = ".((int) $this->user->id).")";
		}
		return '';
	}

	/**
	 * SQL sort expression: exact hits first, then hits at the beginning, then the rest
	 *
	 * @param  string[] $fields Columns
	 * @param  string   $q      Search text
	 * @return string
	 */
	private function rank($fields, $q)
	{
		$exact = array();
		$start = array();
		foreach ($fields as $f) {
			$exact[] = $f." = '".$this->db->escape($q)."'";
			$start[] = $f." LIKE '".$this->db->escape($this->db->escapeforlike($q))."%'";
		}
		return "CASE WHEN ".implode(' OR ', $exact)." THEN 0 WHEN ".implode(' OR ', $start)." THEN 1 ELSE 2 END";
	}

	/**
	 * Run a query and return the rows ([] on error, logged). One row more than shown tells if there are more hits.
	 *
	 * @param  string $sql SQL without limit
	 * @return array<int, stdClass>
	 */
	private function rows($sql)
	{
		$out = array();
		$res = $this->db->query($sql.$this->db->plimit(self::LIMIT + 1));
		if (!$res) {
			$this->error = $this->db->lasterror();
			dol_syslog('freshui search: '.$this->error, LOG_ERR);
			return $out;
		}
		while ($obj = $this->db->fetch_object($res)) {
			$out[] = $obj;
		}
		$this->db->free($res);
		return $out;
	}

	/**
	 * Build a group
	 *
	 * @param  string               $key   Key of the group
	 * @param  string               $label Title
	 * @param  array<int, stdClass> $rows  Rows of rows()
	 * @param  callable             $map   Turns a row into array(title, array of subtitle parts, relative url, inactive)
	 * @param  string               $list  Relative URL of the core list
	 * @param  string               $q     Search text
	 * @return array{key:string, label:string, items:array<int, array{t:string, s:string, u:string, off:int, x:int}>, more:string}
	 */
	private function group($key, $label, $rows, $map, $list, $q)
	{
		$items = array();
		foreach (array_slice($rows, 0, self::LIMIT) as $row) {
			list($title, $parts, $url, $off) = $map($row);
			$items[] = array(
				't' => dol_string_nohtmltag((string) $title),
				's' => dol_string_nohtmltag(implode(' · ', array_filter(array_map('strval', $parts), 'strlen'))),
				'u' => DOL_URL_ROOT.$url,
				'off' => $off ? 1 : 0,
				'x' => (int) $row->hitrank === 0 ? 1 : 0,
			);
		}
		$more = count($rows) > self::LIMIT ? DOL_URL_ROOT.$list.(strpos($list, '?') === false ? '?' : '&').'search_all='.urlencode($q) : '';

		return array('key' => $key, 'label' => $label, 'items' => $items, 'more' => $more);
	}

	/**
	 * Customers, prospects and suppliers
	 *
	 * @param  string $q Search text
	 * @return array{}|array{key:string, label:string, items:array<int, array{t:string, s:string, u:string, off:int, x:int}>, more:string}
	 */
	private function thirdparties($q)
	{
		global $langs;

		if (!isModEnabled('societe') || !$this->user->hasRight('societe', 'lire')) {
			return array();
		}
		$rank = $this->rank(array('s.nom', 's.name_alias', 's.code_client', 's.code_fournisseur'), $q);
		$sql = "SELECT s.rowid, s.nom, s.name_alias, s.code_client, s.code_fournisseur, s.client, s.fournisseur, s.town, s.status, ".$rank." as hitrank";
		$sql .= " FROM ".$this->db->prefix()."societe as s WHERE s.entity IN (".getEntity('societe').")";
		$sql .= natural_search(array('s.nom', 's.name_alias', 's.code_client', 's.code_fournisseur', 's.email', 's.phone', 's.town', 's.zip'), $q);
		$sql .= $this->socFilter('s.rowid');
		if (!$this->user->hasRight('fournisseur', 'lire')) {
			$sql .= " AND (s.fournisseur <> 1 OR s.client <> 0)";
		}
		$sql .= " ORDER BY CASE WHEN (".$rank.") = 0 THEN 0 ELSE 1 END, s.status DESC, ".$rank.", s.nom, s.rowid";

		return $this->group('thirdparty', $langs->transnoentities('ThirdParties'), $this->rows($sql), function ($o) use ($langs) {
			$types = array();
			if (in_array((int) $o->client, array(1, 3), true)) {
				$types[] = $langs->transnoentities('Customer');
			}
			if (in_array((int) $o->client, array(2, 3), true)) {
				$types[] = $langs->transnoentities('Prospect');
			}
			if ((int) $o->fournisseur) {
				$types[] = $langs->transnoentities('Supplier');
			}
			return array(
				$o->nom.($o->name_alias ? ' ('.$o->name_alias.')' : ''),
				array($o->code_client ? $o->code_client : $o->code_fournisseur, implode(', ', $types), $o->town),
				'/societe/card.php?socid='.((int) $o->rowid),
				!$o->status,
			);
		}, '/societe/list.php', $q);
	}

	/**
	 * Products and services, also by barcode and by the reference of the supplier
	 *
	 * @param  string $q Search text
	 * @return array{}|array{key:string, label:string, items:array<int, array{t:string, s:string, u:string, off:int, x:int}>, more:string}
	 */
	private function products($q)
	{
		global $langs;

		$canProduct = isModEnabled('product') && $this->user->hasRight('produit', 'lire');
		$canService = isModEnabled('service') && $this->user->hasRight('service', 'lire');
		if (!$canProduct && !$canService) {
			return array();
		}
		$rank = $this->rank(array('p.ref', 'p.barcode', 'p.label'), $q);
		$sql = "SELECT p.rowid, p.ref, p.label, p.fk_product_type, p.tosell, p.tobuy, ".$rank." as hitrank";
		$sql .= " FROM ".$this->db->prefix()."product as p WHERE p.entity IN (".getEntity('product').")";
		if (!$canProduct || !$canService) {
			$sql .= " AND p.fk_product_type = ".($canProduct ? 0 : 1);
		}
		$sql .= " AND (".natural_search(array('p.ref', 'p.label', 'p.barcode'), $q, 0, 1);
		if ($this->user->hasRight('fournisseur', 'lire')) {
			$sql .= " OR EXISTS (SELECT 1 FROM ".$this->db->prefix()."product_fournisseur_price as pfp WHERE pfp.fk_product = p.rowid";
			$sql .= " AND pfp.entity IN (".getEntity('productsupplierprice').")".natural_search('pfp.ref_fourn', $q).")";
		}
		$sql .= ")";
		$sql .= " ORDER BY CASE WHEN (".$rank.") = 0 THEN 0 ELSE 1 END, CASE WHEN p.tosell = 1 OR p.tobuy = 1 THEN 0 ELSE 1 END, ".$rank.", p.ref, p.rowid";

		return $this->group('product', $langs->transnoentities($canProduct && $canService ? 'ProductsAndServices' : ($canProduct ? 'Products' : 'Services')), $this->rows($sql), function ($o) use ($langs) {
			return array(
				$o->ref.($o->label ? ' – '.$o->label : ''),
				array($langs->transnoentities((int) $o->fk_product_type === 1 ? 'Service' : 'Product')),
				'/product/card.php?id='.((int) $o->rowid),
				!$o->tosell && !$o->tobuy,
			);
		}, '/product/list.php', $q);
	}

	/**
	 * Sales and purchase documents by reference or reference of the partner; with several words also by company name
	 *
	 * @param  string $q Search text
	 * @return array<int, array{key:string, label:string, items:array<int, array{t:string, s:string, u:string, off:int, x:int}>, more:string}>
	 */
	private function documents($q)
	{
		global $conf, $langs;

		$u = $this->user;
		// hasRight('supplier_order', 'lire') only checks the general supplier right without MAIN_USE_NEW_SUPPLIERMOD
		$supplierOrder = $u->hasRight('fournisseur', 'commande', 'lire');
		$supplierInvoice = $u->hasRight('fournisseur', 'facture', 'lire');
		// key => allowed, table, entity key, reference columns, date column, amount column, card, list, label
		$types = array(
			'propal' => array(isModEnabled('propal') && $u->hasRight('propal', 'lire'), 'propal', 'propal', array('ref', 'ref_client'), 'datep', 'total_ttc', '/comm/propal', 'Proposals'),
			'order' => array(isModEnabled('order') && $u->hasRight('commande', 'lire'), 'commande', 'commande', array('ref', 'ref_client'), 'date_commande', 'total_ttc', '/commande', 'CustomersOrders'),
			'shipment' => array(isModEnabled('shipping') && $u->hasRight('expedition', 'lire'), 'expedition', 'expedition', array('ref', 'ref_customer', 'tracking_number'), 'date_creation', '', '/expedition', 'Shipments'),
			'invoice' => array(isModEnabled('invoice') && $u->hasRight('facture', 'lire'), 'facture', 'invoice', array('ref', 'ref_client'), 'datef', 'total_ttc', '/compta/facture', 'BillsCustomers'),
			'supplier_proposal' => array(isModEnabled('supplier_proposal') && $u->hasRight('supplier_proposal', 'lire'), 'supplier_proposal', 'supplier_proposal', array('ref'), 'datec', 'total_ttc', '/supplier_proposal', 'SupplierProposals'),
			'supplier_order' => array(isModEnabled('supplier_order') && $supplierOrder, 'commande_fournisseur', 'supplier_order', array('ref', 'ref_supplier'), 'date_commande', 'total_ttc', '/fourn/commande', 'SuppliersOrders'),
			'supplier_invoice' => array(isModEnabled('supplier_invoice') && $supplierInvoice, 'facture_fourn', 'facture_fourn', array('ref', 'ref_supplier'), 'datef', 'total_ttc', '/fourn/facture', 'BillsSuppliers'),
		);
		$groups = array();
		foreach ($types as $key => $type) {
			list($allowed, $table, $entity, $refs, $date, $amount, $path, $label) = $type;
			if (!$allowed) {
				continue;
			}
			$fields = array_map(function ($c) {
				return 't.'.$c;
			}, $refs);
			$rank = $this->rank($fields, $q);
			$sql = "SELECT t.rowid, t.ref, ".(isset($fields[1]) ? $fields[1] : "''")." as ref2, t.".$date." as docdate, ".($amount ? "t.".$amount : "NULL")." as amount, s.nom, ".$rank." as hitrank";
			$sql .= " FROM ".$this->db->prefix().$table." as t INNER JOIN ".$this->db->prefix()."societe as s ON s.rowid = t.fk_soc";
			$sql .= " WHERE t.entity IN (".getEntity($entity).")".$this->socFilter('t.fk_soc');
			// one word only searches references: a company name alone would fill the list with its documents
			$sql .= natural_search(preg_match('/\s/', $q) ? array_merge($fields, array('s.nom', 's.name_alias')) : $fields, $q);
			$sql .= " ORDER BY ".$rank.", t.rowid DESC";

			$groups[] = $this->group($key, $langs->transnoentities($label), $this->rows($sql), function ($o) use ($langs, $conf, $path) {
				return array(
					$o->ref.($o->ref2 ? ' ('.$o->ref2.')' : ''),
					array($o->nom, $o->docdate ? dol_print_date($this->db->jdate($o->docdate), 'day', 'tzuserrel') : '', $o->amount === null ? '' : price($o->amount, 0, $langs, 1, -1, 2, $conf->currency)),
					$path.'/card.php?id='.((int) $o->rowid),
					false,
				);
			}, $path.'/list.php', $q);
		}

		return $groups;
	}
}
