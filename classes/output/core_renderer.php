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
    /** Append the components on personal dashboard, course and activity entry pages. */
    public function full_header() {
        global $CFG, $USER;
        $header = parent::full_header();
        if (!isloggedin() || isguestuser()) {
            return $header;
        }
        $page = $this->page;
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
        $courseid = $page->course->id;
        $context = \context_course::instance($courseid);
        $reading = get_user_preferences('theme_marginstudy_width', 'full') === 'reading';
        $links = [];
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
