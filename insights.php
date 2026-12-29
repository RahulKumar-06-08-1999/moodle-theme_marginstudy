<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Site activity totals for authorised administrators.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
admin_externalpage_setup('theme_marginstudy_insights');
require_capability('moodle/site:config', context_system::instance());

$months = optional_param('months', 6, PARAM_INT);
$months = in_array($months, [1, 3, 6, 12], true) ? $months : 6;
$now = new DateTimeImmutable('now', core_date::get_user_timezone_object());
$first = $now->modify('first day of this month')->setTime(0, 0)->modify('-' . ($months - 1) . ' months');
$from = $first->getTimestamp();
$until = $now->getTimestamp() + 1;
$frominput = optional_param('from', '', PARAM_RAW_TRIMMED);
$toinput = optional_param('to', '', PARAM_RAW_TRIMMED);
$badperiod = false;
if ($frominput !== '' || $toinput !== '') {
    $startdate = DateTimeImmutable::createFromFormat('!Y-m-d', $frominput, $now->getTimezone());
    $enddate = DateTimeImmutable::createFromFormat('!Y-m-d', $toinput, $now->getTimezone());
    if ($startdate && $enddate && $startdate->format('Y-m-d') === $frominput && $enddate->format('Y-m-d') === $toinput
            && $startdate <= $enddate && $enddate <= $now && $enddate < $startdate->modify('+2 years')) {
        $first = $startdate->modify('first day of this month');
        $months = 1 + ((int)$enddate->format('Y') - (int)$first->format('Y')) * 12
            + (int)$enddate->format('n') - (int)$first->format('n');
        $from = $startdate->getTimestamp();
        $until = $enddate->modify('+1 day')->getTimestamp();
    } else {
        $badperiod = true;
    }
}
$periods = [];
for ($i = 0; $i < $months; $i++) {
    $start = $first->modify("+$i months");
    $periods[] = ['start' => $start->getTimestamp(), 'end' => $start->modify('+1 month')->getTimestamp(),
        'label' => userdate($start->getTimestamp(), get_string('strftimemonthyear', 'langconfig'))];
}
$series = [];
// Fixed table and column names only; each series reads the requested period in one query.
foreach (['registrations' => ['user', 'timecreated', ' AND deleted = 0 AND id <> ?', [(int)$CFG->siteguest]],
        'enrolments' => ['user_enrolments', 'timecreated', '', []],
        'completions' => ['course_completions', 'timecompleted', '', []]] as $name => [$table, $column, $filter, $extra]) {
    $fields = [];
    $params = [];
    foreach ($periods as $index => $period) {
        $fields[] = "COUNT(CASE WHEN $column >= ? AND $column < ? THEN 1 END) AS m$index";
        $params[] = $period['start'];
        $params[] = $period['end'];
    }
    $sql = 'SELECT ' . implode(', ', $fields) . " FROM {{$table}} WHERE $column >= ? AND $column < ?" . $filter;
    $series[$name] = array_values((array) $DB->get_record_sql($sql, array_merge($params, [$from, $until], $extra)));
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('insights', 'theme_marginstudy'));
echo html_writer::tag('p', get_string('insightsintro', 'theme_marginstudy'));
$options = [];
foreach ([1, 3, 6, 12] as $value) {
    $options[$value] = get_string('pastmonths', 'theme_marginstudy', $value);
}
echo $OUTPUT->single_select(new moodle_url('/theme/marginstudy/insights.php'), 'months', $options, $months, null, null,
    ['label' => get_string('period', 'theme_marginstudy')]);
if ($badperiod) {
    echo $OUTPUT->notification(get_string('invalidperiod', 'theme_marginstudy'), 'warning');
}
echo html_writer::start_tag('form', ['method' => 'get', 'action' => (new moodle_url('/theme/marginstudy/insights.php'))->out(false),
    'class' => 'tf-period']);
foreach (['from' => $first->setTimestamp($from), 'to' => $first->setTimestamp($until - 1)] as $key => $date) {
    echo html_writer::label(get_string($key . 'date', 'theme_marginstudy'), 'tf-' . $key);
    echo html_writer::empty_tag('input', ['type' => 'date', 'name' => $key, 'id' => 'tf-' . $key, 'required' => 'required',
        'max' => $now->format('Y-m-d'), 'value' => $date->format('Y-m-d'), 'class' => 'form-control']);
}
echo html_writer::tag('button', get_string('applyperiod', 'theme_marginstudy'), ['type' => 'submit', 'class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');
$totals = [
    'accountcount' => $DB->count_records_select('user', 'confirmed = 1 AND suspended = 0 AND deleted = 0 AND id <> ?',
        [(int)$CFG->siteguest]),
    'onlinerecent' => $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND lastaccess >= ? AND id <> ?',
        [time() - 300, (int)$CFG->siteguest]),
    'allcourses' => $DB->count_records_select('course', 'id <> ?', [SITEID]),
    'allenrolments' => $DB->count_records('user_enrolments'),
];
echo html_writer::start_tag('dl', ['class' => 'tf-report-totals']);
foreach ($totals as $label => $value) {
    echo html_writer::div(html_writer::tag('dt', get_string($label, 'theme_marginstudy')) .
        html_writer::tag('dd', (int)$value));
}
echo html_writer::end_tag('dl');
$chart = new \core\chart_bar();
$chart->set_labels(array_column($periods, 'label'));
foreach ($series as $label => $values) {
    $chart->add_series(new \core\chart_series(get_string($label, 'theme_marginstudy'), array_map('intval', $values)));
}
echo html_writer::div($OUTPUT->render($chart), 'tf-report-chart');
$table = new html_table();
$table->head = array_map(static fn($key) => get_string($key, 'theme_marginstudy'), ['month', ...array_keys($series)]);
foreach ($periods as $index => $period) {
    $table->data[] = [$period['label'], (int)$series['registrations'][$index],
        (int)$series['enrolments'][$index], (int)$series['completions'][$index]];
}
echo html_writer::table($table);
echo $OUTPUT->heading(get_string('bycourse', 'theme_marginstudy'), 3);
echo html_writer::tag('p', get_string('reportlimit', 'theme_marginstudy'));
$sql = "SELECT c.id, c.fullname, COALESCE(e.n, 0) AS enrolments, COALESCE(f.n, 0) AS completions
          FROM {course} c
     LEFT JOIN (SELECT en.courseid, COUNT(ue.id) AS n FROM {enrol} en
                  JOIN {user_enrolments} ue ON ue.enrolid = en.id
                 WHERE ue.timecreated >= ? AND ue.timecreated < ? GROUP BY en.courseid) e ON e.courseid = c.id
     LEFT JOIN (SELECT course, COUNT(id) AS n FROM {course_completions}
                 WHERE timecompleted >= ? AND timecompleted < ? GROUP BY course) f ON f.course = c.id
         WHERE c.id <> ? AND (e.n IS NOT NULL OR f.n IS NOT NULL)
      ORDER BY enrolments DESC, c.fullname ASC, c.id ASC";
$courses = $DB->get_records_sql($sql, [$from, $until, $from, $until, SITEID], 0, 50);
$table = new html_table();
$table->head = [get_string('course'), get_string('enrolments', 'theme_marginstudy'), get_string('completions', 'theme_marginstudy')];
foreach ($courses as $course) {
    $table->data[] = [html_writer::link(new moodle_url('/course/view.php', ['id' => $course->id]),
        format_string($course->fullname, true, ['context' => context_course::instance($course->id)])),
        (int)$course->enrolments, (int)$course->completions];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
