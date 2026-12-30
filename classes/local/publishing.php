<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Content for public homepage panels and contact links.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\local;

/** Assemble optional homepage sections using the active visitor's Moodle context. */
final class publishing {
    /** Allow only ordinary web destinations selected by the administrator. */
    public static function weburl(string $url): string {
        $url = trim($url);
        return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    /** Parse pairs on separate lines. Keep free text to the right of the first separator. */
    private static function pairs(string $text): array {
        $items = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $fields = array_map('trim', explode('|', $line, 2));
            if (count($fields) === 2 && $fields[0] !== '' && $fields[1] !== '') {
                $items[] = ['label' => $fields[0], 'value' => $fields[1]];
            }
        }
        return $items;
    }

    /** Render a configured panel, skipping panels that have no publishable content. */
    public static function panel($output, \theme_config $theme, string $panel): string {
        global $DB, $CFG;
        $settings = $theme->settings;
        $items = [];
        switch ($panel) {
            case 'slides':
            case 'cards':
                $slides = $panel === 'slides';
                for ($i = 1; $i <= ($slides ? 3 : 4); $i++) {
                    $key = ($slides ? 'slide' : 'card') . $i;
                    if (trim($settings->{$key . 'title'} ?? '') === '') {
                        continue;
                    }
                    $items[] = ['index' => $i, 'title' => $settings->{$key . 'title'},
                        'text' => $settings->{$key . 'text'} ?? '', 'url' => self::weburl($settings->{$key . 'url'} ?? ''),
                        'image' => $theme->setting_file_url($key . 'image', $key . 'image'),
                        'imagealt' => trim($settings->{$key . 'imagealt'} ?? '')];
                }
                break;
            case 'faq':
                $items = self::pairs($settings->faqrows ?? '');
                break;
            case 'numbers':
                if (empty($settings->publictotals)) {
                    return '';
                }
                $users = $DB->count_records_select('user', 'confirmed = 1 AND suspended = 0 AND deleted = 0 AND id <> ?',
                    [(int) $CFG->siteguest]);
                $items = [['label' => get_string('accountcount', 'theme_marginstudy'), 'value' => $users],
                    ['label' => get_string('visiblecourses', 'theme_marginstudy'),
                        'value' => \core_course_category::top()->get_courses_count(['recursive' => true])]];
                break;
            case 'courses':
                $photos = !empty($settings->contactphotos);
                $courses = \core_course_category::top()->get_courses(['recursive' => true, 'limit' => 6,
                    'coursecontacts' => $photos, 'sort' => ['fullname' => 1]]);
                foreach ($courses as $course) {
                    $contacts = [];
                    if ($photos) {
                        foreach ($course->get_course_contacts() as $contact) {
                            $contacts[] = ['name' => $contact['username'], 'photo' => $output->user_picture($contact['user'],
                                ['courseid' => $course->id, 'link' => false, 'size' => 32, 'alttext' => false])];
                        }
                    }
                    $cover = '';
                    foreach ($course->get_course_overviewfiles() as $file) {
                        if ($file->is_valid_image()) {
                            $cover = \moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(),
                                $file->get_filearea(), null, $file->get_filepath(), $file->get_filename())->out(false);
                            break;
                        }
                    }
                    $items[] = ['cover' => $cover, 'title' => format_string($course->fullname, true, [
                        'context' => \context_course::instance($course->id)]), 'contacts' => $contacts,
                        'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false)];
                }
                break;
        }
        return $items ? $output->render_from_template('theme_marginstudy/publishing', [
            'panel' => $panel, $panel => true, 'title' => get_string('panel' . $panel, 'theme_marginstudy'),
            'items' => $items, 'multiple' => count($items) > 1]) : '';
    }

    /** Print the institution's own support and social destinations. */
    public static function footer($output, $settings): string {
        $links = [];
        foreach (self::pairs($settings->footerlinks ?? '') as $item) {
            if ($url = self::weburl($item['value'])) {
                $links[] = ['title' => $item['label'], 'url' => $url];
            }
        }
        $email = clean_param($settings->contactemail ?? '', PARAM_EMAIL);
        $phone = trim($settings->contactphone ?? '');
        if (!$links && !$email && !$phone) {
            return '';
        }
        return $output->render_from_template('theme_marginstudy/contact', [
            'links' => $links, 'email' => $email, 'phone' => $phone]);
    }
}
