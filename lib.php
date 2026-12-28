<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Theme colours and public branding files.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** Set the light ink in the compiled Boost preset for widgets without runtime theme support. */
function theme_marginstudy_get_pre_scss(theme_config $theme): string {
    $colours = \theme_marginstudy\local\design::colours($theme->settings, 'light');
    return '$primary: ' . $colours['ink'] . ";\n";
}

/** Supply runtime tokens for the browser preference and explicit account overrides. */
function theme_marginstudy_get_extra_scss(theme_config $theme): string {
    $light = \theme_marginstudy\local\design::variables($theme->settings, 'light');
    $dark = \theme_marginstudy\local\design::variables($theme->settings, 'dark');
    $nightlogo = $theme->setting_file_url('nightlogo', 'nightlogo');
    if ($nightlogo) {
        $url = json_encode($nightlogo, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $dark .= "--ms-night-logo: url($url);";
    }
    return ":root { $light }\nbody.ms-mode-dark { $dark }\n" .
        "@media (prefers-color-scheme: dark) { body.ms-mode-system { $dark } }\n" .
        file_get_contents(__DIR__ . '/scss/workbook.scss') . "\n" . file_get_contents(__DIR__ . '/scss/design.scss');
}

/** Serve only public files uploaded to a supported theme setting in the system context. */
function theme_marginstudy_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, ['headerlogo', 'nightlogo', 'homeimage'], true)) {
        return false;
    }
    return theme_config::load('marginstudy')->setting_file_serve($filearea, $args, $forcedownload, $options);
}
