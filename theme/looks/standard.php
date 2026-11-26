<?php
/* Copyright (C) 2026 Kim Wittkowski <kim@wittkowski-it.de>
 * License: GPL-3.0-or-later
 *
 * Look "Standard": neutral cool greys, light sidebar.
 * A look file returns colour tokens for light and dark mode. Tokens missing in another look fall back to these.
 * New look = new file in this folder + lang key FreshuiLook_<name>.
 */
return array(
	'order' => 10,
	'light' => array(
		'--f-bg' => '#f5f6f8',
		'--f-surface' => '#ffffff',
		'--f-surface-2' => '#f9fafb',
		'--f-surface-3' => '#f1f3f6',
		'--f-border' => '#e6e8ec',
		'--f-border-strong' => '#d2d6dc',
		'--f-text' => '#111827',
		'--f-text-2' => '#4b5563',
		'--f-text-3' => '#6b7280',
		'--f-hover' => 'rgba(17, 24, 39, 0.04)',
		'--f-accent-text' => 'color-mix(in srgb, var(--f-accent) 88%, #000000)',
		'--f-accent-soft' => 'color-mix(in srgb, var(--f-accent) 10%, var(--f-surface))',
		'--f-success' => '#15803d',
		'--f-warning' => '#b45309',
		'--f-danger' => '#b91c1c',
		'--f-success-soft' => '#e8f5ec',
		'--f-warning-soft' => '#fdf3e2',
		'--f-danger-soft' => '#fdecec',
		'--f-shadow' => '0 1px 2px rgba(16, 24, 40, 0.05), 0 1px 3px rgba(16, 24, 40, 0.06)',
		'--f-shadow-lg' => '0 12px 32px rgba(16, 24, 40, 0.14)',
		'color-scheme' => 'light',
	),
	'dark' => array(
		'--f-bg' => '#0f1115',
		'--f-surface' => '#171a21',
		'--f-surface-2' => '#1d212a',
		'--f-surface-3' => '#252a35',
		'--f-border' => '#2a2f3a',
		'--f-border-strong' => '#3a4150',
		'--f-text' => '#e6e8ec',
		'--f-text-2' => '#b3b9c4',
		'--f-text-3' => '#8a919e',
		'--f-hover' => 'rgba(255, 255, 255, 0.05)',
		'--f-accent-text' => 'color-mix(in srgb, var(--f-accent) 65%, #ffffff)',
		'--f-accent-soft' => 'color-mix(in srgb, var(--f-accent) 22%, var(--f-surface))',
		'--f-success' => '#4ade80',
		'--f-warning' => '#fbbf24',
		'--f-danger' => '#f87171',
		'--f-success-soft' => 'rgba(74, 222, 128, 0.14)',
		'--f-warning-soft' => 'rgba(251, 191, 36, 0.14)',
		'--f-danger-soft' => 'rgba(248, 113, 113, 0.14)',
		'--f-shadow' => '0 1px 2px rgba(0, 0, 0, 0.4)',
		'--f-shadow-lg' => '0 10px 30px rgba(0, 0, 0, 0.5)',
		'color-scheme' => 'dark',
	),
);
