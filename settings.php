<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Theme settings for site administrators.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $setting = new admin_setting_configselect('theme_marginstudy/palette', get_string('palette', 'theme_marginstudy'),
        get_string('palette_help', 'theme_marginstudy'), 'pine',
        ['pine' => get_string('pine', 'theme_marginstudy'), 'indigo' => get_string('indigo', 'theme_marginstudy'),
            'plum' => get_string('plum', 'theme_marginstudy')]);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $settings->add($setting);
}
