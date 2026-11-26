<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * Look "Graphit": dark graphite sidebar, cool slate content area. Business-like, high contrast navigation.
 */
$side = array(
	'--f-side-bg' => '#1b1f26',
	'--f-side-border' => '#262b34',
	'--f-side-text' => '#b4bbc6',
	'--f-side-strong' => '#f3f4f6',
	'--f-side-muted' => '#8a93a1',
	'--f-side-hover' => 'rgba(255, 255, 255, 0.06)',
	'--f-side-active-bg' => 'color-mix(in srgb, var(--f-accent) 30%, #1b1f26)',
	'--f-side-active-text' => '#ffffff',
	'--f-side-current' => 'rgba(255, 255, 255, 0.09)',
	'--f-side-input' => '#242a33',
);
return array(
	'order' => 20,
	'light' => $side + array(
		'--f-bg' => '#f2f3f5',
		'--f-surface' => '#ffffff',
		'--f-surface-2' => '#f7f8fa',
		'--f-surface-3' => '#eceef2',
		'--f-border' => '#e2e5ea',
		'--f-border-strong' => '#cdd2da',
		'--f-text' => '#0f172a',
		'--f-text-2' => '#475569',
		'--f-text-3' => '#64748b',
		'--f-hover' => 'rgba(15, 23, 42, 0.04)',
	),
	'dark' => array(
		'--f-side-bg' => '#0b0d11',
		'--f-side-border' => '#1c2028',
		'--f-side-input' => '#151920',
		'--f-side-active-bg' => 'color-mix(in srgb, var(--f-accent) 28%, #0b0d11)',
		'--f-bg' => '#111318',
		'--f-surface' => '#181b21',
		'--f-surface-2' => '#1e2229',
		'--f-surface-3' => '#262b33',
	) + $side,
);
