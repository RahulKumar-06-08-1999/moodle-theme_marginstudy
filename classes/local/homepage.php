<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Configurable site home sections and category navigation.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\local;

/** Build each enabled section in the order selected by the site administrator. */
final class homepage {
    /** Assemble up to ten independent panels above standard Moodle site-home content. */
    public static function render($output, \theme_config $theme): string {
        $settings = $theme->settings;
        $audience = $settings->homeaudience ?? 'all';
        $member = isloggedin() && !isguestuser();
        if (($audience === 'guest' && $member) || ($audience === 'member' && !$member)) {
            return '';
        }
        $defaults = array_pad(['hero', 'search', 'categories'], 10, 'none');
        $seen = [];
        $panels = [];
        foreach ($defaults as $index => $default) {
            $panel = $settings->{'slot' . ($index + 1)} ?? $default;
            if ($panel === 'none' || isset($seen[$panel])) {
                continue;
            }
            $seen[$panel] = true;
            switch ($panel) {
                case 'slides':
                case 'cards':
                case 'faq':
                case 'numbers':
                case 'courses':
                    $panels[] = publishing::panel($output, $theme, $panel);
                    break;
                case 'hero':
                    $panels[] = $output->render_from_template('theme_marginstudy/home_hero', [
                        'title' => ($settings->hometitle ?? '') ?: get_site()->fullname,
                        'intro' => $settings->homeintro ?? '',
                        'image' => $theme->setting_file_url('homeimage', 'homeimage'),
                        'imagealt' => trim($settings->homeimagealt ?? ''),
                    ]);
                    break;
                case 'search':
                    $panels[] = $output->render_from_template('theme_marginstudy/home_search',
                        ['action' => (new \moodle_url('/course/search.php'))->out(false)]);
                    break;
                case 'categories':
                    $panels[] = self::categories($output, $theme, 0, true);
                    break;
                case 'one':
                case 'two':
                    $text = $settings->{'content' . $panel} ?? '';
                    if (trim($text) !== '') {
                        $panels[] = $output->render_from_template('theme_marginstudy/home_content', [
                            'title' => $settings->{'title' . $panel} ?? '',
                            'content' => format_text($text, FORMAT_HTML, ['context' => \context_system::instance(),
                                'noclean' => false, 'filter' => false]),
                        ]);
                    }
                    break;
            }
        }
        $class = ($settings->homelayout ?? 'stack') === 'columns' ? 'ms-home ms-home-columns' : 'ms-home';
        return \html_writer::div(implode('', $panels), $class);
    }

    /** Moodle's course category API supplies children visible to the current viewer. */
    public static function categories($output, \theme_config $theme, int $parent, bool $home = false): string {
        $settings = $theme->settings;
        $limit = min(24, max(1, (int) ($settings->categorylimit ?? 6)));
        $selection = $home ? trim((string) ($settings->homecategories ?? '')) : '';
        if ($selection === '') {
            $categories = \core_course_category::get($parent)->get_children(['limit' => $limit]);
        } else {
            $categories = [];
            foreach (array_unique(explode(',', $selection)) as $id) {
                if (!ctype_digit($id) || (int) $id < 1) {
                    continue;
                }
                $category = \core_course_category::get((int) $id, IGNORE_MISSING);
                if ($category) {
                    $categories[] = $category;
                    if (count($categories) >= $limit) {
                        break;
                    }
                }
            }
        }
        if (!$categories) {
            return '';
        }
        $items = [];
        foreach ($categories as $category) {
            $items[] = ['name' => $category->get_formatted_name(),
                'url' => (new \moodle_url('/course/index.php', ['categoryid' => $category->id]))->out(false)];
        }
        return $output->render_from_template('theme_marginstudy/categories', [
            'title' => get_string($parent ? 'subcategoryheading' : 'categoryheading', 'theme_marginstudy'),
            'list' => ($settings->categorylayout ?? 'grid') === 'list', 'items' => $items,
            'catalogue' => (new \moodle_url('/course/index.php'))->out(false),
        ]);
    }
}
