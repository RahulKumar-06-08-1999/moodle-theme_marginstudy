<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Inherit Boost layouts and retain Moodle course navigation and edit controls.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$THEME->name = 'marginstudy';
$THEME->parents = ['boost'];
if (in_array($THEME->settings->loginlayout ?? 'default', ['card', 'split'], true)) {
    $THEME->layouts['login'] = ['file' => 'signin.php', 'regions' => [], 'options' => ['langmenu' => true]];
}
$THEME->sheets = [];
$THEME->scss = static function($theme) {
    return theme_marginstudy_main_scss($theme);
};
$THEME->prescsscallback = 'theme_marginstudy_get_pre_scss';
$THEME->extrascsscallback = 'theme_marginstudy_get_extra_scss';
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->usescourseindex = (bool) ($THEME->settings->showindex ?? true);
$THEME->haseditswitch = true;
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->activityheaderconfig = ['notitle' => true];
