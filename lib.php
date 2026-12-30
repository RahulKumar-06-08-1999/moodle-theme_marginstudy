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

/** Resolve a local theme file as a Moodle URL, including deployments under a subdirectory. */
function theme_marginstudy_file_url(theme_config $theme, string $area): ?moodle_url {
    global $CFG;
    $url = $theme->setting_file_url($area, $area);
    if (!$url) {
        return null;
    }
    if (str_starts_with($url, '//')) {
        $url = parse_url($CFG->wwwroot, PHP_URL_SCHEME) . ':' . $url;
    }
    return new moodle_url($url);
}

/** Select a core Boost preset or a locally uploaded SCSS preset. */
function theme_marginstudy_main_scss(theme_config $theme): string {
    global $CFG;
    $preset = $theme->settings->presetbase ?? 'default';
    if ($preset === 'custom') {
        $files = get_file_storage()->get_area_files(context_system::instance()->id, 'theme_marginstudy', 'custompreset',
            0, 'id', false);
        if ($files) {
            return reset($files)->get_content();
        }
    }
    if ($preset === 'plain') {
        return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');
    }
    return theme_boost_get_main_scss_content($theme);
}

/** Set the light ink in the compiled Boost preset for widgets without runtime theme support. */
function theme_marginstudy_get_pre_scss(theme_config $theme): string {
    $colours = \theme_marginstudy\local\design::colours($theme->settings, 'light');
    return '$primary: ' . $colours['ink'] . ";\n" . ($theme->settings->scssbefore ?? '');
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
    $background = '';
    if ($image = theme_marginstudy_file_url($theme, 'loginimage')) {
        $url = json_encode($image->out(false), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $background = ".pagelayout-login #page { background: var(--ms-paper) url($url) center / cover no-repeat; }";
    }
    return ":root { $light }\nbody.ms-mode-dark { $dark }\n" .
        "@media (prefers-color-scheme: dark) { body.ms-mode-system { $dark } }\n" .
        file_get_contents(__DIR__ . '/scss/workbook.scss') . "\n" . file_get_contents(__DIR__ . '/scss/design.scss') .
        "\n" . file_get_contents(__DIR__ . '/scss/publishing.scss') . "\n" . $background . "\n" . ($theme->settings->scssafter ?? '');
}

/** Serve only public files uploaded to a supported theme setting in the system context. */
function theme_marginstudy_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $allowed = in_array($filearea, ['headerlogo', 'nightlogo', 'homeimage', 'tabicon', 'loginimage', 'loginlogo', 'h5pstyle'], true)
        || preg_match('/^(?:slide[1-3]|card[1-4])image$/D', $filearea);
    if ($context->contextlevel != CONTEXT_SYSTEM || !$allowed) {
        return false;
    }
    return theme_config::load('marginstudy')->setting_file_serve($filearea, $args, $forcedownload, $options);
}
