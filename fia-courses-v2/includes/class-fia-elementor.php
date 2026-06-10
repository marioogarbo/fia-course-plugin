<?php
/**
 * Native Elementor widget — drag "FIA Courses" onto any page.
 * Thin wrapper around the [fia_courses] shortcode.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'fia_courses';
    }

    public function get_title() {
        return __('FIA Courses', 'fia-courses');
    }

    public function get_icon() {
        return 'eicon-posts-grid';
    }

    public function get_categories() {
        return array('general');
    }

    public function get_keywords() {
        return array('fia', 'courses', 'catalogue', 'axcelerate');
    }

    protected function register_controls() {
        $this->start_controls_section('section_content', array(
            'label' => __('Catalogue', 'fia-courses'),
        ));

        $this->add_control('show_filters', array(
            'label'   => __('Filters to show', 'fia-courses'),
            'type'    => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => array(
                'search'   => __('Search box', 'fia-courses'),
                'category' => __('Type (Course / Webinar)', 'fia-courses'),
                'delivery' => __('Delivery mode', 'fia-courses'),
                'stream'   => __('Stream', 'fia-courses'),
                'price'    => __('Price range', 'fia-courses'),
                'duration' => __('Duration', 'fia-courses'),
                'sort'     => __('Sort order', 'fia-courses'),
            ),
            'default' => array('search', 'category', 'delivery', 'stream', 'price', 'duration', 'sort'),
        ));

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $filters  = !empty($settings['show_filters']) && is_array($settings['show_filters'])
            ? implode(',', array_map('sanitize_key', $settings['show_filters']))
            : '';

        echo do_shortcode('[fia_courses filters="' . esc_attr($filters) . '"]');
    }
}
