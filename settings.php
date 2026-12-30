<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Appearance, branding, homepage and catalogue settings.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Core initially hides each theme settings page until its theme opts into the administration tree.
$settings->hidden = false;
$ADMIN->add('reports', new admin_externalpage('theme_marginstudy_insights', get_string('insights', 'theme_marginstudy'),
    new moodle_url('/theme/marginstudy/insights.php'), 'moodle/site:config'));
if ($ADMIN->fulltree) {
    $component = 'theme_marginstudy';
    $prefix = $component . '/';
    $label = static fn($key) => get_string($key, 'theme_marginstudy');
    $add = static function($setting) use ($settings) {
        $setting->set_updatedcallback('theme_reset_all_caches');
        $settings->add($setting);
    };
    $add(new admin_setting_configselect($prefix . 'palette', $label('palette'), $label('palette_help'), 'pine',
        ['pine' => $label('pine'), 'indigo' => $label('indigo'), 'plum' => $label('plum')]));
    $add(new admin_setting_configselect($prefix . 'defaultmode', $label('defaultmode'), '', 'system',
        ['system' => $label('modesystem'), 'light' => $label('modelight'), 'dark' => $label('modedark')]));
    $files = ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp'], 'maxbytes' => 4194304];
    $add(new admin_setting_configstoredfile($prefix . 'headerlogo', $label('headerlogo'), $label('headerlogo_help'),
        'headerlogo', 0, $files));

    $add(new admin_setting_configstoredfile($prefix . 'nightlogo', $label('nightlogo'), $label('nightlogo_help'),
        'nightlogo', 0, $files));

    $settings->add(new admin_setting_heading($prefix . 'homedesign', $label('homedesign'), $label('homedesign_help')));
    $add(new admin_setting_configcheckbox($prefix . 'homeenabled', $label('homeenabled'), '', 0));
    $add(new admin_setting_configselect($prefix . 'homelayout', $label('homelayout'), '', 'stack',
        ['stack' => $label('homestack'), 'columns' => $label('homecolumns')]));
    $options = [];
    foreach (['none', 'hero', 'categories', 'search', 'one', 'two', 'slides', 'cards', 'faq', 'numbers', 'courses'] as $panel) {
        $options[$panel] = $label('panel' . $panel);
    }
    foreach (array_pad(['hero', 'search', 'categories'], 10, 'none') as $index => $default) {
        $slot = $index + 1;
        $add(new admin_setting_configselect($prefix . 'slot' . $slot, get_string('homeslot', $component, $slot),
            '', $default, $options));
    }
    $add(new admin_setting_configtext($prefix . 'hometitle', $label('hometitle'), '', '', PARAM_TEXT));
    $add(new admin_setting_configtextarea($prefix . 'homeintro', $label('homeintro'), '', '', PARAM_TEXT));
    $add(new admin_setting_configstoredfile($prefix . 'homeimage', $label('homeimage'), $label('homeimage_help'),
        'homeimage', 0, $files));
    $add(new admin_setting_configtext($prefix . 'homeimagealt', $label('homeimagealt'),
        $label('imagealthelp'), '', PARAM_TEXT));
    foreach (['one', 'two'] as $key) {
        $add(new admin_setting_configtext($prefix . 'title' . $key, $label('title' . $key), '', '', PARAM_TEXT));
        $add(new admin_setting_confightmleditor($prefix . 'content' . $key, $label('content' . $key),
            $label('content_help'), ''));
    }

    $settings->add(new admin_setting_heading($prefix . 'cataloguesettings', $label('categoryheading'), ''));
    $add(new admin_setting_configmultiselect($prefix . 'homecategories', $label('homecategories'), $label('homecategories_help'),
        [], \core_course_category::make_categories_list()));
    $add(new admin_setting_configcheckbox($prefix . 'categorypages', $label('categorypages'), '', 1));
    $add(new admin_setting_configselect($prefix . 'categorylayout', $label('categorylayout'), '', 'grid',
        ['grid' => $label('grid'), 'list' => $label('list')]));
    $add(new admin_setting_configselect($prefix . 'categorylimit', $label('categorylimit'), '', '6',
        [3 => '3', 6 => '6', 12 => '12', 24 => '24']));

    require(__DIR__ . '/settings/publishing.php');

    foreach (['light', 'dark'] as $mode) {
        $settings->add(new \theme_marginstudy\admin\palette_heading($mode));
        foreach (\theme_marginstudy\local\design::colours(null, $mode) as $key => $default) {
            $add(new \theme_marginstudy\admin\hex_colour($prefix . $mode . $key, $label('colour' . $key), '', '', null, false));
        }
    }
}
