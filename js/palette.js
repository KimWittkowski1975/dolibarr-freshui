/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * freshui: Ctrl+K search. Menu entries are filtered in the browser (ajax/menu.php, loaded once), customers,
 * products and documents come from ajax/search.php while typing.
 * Texts and URLs come from data attributes of .fresh-topbar (printed by the menu manager, translated there).
 */
(function () {
	'use strict';

	var MAX_MENU = 50;
	var MAX_MENU_WITH_RECORDS = 6;
	var MIN_LENGTH = 2;
	var DELAY = 200;

	function norm(s) {
		return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
	}

	function score(entry, words) {
		var hay = norm(entry.g + ' ' + entry.t);
		var title = norm(entry.t);
		var s = 0;
		for (var i = 0; i < words.length; i++) {
			var pos = hay.indexOf(words[i]);
			if (pos < 0) {
				return -1;
			}
			s += (title.indexOf(words[i]) === 0 ? 30 : 0) + (title.indexOf(words[i]) >= 0 ? 10 : 0) - pos * 0.01;
		}
		return s - title.length * 0.02;
	}

	function el(tag, cls, text) {
		var e = document.createElement(tag);
		e.className = cls;
		if (text !== undefined) {
			e.textContent = text;
		}
		return e;
	}

	function init() {
		var bar = document.querySelector('.fresh-topbar');
		if (!bar || !bar.getAttribute('data-search-url')) {
			return;
		}
		var entries = null;		// menu entries, null = not loaded yet
		var groups = [];		// records of the current text
		var state = '';			// '' | 'wait' | 'error': state of the record search
		var enterWaits = false;	// Enter was pressed before the records arrived
		var timer = null;
		var request = null;
		var dialog = null;
		var input = null;
		var list = null;
		var options = [];		// selectable rows: {li, url}
		var cursor = 0;

		function text(name) {
			return bar.getAttribute('data-' + name) || '';
		}

		function select(i, scroll) {
			if (!options.length) {
				input.removeAttribute('aria-activedescendant');
				return;
			}
			if (options[cursor]) {
				options[cursor].li.classList.remove('is-active');
				options[cursor].li.setAttribute('aria-selected', 'false');
			}
			cursor = (i + options.length) % options.length;
			options[cursor].li.classList.add('is-active');
			options[cursor].li.setAttribute('aria-selected', 'true');
			input.setAttribute('aria-activedescendant', options[cursor].li.id);
			if (scroll) {
				options[cursor].li.scrollIntoView({ block: 'nearest' });
			}
		}

		function addRow(cls, url, title, sub) {
			var i = options.length;
			var li = el('li', 'fresh-pal-item ' + cls);
			li.id = 'fresh-pal-' + i;
			li.setAttribute('role', 'option');
			li.setAttribute('aria-selected', 'false');
			var a = document.createElement('a');
			a.href = url;
			a.tabIndex = -1;
			a.appendChild(el('span', 'fresh-pal-title', title));
			if (sub) {
				a.appendChild(el('span', 'fresh-pal-group', sub));
			}
			li.appendChild(a);
			li.addEventListener('mousemove', function () {
				if (cursor !== i) {
					select(i, false);
				}
			});
			list.appendChild(li);
			options.push({ li: li, url: url });
		}

		function addHead(label) {
			var li = el('li', 'fresh-pal-head', label);
			li.setAttribute('role', 'presentation');
			list.appendChild(li);
		}

		function addNote(label) {
			var li = el('li', 'fresh-pal-empty', label);
			li.setAttribute('role', 'presentation');
			list.appendChild(li);
		}

		function menuHits(withRecords) {
			var q = norm(input.value.trim());
			var words = q ? q.split(/\s+/) : [];
			var hits = [];
			(entries || []).forEach(function (en) {
				var s = words.length ? score(en, words) : 0;
				if (s >= 0) {
					hits.push({ e: en, s: s });
				}
			});
			if (words.length) {
				hits.sort(function (a, b) { return b.s - a.s; });
			}
			return hits.slice(0, withRecords ? MAX_MENU_WITH_RECORDS : MAX_MENU);
		}

		// keep = keep the selected row (records were added below the menu entries)
		function render(keep) {
			var searching = input.value.trim().length >= MIN_LENGTH;
			var old = keep && options[cursor] ? options[cursor].url : null;
			list.textContent = '';
			options = [];
			cursor = 0;
			var hits = menuHits(searching);
			if (hits.length && searching) {
				addHead(text('menu-label'));
			}
			hits.forEach(function (h) { addRow('', h.e.u, h.e.t, h.e.g); });
			groups.forEach(function (g) {
				addHead(g.label);
				g.items.forEach(function (it) { addRow('fresh-pal-record' + (it.off ? ' is-off' : ''), it.u, it.t, it.s); });
				if (g.more) {
					addRow('fresh-pal-more', g.more, text('more'), '');
				}
			});
			if (state === 'wait') {
				addNote(text('searching'));
			} else if (state === 'error') {
				addNote(text('error'));
			} else if (entries === null) {
				addNote('…');
			} else if (!options.length) {
				addNote(text('empty'));
			}
			var start = 0;
			options.forEach(function (o, i) {
				if (old !== null && o.url === old && start === 0) {
					start = i;
				}
			});
			select(start, start > 0);
		}

		function stopSearch() {
			clearTimeout(timer);
			if (request) {
				request.abort();
				request = null;
			}
			groups = [];
			state = '';
			enterWaits = false;
		}

		// the one record that is meant: the only exact hit, otherwise the only hit at all
		function singleRecord() {
			var all = groups.reduce(function (a, g) { return a.concat(g.items); }, []);
			var exact = all.filter(function (it) { return it.x; });
			return exact.length === 1 ? exact[0] : (all.length === 1 ? all[0] : null);
		}

		function onInput() {
			stopSearch();
			var q = input.value.trim();
			if (q.length >= MIN_LENGTH) {
				state = 'wait';
				timer = setTimeout(function () { load(q); }, DELAY);
			}
			render(false);
		}

		function load(q) {
			var current = new AbortController();
			request = current;
			fetch(text('search-url') + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', signal: current.signal })
				.then(function (r) {
					if (!r.ok) {
						throw new Error('HTTP ' + r.status);
					}
					return r.json();
				})
				.then(function (data) { return Array.isArray(data) ? data : []; })
				.then(function (data) { done(data, ''); }, function () { done([], 'error'); });

			function done(data, newState) {
				if (request !== current) {
					return;		// the text has changed in the meantime
				}
				request = null;
				groups = data;
				state = newState;
				render(true);
				// barcode scanners send Enter right after the text
				var single = enterWaits ? singleRecord() : null;
				if (single) {
					go(single.u);
				}
				enterWaits = false;
			}
		}

		function go(url) {
			window.location.href = url;
		}

		function build() {
			dialog = el('div', 'fresh-pal');
			dialog.setAttribute('role', 'dialog');
			dialog.setAttribute('aria-modal', 'true');
			dialog.setAttribute('aria-label', text('placeholder'));
			var box = el('div', 'fresh-pal-box');
			input = el('input', 'fresh-pal-input noborderfocus');
			input.type = 'search';
			input.placeholder = text('placeholder');
			input.setAttribute('autocomplete', 'off');
			input.setAttribute('role', 'combobox');
			input.setAttribute('aria-expanded', 'true');
			input.setAttribute('aria-controls', 'fresh-pal-list');
			input.setAttribute('aria-label', text('placeholder'));
			list = el('ul', 'fresh-pal-list');
			list.id = 'fresh-pal-list';
			list.setAttribute('role', 'listbox');
			box.appendChild(input);
			box.appendChild(list);
			dialog.appendChild(box);
			document.body.appendChild(dialog);
			dialog.addEventListener('click', function (e) {
				if (e.target === dialog) {
					close();
				}
			});
			input.addEventListener('input', onInput);
			input.addEventListener('keydown', function (e) {
				if (e.isComposing) {
					return;
				}
				if (e.key === 'ArrowDown') {
					e.preventDefault();
					select(cursor + 1, true);
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					select(cursor - 1, true);
				} else if (e.key === 'Enter') {
					e.preventDefault();
					if (options[cursor]) {
						go(options[cursor].url);
					} else if (state === 'wait') {
						enterWaits = true;
					}
				} else if (e.key === 'Escape') {
					close();
				}
			});
		}

		function isOpen() {
			return dialog !== null && dialog.classList.contains('is-open');
		}

		function open() {
			if (!dialog) {
				build();
			}
			stopSearch();
			dialog.classList.add('is-open');
			input.value = '';
			render(false);
			input.focus();
			if (entries === null && text('menu-url')) {
				fetch(text('menu-url'), { credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (data) { entries = Array.isArray(data) ? data : []; render(true); })
					.catch(function () { entries = []; render(true); });
			}
		}

		function close() {
			if (dialog) {
				stopSearch();
				dialog.classList.remove('is-open');
			}
		}

		bar.querySelectorAll('[data-freshui-search]').forEach(function (b) {
			b.addEventListener('click', function (e) {
				e.preventDefault();
				open();
			});
		});
		// capture phase + stop: a freshui.js of a version before 0.4.0 in the browser cache still has its own Ctrl+K
		document.addEventListener('keydown', function (e) {
			if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && (e.key === 'k' || e.key === 'K')) {
				e.preventDefault();
				e.stopImmediatePropagation();
				if (isOpen()) {
					close();
				} else {
					open();
				}
			}
		}, true);
	}

	if (document.readyState !== 'loading') {
		init();
	} else {
		document.addEventListener('DOMContentLoaded', init);
	}
})();
