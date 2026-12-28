<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Save a signed-in user’s course reading width.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$width = required_param('width', PARAM_ALPHA);
$course = get_course($courseid);
require_login($course, false);
require_sesskey();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isguestuser() || !in_array($width, ['reading', 'full'], true)) {
    throw new \moodle_exception('invalidrequest');
}
set_user_preference('theme_marginstudy_width', $width);
redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
