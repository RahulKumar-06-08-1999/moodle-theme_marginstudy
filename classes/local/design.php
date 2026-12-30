<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Theme-wide colours and appearance preferences.
 *
 * @package    theme_marginstudy
 * @copyright  2026 Rahul Kumar
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_marginstudy\local;

/** Shared setting keys, fallbacks and CSS output. */
final class design {
    /** Resolve a colour scheme, keeping existing ink presets when overrides are empty. */
    public static function colours($settings, string $mode): array {
        $palettes = ['pine' => ['#184f46', '#e2eee5', '#9ad9c3'], 'indigo' => ['#343c74', '#e8e9f5', '#b5bffe'],
            'plum' => ['#633e58', '#f1e6ed', '#e6b5d4']];
        [$ink, $tint, $nightink] = $palettes[$settings->palette ?? 'pine'] ?? $palettes['pine'];
        $base = $mode === 'dark'
            ? ['paper' => '#161c1e', 'sheet' => '#22292c', 'type' => '#edf1ec', 'heading' => '#f0f5eb',
                'link' => $nightink, 'ink' => $nightink, 'onink' => '#172424', 'tint' => '#303c3d',
                'rule' => '#536063', 'headbg' => '#1c2426', 'headtext' => '#edf1ec', 'footbg' => '#1c2426',
                'foottext' => '#edf1ec', 'focus' => '#ffcf81']
            : ['paper' => '#f6f4ee', 'sheet' => '#fffefa', 'type' => '#242b29', 'heading' => $ink,
                'link' => $ink, 'ink' => $ink, 'onink' => '#ffffff', 'tint' => $tint,
                'rule' => '#cbc9be', 'headbg' => '#fffefa', 'headtext' => '#242b29', 'footbg' => '#fffefa',
                'foottext' => '#242b29', 'focus' => '#215a95'];
        $base += $mode === 'dark'
            ? ['success' => '#204033', 'onsuccess' => '#cdf4d9', 'info' => '#203b50', 'oninfo' => '#d3e9ff',
                'warning' => '#483a21', 'onwarning' => '#ffebbd', 'danger' => '#492d31', 'ondanger' => '#ffdce2']
            : ['success' => '#e2f1e6', 'onsuccess' => '#174c31', 'info' => '#e6eff9', 'oninfo' => '#234564',
                'warning' => '#fff0cc', 'onwarning' => '#5c410b', 'danger' => '#fae7e8', 'ondanger' => '#762d35'];
        foreach ($base as $key => $default) {
            $value = $settings->{$mode . $key} ?? '';
            if (preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
                $base[$key] = $value;
            } else if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/iD', $value)) {
                $base[$key] = preg_replace('/^#(.)(.)(.)$/', '#$1$1$2$2$3$3', $value);
            }
        }
        return $base;
    }

    /** WCAG relative-luminance contrast for two resolved six-digit sRGB colours. */
    public static function contrast_ratio(string $foreground, string $background): float {
        $luminance = static function(string $hex): float {
            $channels = [];
            foreach (str_split(substr($hex, 1), 2) as $channel) {
                $value = hexdec($channel) / 255;
                $channels[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }
            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        $a = $luminance($foreground);
        $b = $luminance($background);
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /** Emit properties from validated hex codes only. */
    public static function variables($settings, string $mode): string {
        $css = "color-scheme: $mode;\n";
        foreach (self::colours($settings, $mode) as $name => $value) {
            $css .= "--ms-$name: $value;\n";
        }
        return $css;
    }

    /** Account choice for a signed-in user, and a session choice for a visitor. */
    public static function choice(): string {
        global $SESSION;
        $choice = isloggedin() && !isguestuser() ? get_user_preferences('theme_marginstudy_mode', 'site')
            : ($SESSION->theme_marginstudy_mode ?? 'site');
        return in_array($choice, ['system', 'dark', 'light'], true) ? $choice : 'site';
    }

    /** Apply the site default if the visitor has no explicit preference. */
    public static function mode($settings): string {
        $choice = self::choice();
        $mode = $choice === 'site' ? ($settings->defaultmode ?? 'system') : $choice;
        return in_array($mode, ['light', 'dark'], true) ? $mode : 'system';
    }
}
