/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * freshui: sidebar on small screens, appearance menu (mode/look). The Ctrl+K search is in palette.js.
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
	});
})();
