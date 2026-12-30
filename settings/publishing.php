<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Site home publishing, identity and navigation settings.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$settings->add(new admin_setting_heading($prefix . 'identitysection', $label('identitysection'), ''));
$add(new admin_setting_configstoredfile($prefix . 'tabicon', $label('tabicon'), '', 'tabicon', 0, $files));
$add(new admin_setting_configselect($prefix . 'fontstyle', $label('fontstyle'), '', 'workbook', [
    'workbook' => $label('fontworkbook'), 'sans' => $label('fontsans'), 'serif' => $label('fontserif'),
]));
$add(new admin_setting_configcheckbox($prefix . 'showindex', $label('showindex'), '', 1));
$add(new admin_setting_configselect($prefix . 'homeaudience', $label('homeaudience'), '', 'all', [
    'all' => $label('audienceall'), 'guest' => $label('audienceguest'), 'member' => $label('audiencemember'),
]));
$settings->add(new admin_setting_heading($prefix . 'signinsection', $label('signinsection'), $label('signinhelp')));
$add(new admin_setting_configselect($prefix . 'loginlayout', $label('loginlayout'), '', 'default', [
    'default' => $label('logindefault'), 'card' => $label('logincard'), 'split' => $label('loginsplit'),
]));
$add(new admin_setting_configtext($prefix . 'logintitle', $label('logintitle'), $label('logintitlehelp'), '', PARAM_TEXT));
$add(new admin_setting_configtextarea($prefix . 'loginwelcome', $label('loginwelcome'), '', '', PARAM_TEXT));
foreach (['loginlogo', 'loginimage'] as $key) {
    $add(new admin_setting_configstoredfile($prefix . $key, $label($key), '', $key, 0, $files));
}
$add(new admin_setting_configselect($prefix . 'loginposition', $label('loginposition'), '', 'middle', [
    'start' => $label('startside'), 'middle' => $label('middle'), 'end' => $label('endside'),
]));
$settings->add(new admin_setting_heading($prefix . 'storysection', $label('storysection'), $label('storyhelp')));
foreach (['slide' => 3, 'card' => 4] as $type => $maximum) {
    for ($i = 1; $i <= $maximum; $i++) {
        $key = $type . $i;
        $item = get_string('item' . $type, $component, $i);
        $add(new admin_setting_configtext($prefix . $key . 'title', $item . ' / ' . $label('itemtitle'), '', '', PARAM_TEXT));
        $add(new admin_setting_configtextarea($prefix . $key . 'text', $item . ' / ' . $label('itemtext'), '', '', PARAM_TEXT));
        $add(new admin_setting_configstoredfile($prefix . $key . 'image', $item . ' / ' . $label('itemimage'), '',
            $key . 'image', 0, $files));
        $add(new admin_setting_configtext($prefix . $key . 'imagealt', $item . ' / ' . $label('itemimagealt'),
            $label('imagealthelp'), '', PARAM_TEXT));
        $add(new admin_setting_configtext($prefix . $key . 'url', $item . ' / ' . $label('itemurl'),
            $label('weburlhelp'), '', PARAM_URL));
    }
}
$add(new admin_setting_configtextarea($prefix . 'faqrows', $label('faqrows'), $label('faqrowshelp'), '', PARAM_TEXT));
$add(new admin_setting_configcheckbox($prefix . 'publictotals', $label('publictotals'), $label('publictotalshelp'), 0));
$add(new admin_setting_configcheckbox($prefix . 'contactphotos', $label('contactphotos'), $label('contactphotoshelp'), 0));

$add(new admin_setting_configcheckbox($prefix . 'coursepath', $label('coursepath'), '', 0));
$add(new admin_setting_configcheckbox($prefix . 'activitylinks', $label('activitylinks'), $label('activitylinkshelp'), 0));

$settings->add(new admin_setting_heading($prefix . 'footersection', $label('footersection'), $label('footerhelp')));
$add(new admin_setting_configtext($prefix . 'supporturl', $label('supporturl'), $label('weburlhelp'), '', PARAM_URL));
$add(new admin_setting_configtext($prefix . 'contactemail', $label('contactemail'), '', '', PARAM_EMAIL));
$add(new admin_setting_configtext($prefix . 'contactphone', $label('contactphone'), '', '', PARAM_TEXT));
$add(new admin_setting_configtextarea($prefix . 'footerlinks', $label('footerlinks'), $label('footerlinkshelp'), '', PARAM_TEXT));
$settings->add(new admin_setting_heading($prefix . 'stylessection', $label('stylessection'), $label('styleshelp')));
$add(new admin_setting_configselect($prefix . 'presetbase', $label('presetbase'), '', 'default',
    ['default' => $label('presetdefault'), 'plain' => $label('presetplain'), 'custom' => $label('presetcustom')]));
$add(new admin_setting_configstoredfile($prefix . 'custompreset', $label('custompreset'), '', 'custompreset', 0,
    ['accepted_types' => ['.scss'], 'maxfiles' => 1, 'maxbytes' => 524288]));
foreach (['scssbefore', 'scssafter'] as $key) {
    $add(new admin_setting_configtextarea($prefix . $key, $label($key), '', '', PARAM_RAW));
}
$add(new admin_setting_configstoredfile($prefix . 'h5pstyle', $label('h5pstyle'), '', 'h5pstyle', 0,
    ['accepted_types' => ['.css'], 'maxfiles' => 1, 'maxbytes' => 262144]));
