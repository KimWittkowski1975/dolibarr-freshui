/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * freshui: sidebar on small screens, appearance menu (mode/look), Ctrl+K menu palette.
 * Loaded on every page (module_parts js) but does nothing unless the fresh top bar is on the page.
 * Texts and URLs come from data attributes of .fresh-topbar (printed by the menu manager, translated there).
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		var bar = document.querySelector('.fresh-topbar');
		if (!bar) {
			return;
		}
		var body = document.body;
		var root = document.documentElement;

		// ------------------------------------------------ sidebar (small screens): eldy's body.sidebar-collapse = closed
		var burger = bar.querySelector('.fresh-burger');
		if (burger) {
			burger.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				body.classList.toggle('sidebar-collapse');
				burger.setAttribute('aria-expanded', body.classList.contains('sidebar-collapse') ? 'false' : 'true');
			});
		}
		document.addEventListener('click', function (e) {
			if (window.innerWidth > 900 || body.classList.contains('sidebar-collapse')) {
				return;
			}
			if (!e.target.closest('.side-nav') && !e.target.closest('.fresh-burger')) {
				body.classList.add('sidebar-collapse');
				if (burger) {
					burger.setAttribute('aria-expanded', 'false');
				}
			}
		});
		if (window.innerWidth <= 900) {
			body.classList.add('sidebar-collapse');
		}

		// ------------------------------------------------ sidebar keeps its scroll position across page loads
		// every menu click loads a new page and the sidebar (own scroll area) would start at the top again
		var side = document.querySelector('.side-nav');
		if (side) {
			var scrollKey = 'freshui.sidescroll';
			var saved = null;
			try {
				saved = sessionStorage.getItem(scrollKey);
			} catch (err) {
				saved = null;
			}
			if (saved !== null && !isNaN(parseInt(saved, 10))) {
				side.scrollTop = parseInt(saved, 10);
			}
			// the current entry must be visible (page opened by link, bookmark or Ctrl+K: no or unrelated position)
			var cur = side.querySelector('.fresh-sub-item.is-current > a') || side.querySelector('.fresh-area.is-active > .fresh-area-link');
			if (cur) {
				var sr = side.getBoundingClientRect();
				var cr = cur.getBoundingClientRect();
				if (cr.top < sr.top || cr.bottom > sr.bottom) {
					cur.scrollIntoView({ block: 'center' });
				}
			}
			var saveScroll = function () {
				try {
					sessionStorage.setItem(scrollKey, String(Math.round(side.scrollTop)));
				} catch (err) {
					// private mode or storage blocked: the sidebar simply starts at the top
				}
			};
			side.addEventListener('click', saveScroll, true);
			window.addEventListener('pagehide', saveScroll);
		}

		// ------------------------------------------------ appearance menu: apply at once, save in the background
		var appear = bar.querySelector('.fresh-appear');
		if (appear) {
			var appearBtn = appear.querySelector('.fresh-appear-btn');
			var panel = appear.querySelector('.fresh-appear-panel');
			var setOpen = function (on) {
				panel.hidden = !on;
				appearBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
			};
			appearBtn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				setOpen(panel.hidden);
			});
			document.addEventListener('click', function (e) {
				if (!panel.hidden && !e.target.closest('.fresh-appear')) {
					setOpen(false);
				}
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && !panel.hidden) {
					setOpen(false);
					appearBtn.focus();
				}
			});
			panel.querySelectorAll('[data-freshui-pref]').forEach(function (a) {
				a.addEventListener('click', function (e) {
					e.preventDefault();
					var pref = a.getAttribute('data-freshui-pref');
					root.setAttribute(pref === 'mode' ? 'data-fresh-mode' : 'data-fresh-look', a.getAttribute('data-value'));
					panel.querySelectorAll('[data-freshui-pref="' + pref + '"]').forEach(function (o) {
						o.classList.toggle('is-on', o === a);
						o.setAttribute('aria-checked', o === a ? 'true' : 'false');
					});
					fetch(a.getAttribute('href') + '&format=json', { credentials: 'same-origin' }).catch(function () {});
				});
			});
		}

		// ------------------------------------------------ Ctrl+K palette
		var menuUrl = bar.getAttribute('data-menu-url');
		var entries = null;
		var dialog = null;
		var input = null;
		var list = null;
		var hits = [];
		var cursor = 0;

		function norm(s) {
			return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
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

		function render() {
			var q = norm(input.value.trim());
			var words = q ? q.split(/\s+/) : [];
			hits = [];
			(entries || []).forEach(function (en) {
				var s = words.length ? score(en, words) : 0;
				if (s >= 0) {
					hits.push({ e: en, s: s });
				}
			});
			if (words.length) {
				hits.sort(function (a, b) { return b.s - a.s; });
			}
			hits = hits.slice(0, 50);
			cursor = 0;
			list.textContent = '';
			if (entries === null) {
				var load = document.createElement('li');
				load.className = 'fresh-pal-empty';
				load.textContent = '…';
				list.appendChild(load);
				return;
			}
			if (!hits.length) {
				var none = document.createElement('li');
				none.className = 'fresh-pal-empty';
				none.textContent = bar.getAttribute('data-empty') || '';
				list.appendChild(none);
				return;
			}
			hits.forEach(function (h, i) {
				var li = document.createElement('li');
				li.setAttribute('role', 'option');
				li.className = 'fresh-pal-item' + (i === 0 ? ' is-active' : '');
				var a = document.createElement('a');
				a.href = h.e.u;
				var t = document.createElement('span');
				t.className = 'fresh-pal-title';
				t.textContent = h.e.t;
				var g = document.createElement('span');
				g.className = 'fresh-pal-group';
				g.textContent = h.e.g;
				a.appendChild(t);
				a.appendChild(g);
				li.appendChild(a);
				li.addEventListener('mousemove', function () { move(i - cursor); });
				list.appendChild(li);
			});
		}

		function move(delta) {
			var items = list.querySelectorAll('.fresh-pal-item');
			if (!items.length) {
				return;
			}
			items[cursor].classList.remove('is-active');
			cursor = (cursor + delta + items.length) % items.length;
			items[cursor].classList.add('is-active');
			items[cursor].scrollIntoView({ block: 'nearest' });
		}

		function build() {
			dialog = document.createElement('div');
			dialog.className = 'fresh-pal';
			dialog.setAttribute('role', 'dialog');
			dialog.setAttribute('aria-modal', 'true');
			var box = document.createElement('div');
			box.className = 'fresh-pal-box';
			input = document.createElement('input');
			input.type = 'search';
			input.className = 'fresh-pal-input';
			input.placeholder = bar.getAttribute('data-placeholder') || '';
			input.setAttribute('autocomplete', 'off');
			list = document.createElement('ul');
			list.className = 'fresh-pal-list';
			list.setAttribute('role', 'listbox');
			box.appendChild(input);
			box.appendChild(list);
			dialog.appendChild(box);
			body.appendChild(dialog);
			dialog.addEventListener('click', function (e) {
				if (e.target === dialog) {
					close();
				}
			});
			input.addEventListener('input', render);
			input.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowDown') {
					e.preventDefault();
					move(1);
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					move(-1);
				} else if (e.key === 'Enter') {
					e.preventDefault();
					if (hits[cursor]) {
						window.location.href = hits[cursor].e.u;
					}
				} else if (e.key === 'Escape') {
					close();
				}
			});
		}

		function open() {
			if (!dialog) {
				build();
			}
			dialog.classList.add('is-open');
			input.value = '';
			render();
			input.focus();
			if (entries === null && menuUrl) {
				fetch(menuUrl, { credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (data) { entries = Array.isArray(data) ? data : []; render(); })
					.catch(function () { entries = []; render(); });
			}
		}

		function close() {
			if (dialog) {
				dialog.classList.remove('is-open');
			}
		}

		bar.querySelectorAll('[data-freshui-cmdk]').forEach(function (b) {
			b.addEventListener('click', function (e) {
				e.preventDefault();
				open();
			});
		});
		document.addEventListener('keydown', function (e) {
			if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) {
				e.preventDefault();
				if (dialog && dialog.classList.contains('is-open')) {
					close();
				} else {
					open();
				}
			}
		});
	});
})();
