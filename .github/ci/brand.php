<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Generate original synthetic images for the disposable acceptance site.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('CLI_SCRIPT') && CLI_SCRIPT && getenv('GITHUB_ACTIONS') === 'true' || die();

/** Create a fictional brand mark or banner and store it in a normal Moodle theme file area. */
function study_fixture_image(string $area, bool $banner, bool $dark = false): void {
    $w = $banner ? 720 : 160;
    $h = $banner ? 360 : 48;
    $image = imagecreatetruecolor($w, $h);
    $back = imagecolorallocate($image, $dark ? 222 : 32, $dark ? 236 : 69, $dark ? 225 : 62);
    $front = imagecolorallocate($image, $dark ? 32 : 245, $dark ? 69 : 237, $dark ? 62 : 210);
    imagefill($image, 0, 0, $back);
    if ($banner) {
        $mint = imagecolorallocate($image, 134, 179, 156);
        imagefilledellipse($image, 513, 112, 76, 76, $front);
        imagefilledpolygon($image, [0, 240, 210, 90, 400, 265, 590, 165, 720, 235, 720, 360, 0, 360], $mint);
        imagefilledpolygon($image, [0, 280, 280, 202, 510, 300, 720, 245, 720, 360, 0, 360], $front);
    } else {
        imagestring($image, 5, 12, 16, 'NORTHBANK', $front);
    }
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    get_file_storage()->create_file_from_string(['contextid' => context_system::instance()->id,
        'component' => 'theme_marginstudy', 'filearea' => $area, 'itemid' => 0, 'filepath' => '/',
        'filename' => 'northbank.png'], $bytes);
    set_config($area, '/northbank.png', 'theme_marginstudy');
}
