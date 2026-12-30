<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Optional branded layout for the Moodle sign-in screen.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($PAGE->pagetype !== 'login-index') {
    require $CFG->dirroot . '/theme/boost/layout/login.php';
    return;
}

$branding = $PAGE->theme->settings;
$title = trim($branding->logintitle ?? '');
$logo = theme_marginstudy_file_url($PAGE->theme, 'loginlogo');
// Boost 5.2 displays the site's authentication instructions outside the native form.
$instructions = $CFG->branch >= 502 && !empty($CFG->auth_instructions)
    ? format_text($CFG->auth_instructions, FORMAT_MOODLE, ['context' => context_system::instance()]) : '';

echo $OUTPUT->render_from_template('theme_marginstudy/signin', [
    'output' => $OUTPUT,
    'bodyattributes' => $OUTPUT->body_attributes(),
    'split' => $branding->loginlayout === 'split',
    'title' => $title !== '' ? $title : format_string($SITE->fullname, true,
        ['context' => context_system::instance(), 'escape' => false]),
    'welcome' => trim($branding->loginwelcome ?? ''),
    'logo' => $logo ? $logo->out(false) : '',
    'instructions' => $instructions,
]);
