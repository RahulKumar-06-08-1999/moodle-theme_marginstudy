<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Readability feedback alongside the saved light or dark colour settings.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\admin;

use theme_marginstudy\local\design;

/** Show the effective palette, including inherited defaults. */
class palette_heading extends \admin_setting_heading {
    /** @var string Colour mode for this settings section. */
    private string $mode;

    public function __construct(string $mode) {
        $this->mode = $mode;
        parent::__construct('theme_marginstudy/' . $mode . 'settings', get_string($mode . 'settings', 'theme_marginstudy'),
            get_string('colours_help', 'theme_marginstudy'));
    }

    public function output_html($data, $query = '') {
        $colours = design::colours(get_config('theme_marginstudy'), $this->mode);
        $table = new \html_table();
        $table->head = array_map(static fn($key) => get_string($key, 'theme_marginstudy'),
            ['contrasttext', 'contrastbackground', 'contrastratio', 'contrastresult']);
        $warnings = 0;
        $pairs = ['type' => ['paper', 'sheet', 'tint'], 'link' => ['paper', 'sheet'], 'onink' => ['ink'],
            'headtext' => ['headbg'], 'foottext' => ['footbg'], 'onsuccess' => ['success'], 'oninfo' => ['info'],
            'onwarning' => ['warning'], 'ondanger' => ['danger']];
        $field = function(string $key) use ($colours): string {
            $label = get_string('colour' . $key, 'theme_marginstudy') . ' (' . $colours[$key] . ')';
            return \html_writer::link('#id_s_theme_marginstudy_' . $this->mode . $key, s($label));
        };
        foreach ($pairs as $text => $backgrounds) {
            foreach ($backgrounds as $background) {
                $ratio = design::contrast_ratio($colours[$text], $colours[$background]);
                $low = $ratio < 4.5;
                $warnings += (int) $low;
                $table->data[] = [$field($text), $field($background), format_float(floor($ratio * 100) / 100, 2) . ':1',
                    get_string($low ? 'contrastlow' : 'contrastok', 'theme_marginstudy')];
            }
        }
        $summary = get_string('contrastsummary', 'theme_marginstudy', $warnings);
        return parent::output_html($data, $query) . \html_writer::tag('details',
            \html_writer::tag('summary', s($summary)) . \html_writer::tag('p', get_string('contrasthelp', 'theme_marginstudy')) .
            \html_writer::div(\html_writer::table($table), 'table-responsive'),
            ['class' => 'mb-3 tf-contrast-' . $this->mode]);
    }
}
