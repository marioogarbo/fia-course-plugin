<?php
/**
 * [fia_courses] shortcode — outputs the catalogue mount point and
 * enqueues the frontend assets only on pages that use it.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Shortcode {

    public static function init() {
        add_shortcode('fia_courses', array(__CLASS__, 'render'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
    }

    public static function register_assets() {
        wp_register_style(
            'fia-courses',
            FIA_COURSES_PLUGIN_URL . 'assets/courses.css',
            array(),
            FIA_COURSES_VERSION
        );

        wp_register_script(
            'fia-courses',
            FIA_COURSES_PLUGIN_URL . 'assets/courses.js',
            array(),
            FIA_COURSES_VERSION,
            true
        );

        wp_localize_script('fia-courses', 'fiaCoursesConfig', array(
            'endpoint' => esc_url_raw(rest_url('fia/v1/courses')),
        ));
    }

    public static function render($atts = array()) {
        $atts = shortcode_atts(array(
            // Comma-separated list: search, category, delivery, stream, price,
            // duration, sort. Empty string = none.
            'filters' => 'search,category,delivery,stream,price,duration,sort',
        ), $atts, 'fia_courses');

        wp_enqueue_style('fia-courses');
        wp_enqueue_script('fia-courses');

        return sprintf(
            '<div class="fia-courses" data-fia-courses data-filters="%s"></div>',
            esc_attr($atts['filters'])
        );
    }
}
