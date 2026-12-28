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

/** Moodle manages both optional appearance preferences with the account. */
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\user_preference_provider {
    /** Describe the preference in the privacy registry. */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_user_preference('theme_marginstudy_width', 'privacy:metadata:width')
            ->add_user_preference('theme_marginstudy_mode', 'privacy:metadata:mode');
    }

    /** Export the preference if the user has chosen a width. */
    public static function export_user_preferences(int $userid) {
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
