<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Privacy metadata and export for the reading preference.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/** Moodle manages optional appearance and reading preferences with the account. */
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\user_preference_provider {
    /** Describe the preference in the privacy registry. */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_user_preference('theme_marginstudy_width', 'privacy:metadata:width')
            ->add_user_preference('theme_marginstudy_textsize', 'privacy:metadata:textsize')
            ->add_user_preference('theme_marginstudy_spacing', 'privacy:metadata:spacing')
            ->add_user_preference('theme_marginstudy_underline', 'privacy:metadata:underline')
            ->add_user_preference('theme_marginstudy_mode', 'privacy:metadata:mode');
    }

    /** Export the user's saved preferences. */
    public static function export_user_preferences(int $userid) {
        foreach (['textsize', 'spacing', 'underline'] as $option) {
            $key = 'theme_marginstudy_' . $option;
            $value = get_user_preferences($key, null, $userid);
            if ($value !== null) {
                writer::export_user_preference('theme_marginstudy', $key, $value,
                    get_string('privacy:metadata:' . $option, 'theme_marginstudy'));
            }
        }
        $mode = get_user_preferences('theme_marginstudy_mode', null, $userid);
        if (in_array($mode, ['light', 'dark', 'system'], true)) {
            writer::export_user_preference('theme_marginstudy', 'theme_marginstudy_mode', $mode,
                get_string('mode' . $mode, 'theme_marginstudy'));
        }
        $width = get_user_preferences('theme_marginstudy_width', null, $userid);
        if ($width !== null) {
            writer::export_user_preference('theme_marginstudy', 'theme_marginstudy_width', $width,
                get_string($width === 'reading' ? 'widthreading' : 'widthfull', 'theme_marginstudy'));
        }
    }
}
