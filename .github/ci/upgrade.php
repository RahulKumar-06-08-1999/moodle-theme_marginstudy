<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Check preference and palette continuity across a real plugin upgrade.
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
$admin = get_admin();
if (($argv[1] ?? '') === 'before') {
    if ((int) get_config('theme_marginstudy', 'version') !== 2026122802) {
        throw new RuntimeException('Expected the submitted beta before upgrade.');
    }
    set_config('palette', 'indigo', 'theme_marginstudy');
    set_user_preference('theme_marginstudy_width', 'reading', $admin);
} else {
    if ((int) get_config('theme_marginstudy', 'version') !== 2026123000 ||
            get_config('theme_marginstudy', 'palette') !== 'indigo' ||
            get_user_preferences('theme_marginstudy_width', '', $admin) !== 'reading' ||
            get_config('theme_marginstudy', 'homeenabled')) {
        throw new RuntimeException('The upgrade lost a preference or enabled new homepage panels unexpectedly.');
    }
    set_config('palette', 'pine', 'theme_marginstudy');
}
