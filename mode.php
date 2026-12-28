<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Save an appearance preference on this Moodle site.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_sesskey();
$mode = required_param('mode', PARAM_ALPHA);
$returnurl = required_param('returnurl', PARAM_LOCALURL);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($mode, ['site', 'system', 'light', 'dark'], true)) {
    throw new \moodle_exception('invalidrequest');
}
if (isloggedin() && !isguestuser()) {
    if ($mode === 'site') {
        unset_user_preference('theme_marginstudy_mode');
    } else {
        set_user_preference('theme_marginstudy_mode', $mode);
    }
} else {
    $SESSION->theme_marginstudy_mode = $mode;
}
redirect(new moodle_url($returnurl));
