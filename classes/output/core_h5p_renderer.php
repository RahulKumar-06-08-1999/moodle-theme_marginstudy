<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Site-authored styles for H5P activities.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\output;

/** Keep core customisations and append the active theme's optional H5P stylesheet. */
class core_h5p_renderer extends \core_h5p\output\renderer {
    /** Add a local, administrator-uploaded stylesheet when configured. */
    public function h5p_alter_styles(&$styles, array $libraries, string $embedtype) {
        parent::h5p_alter_styles($styles, $libraries, $embedtype);
        $url = theme_marginstudy_file_url($this->page->theme, 'h5pstyle');
        if ($url) {
            $styles[] = (object) ['path' => $url->out(false), 'version' => ''];
        }
    }
}
