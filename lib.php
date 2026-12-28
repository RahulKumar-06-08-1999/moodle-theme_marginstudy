<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Colour palettes and styles for the workbook layout.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** Return the selected ink and light paper tint for the published palettes. */
function theme_marginstudy_palette(theme_config $theme): array {
    $palettes = ['pine' => ['#184f46', '#e2eee5'], 'indigo' => ['#343c74', '#e8e9f5'],
        'plum' => ['#633e58', '#f1e6ed']];
    return $palettes[$theme->settings->palette ?? 'pine'] ?? $palettes['pine'];
}

/** Set Boost's primary colour before its default variables are evaluated. */
function theme_marginstudy_get_pre_scss(theme_config $theme): string {
    [$ink] = theme_marginstudy_palette($theme);
    return '$primary: ' . $ink . ";\n";
}

/** Append the original theme styles after the parent preset. */
function theme_marginstudy_get_extra_scss(theme_config $theme): string {
    [$ink, $tint] = theme_marginstudy_palette($theme);
    return ":root { --ms-ink: $ink; --ms-tint: $tint; }\n" .
        file_get_contents(__DIR__ . '/scss/workbook.scss');
}
