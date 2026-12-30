<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * The dashboard study desk and course toolbar.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\output;

/** Keep all standard Boost header controls and add contextual study tools. */
class core_renderer extends \theme_boost\output\core_renderer {
    /** Add the resolved colour scheme before Moodle emits the body element. */
    public function body_attributes($additionalclasses = []) {
        if (!is_array($additionalclasses)) {
            $additionalclasses = explode(' ', $additionalclasses);
        }
        $additionalclasses[] = 'ms-mode-' . \theme_marginstudy\local\design::mode($this->page->theme->settings);
        $position = $this->page->theme->settings->loginposition ?? 'middle';
        if ($this->page->pagelayout === 'login' && in_array($position, ['start', 'end'], true)) {
            $additionalclasses[] = 'tf-login-' . $position;
        }
        $font = $this->page->theme->settings->fontstyle ?? 'workbook';
        if (in_array($font, ['sans', 'serif'], true)) {
            $additionalclasses[] = 'tf-font-' . $font;
        }
        return parent::body_attributes($additionalclasses);
    }

    /** Use the selected icon where available, with the core site icon as fallback. */
    public function favicon() {
        return theme_marginstudy_file_url($this->page->theme, 'tabicon') ?: parent::favicon();
    }

    /** Show the institution's optional support shortcut on normal site pages. */
    public function standard_after_main_region_html() {
        $html = parent::standard_after_main_region_html();
        $link = \theme_marginstudy\local\publishing::weburl($this->page->theme->settings->supporturl ?? '');
        if ($link && !in_array($this->page->pagelayout, ['embedded', 'popup', 'maintenance', 'print'], true)) {
            $html .= \html_writer::link($link, get_string('supportlink', 'theme_marginstudy'), ['class' => 'tf-support']);
        }
        return $html;
    }

    /** Include the optional contact section alongside Moodle's standard footer. */
    public function standard_footer_html() {
        return \theme_marginstudy\local\publishing::footer($this, $this->page->theme->settings)
            . parent::standard_footer_html();
    }

