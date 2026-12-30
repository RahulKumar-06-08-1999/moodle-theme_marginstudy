<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Check local asset and style integrations on the disposable acceptance site.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || !getenv('STUDY_WEB')) {
    exit(1);
}
define('CLI_SCRIPT', true);
require getenv('STUDY_WEB') . '/config.php';
if ($CFG->wwwroot !== 'http://127.0.0.1:8000' || $CFG->dataroot !== getenv('RUNNER_TEMP') . '/studydata') {
    exit(1);
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/');
$PAGE->force_theme('marginstudy');
$theme = $PAGE->theme;
$dark = \theme_marginstudy\local\design::colours((object) ['darkheadtext' => '#abc'], 'dark');
if ($dark['headtext'] !== '#aabbcc' || \theme_marginstudy\local\design::contrast_ratio('#ffffff', '#ffffff') !== 1.0 ||
        abs(\theme_marginstudy\local\design::contrast_ratio('#000000', '#ffffff') - 21.0) > 0.00001 ||
        \theme_marginstudy\local\design::contrast_ratio('#777777', '#ffffff') >= 4.5 ||
        \theme_marginstudy\local\design::contrast_ratio('#767676', '#ffffff') < 4.5) {
    throw new RuntimeException('Unexpected contrast at an sRGB reference value or normal-text threshold.');
}
// The real H5P player initialises the embedded H5P library before loading theme styles.
\core_h5p\local\library\autoloader::register();
$renderer = $PAGE->get_renderer('core_h5p');
if (!($renderer instanceof \theme_marginstudy\output\core_h5p_renderer)) {
    throw new RuntimeException('H5P did not resolve the theme renderer.');
}
$fs = get_file_storage();
foreach (['h5pstyle' => ['lesson.css', 'h2 { color: teal; }'],
        'custompreset' => ['test.scss', '/* fixture preset */']] as $area => [$filename, $content]) {
    $fs->create_file_from_string(['contextid' => context_system::instance()->id, 'component' => 'theme_marginstudy',
        'filearea' => $area, 'itemid' => 0, 'filepath' => '/', 'filename' => $filename], $content);
    $theme->settings->{$area} = '/' . $filename;
}
$styles = [];
$renderer->h5p_alter_styles($styles, [], 'iframe');
if (!str_contains(end($styles)->path ?? '', 'h5pstyle')) {
    throw new RuntimeException('H5P style was not appended.');
}
$theme->settings->presetbase = 'custom';
if (theme_marginstudy_main_scss($theme) !== '/* fixture preset */') {
    throw new RuntimeException('Uploaded preset was not selected.');
}
$theme->settings->presetbase = 'plain';
if (theme_marginstudy_main_scss($theme) !== file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss')) {
    throw new RuntimeException('Plain Boost preset was not selected.');
}
