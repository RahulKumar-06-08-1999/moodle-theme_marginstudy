<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * A colour picker with a defined empty state and hex format.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\admin;

/** Blank inherits the scheme. Non-empty values must be valid CSS hex colours. */
final class hex_colour extends \admin_setting_configcolourpicker {
    /** Return a normalised setting value or false when the input is invalid. */
    protected function validate($data) {
        $data = trim($data);
        if ($data === '') {
            return '';
        }
        return preg_match('/^#?(?:[a-f0-9]{3}|[a-f0-9]{6})$/iD', $data)
            ? '#' . strtolower(ltrim($data, '#')) : false;
    }
}