    /** Prefer this theme's uploaded logo, falling back to Moodle site branding. */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        return theme_marginstudy_file_url($this->page->theme, 'headerlogo') ?: parent::get_compact_logo_url($maxwidth, $maxheight);
    }

    /** Display an accessible appearance picker alongside Moodle's existing controls. */
    public function navbar_plugin_output() {
        $selected = \theme_marginstudy\local\design::choice();
        $modes = [];
        foreach (['site', 'system', 'light', 'dark'] as $mode) {
            $modes[] = ['value' => $mode, 'label' => get_string('mode' . $mode, 'theme_marginstudy'),
                'selected' => $mode === $selected];
        }
        $returnurl = new \moodle_url($this->page->url);
        $returnurl->remove_params('sesskey');
        return $this->render_from_template('theme_marginstudy/mode',
            ['modes' => $modes, 'sesskey' => sesskey(), 'returnurl' => $returnurl->out_as_local_url(false),
                'action' => (new \moodle_url('/theme/marginstudy/mode.php'))->out(false)]) . parent::navbar_plugin_output();
    }

    /** Append the components on personal dashboard, course and activity entry pages. */
    public function full_header() {
        global $CFG, $USER;
        $header = parent::full_header();
        $page = $this->page;
        if ($page->pagelayout === 'frontpage' && !empty($page->theme->settings->homeenabled)) {
            return $header . \theme_marginstudy\local\homepage::render($this, $page->theme);
        }
        if ($page->pagelayout === 'coursecategory' && ($page->theme->settings->categorypages ?? 1)) {
            $parent = $page->context->contextlevel == CONTEXT_COURSECAT ? $page->context->instanceid : 0;
            return $header . \theme_marginstudy\local\homepage::categories($this, $page->theme, (int) $parent);
        }
        if (!isloggedin() || isguestuser()) {
            return $header;
        }
        if ($page->pagetype === 'my-index' && $page->pagelayout === 'mydashboard') {
            require_once($CFG->dirroot . '/course/lib.php');
            $recent = course_get_recent_courses($USER->id, 1);
            $last = $recent ? reset($recent) : null;
            if ($last && !can_access_course($last)) {
                $last = null;
            }
            $courses = new \moodle_url('/my/courses.php');
            $data = [
                'hascourse' => (bool) $last,
                'coursename' => $last ? format_string($last->fullname, true,
                    ['context' => \context_course::instance($last->id)]) : '',
                'courseurl' => ($last ? new \moodle_url('/course/view.php', ['id' => $last->id]) : $courses)->out(false),
                'coursesurl' => $courses->out(false),
                'calendarurl' => (new \moodle_url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
            ];
            return $header . $this->render_from_template('theme_marginstudy/desk', $data);
        }

        $iscourse = $page->pagelayout === 'course' && strpos($page->pagetype, 'course-view-') === 0;
        $isactivity = $page->pagelayout === 'incourse' && preg_match('/^mod-[a-z0-9_]+-view$/D', $page->pagetype);
        if ((!$iscourse && !$isactivity) || $page->course->id == SITEID) {
            return $header;
        }
        if (!empty($page->theme->settings->coursepath)) {
            $category = \core_course_category::get($page->course->category, IGNORE_MISSING);
            $parts = [];
            if ($category && $category->id) {
                $parts[] = \html_writer::link(new \moodle_url('/course/index.php', ['categoryid' => $category->id]),
                    $category->get_formatted_name());
            }
            $name = format_string($page->course->fullname, true, ['context' => \context_course::instance($page->course->id)]);
            $parts[] = $isactivity ? \html_writer::link(new \moodle_url('/course/view.php', ['id' => $page->course->id]), $name) : $name;
            if ($isactivity && $page->cm) {
                $parts[] = $page->cm->get_formatted_name();
            }
            $header .= \html_writer::tag('nav', \html_writer::alist($parts, null, 'ol'), [
                'class' => 'tf-path', 'aria-label' => get_string('coursepath', 'theme_marginstudy')]);
        }
        $courseid = $page->course->id;
        $context = \context_course::instance($courseid);
        $reading = get_user_preferences('theme_marginstudy_width', 'full') === 'reading';
        $textsize = (int) get_user_preferences('theme_marginstudy_textsize', 100);
        $sizes = [];
        foreach ([100, 115, 130, 150] as $size) {
            $sizes[] = ['value' => $size, 'selected' => $size === $textsize];
        }
        $links = [];
        if ($isactivity && !empty($page->theme->settings->activitylinks) && $page->cm) {
            $info = get_fast_modinfo($courseid);
            foreach (['discuss' => ['forum'], 'help' => ['forum', 'feedback']] as $kind => $modules) {
                $destinations = [];
                foreach ($modules as $module) {
                    foreach ($info->get_instances_of($module) as $cm) {
                        if ($cm->uservisible && $cm->id != $page->cm->id && $cm->url) {
                            $destinations[$cm->idnumber] = $cm;
                        }
                    }
                }
                $key = 'tf-' . $kind;
                $destination = $destinations[$key . '-' . $page->cm->id] ?? $destinations[$key] ?? null;
                if ($destination) {
                    $links[] = ['label' => get_string('activity' . $kind, 'theme_marginstudy'), 'url' => $destination->url->out(false)];
                }
            }
        }
        if ($isactivity) {
            $links[] = $this->tool_link('coursehome', 'theme_marginstudy', '/course/view.php', $courseid);
        }
        if (has_capability('moodle/course:viewparticipants', $context)) {
            $links[] = $this->tool_link('participants', 'moodle', '/user/index.php', $courseid);
        }
        if (has_capability('moodle/course:update', $context)) {
            $links[] = $this->tool_link('courseedit', 'theme_marginstudy', '/course/edit.php', $courseid);
        }
        $data = [
            'links' => $links, 'haslinks' => (bool) $links, 'courseid' => $courseid,
            'reading' => $reading, 'canswitch' => $iscourse,
            'readingsizes' => $sizes, 'textsize' => in_array($textsize, [115, 130, 150], true) ? $textsize : 100,
            'spacing' => (bool) get_user_preferences('theme_marginstudy_spacing', false),
            'underline' => (bool) get_user_preferences('theme_marginstudy_underline', false),
            'readingaction' => (new \moodle_url('/theme/marginstudy/reading.php'))->out(false),
            'nextwidth' => $reading ? 'full' : 'reading',
            'switchlabel' => get_string($reading ? 'wide' : 'narrow', 'theme_marginstudy'),
            'action' => (new \moodle_url('/theme/marginstudy/width.php'))->out(false), 'sesskey' => sesskey(),
        ];
        return $header . $this->render_from_template('theme_marginstudy/course_tools', $data);
    }

    /** Build a course-scoped link for an already authorised tool. */
    private function tool_link(string $label, string $component, string $path, int $id): array {
        return ['label' => get_string($label, $component), 'url' => (new \moodle_url($path, ['id' => $id]))->out(false)];
    }
}
