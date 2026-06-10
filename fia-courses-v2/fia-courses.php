<?php
/**
 * Plugin Name:       FIA Courses
 * Plugin URI:        https://www.fia.edu.au
 * Description:       Course catalogue with an Axcelerate import workflow: sync courses as drafts, review and edit them in WordPress, then publish to the [fia_courses] catalogue or the "FIA Courses" Elementor widget.
 * Version:           2.1.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Mario Garbo
 * License:           GPL-2.0-or-later
 * Text Domain:       fia-courses
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FIA_COURSES_VERSION', '2.1.2');
define('FIA_COURSES_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FIA_COURSES_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-axcelerate-client.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-cpt.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-sync.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-metabox.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-rest.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-settings.php';
require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-shortcode.php';

FIA_Courses_CPT::init();
FIA_Courses_Sync::init();
FIA_Courses_Metabox::init();
FIA_Courses_Rest::init();
FIA_Courses_Settings::init();
FIA_Courses_Shortcode::init();

// Elementor widget — only register when Elementor is active.
add_action('elementor/widgets/register', function ($widgets_manager) {
    require_once FIA_COURSES_PLUGIN_DIR . 'includes/class-fia-elementor.php';
    $widgets_manager->register(new FIA_Courses_Elementor_Widget());
});

register_activation_hook(__FILE__, 'fia_courses_v2_activate');

function fia_courses_v2_activate() {
    // Register the post type before flushing so its rules are known.
    FIA_Courses_CPT::register();
    flush_rewrite_rules();

    fia_courses_v2_remove_broken_install();
}

/**
 * One-time cleanup: a v1.0.0 zip built with a non-compliant archiver left a
 * broken `fia-courses` folder in wp-content/plugins that the admin UI cannot
 * delete. Remove it when this plugin activates. This plugin lives in
 * `fia-courses-v2`, so it never deletes itself.
 */
function fia_courses_v2_remove_broken_install() {
    $old_dir = WP_PLUGIN_DIR . '/fia-courses';

    // Safety: never touch our own directory.
    if (!is_dir($old_dir) || untrailingslashit(FIA_COURSES_PLUGIN_DIR) === $old_dir) {
        return;
    }

    fia_courses_v2_rrmdir($old_dir);

    // Drop WordPress's cached plugin list so the ghost row disappears.
    wp_cache_delete('plugins', 'plugins');
}

function fia_courses_v2_rrmdir($dir) {
    $items = scandir($dir);
    if (false === $items) {
        return;
    }

    foreach ($items as $item) {
        if ('.' === $item || '..' === $item) {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path) && !is_link($path)) {
            fia_courses_v2_rrmdir($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($dir);
}
