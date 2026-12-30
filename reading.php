<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Save personal reading preferences from the course page.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course, false);
require_sesskey();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isguestuser() || $courseid == SITEID) {
    throw new moodle_exception('invalidrequest');
}

$size = optional_param('textsize', 100, PARAM_INT);
if (!in_array($size, [100, 115, 130, 150], true)) {
    throw new moodle_exception('invalidrequest');
}
$reset = optional_param('resetreading', false, PARAM_BOOL);
$options = ['textsize' => $size, 'spacing' => optional_param('spacing', 0, PARAM_BOOL),
    'underline' => optional_param('underline', 0, PARAM_BOOL)];
foreach ($options as $key => $value) {
    $preference = 'theme_marginstudy_' . $key;
    if ($reset || $value == ($key === 'textsize' ? 100 : 0)) {
        unset_user_preference($preference);
    } else {
        set_user_preference($preference, $value);
    }
}
redirect(new moodle_url('/course/view.php', ['id' => $courseid]),
    get_string($reset ? 'readingreset' : 'readingsaved', 'theme_marginstudy'), null,
    \core\output\notification::NOTIFY_SUCCESS);
