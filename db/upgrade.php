<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Moodle upgrade entry point.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** The initial version has no database schema. */
function xmldb_theme_marginstudy_upgrade($oldversion): bool {
    if ($oldversion < 2026122802) {
        upgrade_plugin_savepoint(true, 2026122802, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026122900) {
        upgrade_plugin_savepoint(true, 2026122900, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123000) {
        upgrade_plugin_savepoint(true, 2026123000, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123001) {
        upgrade_plugin_savepoint(true, 2026123001, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123002) {
        upgrade_plugin_savepoint(true, 2026123002, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123003) {
        upgrade_plugin_savepoint(true, 2026123003, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123004) {
        upgrade_plugin_savepoint(true, 2026123004, 'theme', 'marginstudy');
    }
    if ($oldversion < 2026123005) {
        upgrade_plugin_savepoint(true, 2026123005, 'theme', 'marginstudy');
    }
    return true;
}
