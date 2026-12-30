<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Create fictional course and role fixtures on the disposable acceptance site.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || !getenv('STUDY_WEB') || !getenv('STUDY_PASS')) {
    exit(1);
}
define('CLI_SCRIPT', true);
require getenv('STUDY_WEB') . '/config.php';
if ($CFG->wwwroot !== 'http://127.0.0.1:8000' || $CFG->dataroot !== getenv('RUNNER_TEMP') . '/studydata') {
    exit(1);
}
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
\core\session\manager::set_user(get_admin());
set_config('enablecompletion', 1);
set_config('defaulthomepage', HOMEPAGE_SITE);
// Exercise a public catalogue. The installed theme leaves the site's access policy to Moodle.
set_config('forcelogin', 0);
if ($CFG->branch >= 502) {
    set_config('enablemyhome', 1);
}
$field = \core_course_category::create(['name' => 'Field sciences']);
$lab = \core_course_category::create(['name' => 'Ecology lab', 'parent' => $field->id]);
\core_course_category::create(['name' => 'Hidden lab', 'parent' => $field->id, 'visible' => 0]);
$staff = \core_course_category::create(['name' => 'Staff archive', 'visible' => 0]);
$craft = \core_course_category::create(['name' => 'Design and craft']);
$values = ['homecategories' => implode(',', [$field->id, $lab->id, $staff->id, $craft->id]), 'homeenabled' => 1, 'slot1' => 'hero', 'slot2' => 'categories', 'slot3' => 'one', 'slot4' => 'search',
    'slot5' => 'one', 'hometitle' => 'Northbank Field School', 'homeintro' => 'Explore the field sciences and find your next course.',
    'titleone' => 'Fieldwork desk', 'contentone' => '<p>Bring a notebook to the next field session.</p>',
    'lightheadbg' => '#ece7d9', 'darkheadbg' => '#202e34'];
foreach ($values as $name => $value) {
    set_config($name, $value, 'theme_marginstudy');
}
require_once(__DIR__ . '/brand.php');
study_fixture_image('headerlogo', false);
study_fixture_image('nightlogo', false, true);
study_fixture_image('homeimage', true);
study_fixture_image('tabicon', false);
study_fixture_image('loginimage', true);
study_fixture_image('loginlogo', false);
study_fixture_image('slide1image', true);
study_fixture_image('card1image', true);
foreach (['slide1title' => 'Autumn intake', 'slide2title' => 'Winter intake', 'slide2text' => 'Explore the winter programme and choose a course.',
        'card1title' => 'Welcome desk', 'card1text' => 'Find enrolment guidance and meet the course team.',
        'faqrows' => "Where do I start? | Open the course directory.\nHow do I enrol? | Contact the course team.",
        'footerlinks' => 'Community | https://example.org/community', 'supporturl' => 'https://example.org/help',
        'coursepath' => 1, 'publictotals' => 1, 'contactphotos' => 1] as $key => $value) {
    set_config($key, $value, 'theme_marginstudy');
}
theme_reset_all_caches();
$course = create_course((object) [
    'category' => $lab->id,
    'fullname' => 'Field Notes in Ecology', 'shortname' => 'ECO101', 'format' => 'topics', 'enablecompletion' => 1,
    'summary' => 'Practice observing and recording how a habitat changes over time.', 'summaryformat' => FORMAT_PLAIN,
]);
$instances = enrol_get_instances($course->id, true);
$manual = array_values(array_filter($instances, static fn($enrol) => $enrol->enrol === 'manual'))[0];
foreach ([['learner', 'Robin', 'Lane', 'student'], ['tutor', 'Alex', 'Park', 'editingteacher']] as [$name, $first, $last, $role]) {
    $id = user_create_user((object) ['username' => $name, 'firstname' => $first, 'lastname' => $last,
        'email' => $name . '@example.invalid', 'confirmed' => 1, 'auth' => 'manual', 'mnethostid' => $CFG->mnet_localhost_id,
        'password' => getenv('STUDY_PASS')]);
    enrol_get_plugin('manual')->enrol_user($manual, $id, $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST));
}
$page = add_moduleinfo((object) ['modulename' => 'page', 'module' => $DB->get_field('modules', 'id', ['name' => 'page']),
    'name' => 'Recording your first observation', 'section' => 0, 'visible' => 1, 'intro' => '', 'introformat' => FORMAT_HTML,
    'content' => '<p>Choose a small patch of ground. Record the light, moisture and plants you can observe. Return later and compare your notes.</p>',
    'completion' => COMPLETION_TRACKING_MANUAL, 'completionexpected' => time() + 2 * DAYSECS,
    'contentformat' => FORMAT_HTML, 'page' => ['itemid' => 0], 'display' => 0, 'printintro' => 0,
    'printlastmodified' => 0], $course);
file_put_contents(getenv('RUNNER_TEMP') . '/study-fixture.json',
    json_encode(['course' => $course->id, 'activity' => $page->coursemodule]));
