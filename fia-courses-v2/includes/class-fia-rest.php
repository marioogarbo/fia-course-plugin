<?php
/**
 * Public REST endpoint the frontend cards fetch from.
 *
 * GET /wp-json/fia/v1/courses
 *
 * v2: serves PUBLISHED courses from the fia_course post type — the curated,
 * admin-approved catalogue. Drafts and pending courses never appear here.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Rest {

    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes() {
        register_rest_route('fia/v1', '/courses', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array(__CLASS__, 'get_courses'),
            'permission_callback' => '__return_true', // Published catalogue data only.
        ));
    }

    public static function get_courses(WP_REST_Request $request) {
        $query = new WP_Query(array(
            'post_type'      => FIA_Courses_CPT::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ));

        $courses = array();

        foreach ($query->posts as $post) {
            $meta = function ($key) use ($post) {
                return get_post_meta($post->ID, $key, true);
            };

            // Featured image wins; otherwise the remote Axcelerate image URL.
            $image = get_the_post_thumbnail_url($post, 'large');
            if (!$image) {
                $image = $meta('_fia_image');
            }

            $duration = (float) $meta('_fia_duration_hours');
            $cost     = '1' === $meta('_fia_hide_price') ? '' : $meta('_fia_cost');

            $details = $meta('_fia_details');
            if (!is_array($details)) {
                $details = array();
            }

            $courses[] = array(
                'id'             => $meta('_fia_external_id') ?: 'wp-' . $post->ID,
                'course_id'      => (int) $meta('_fia_course_id'),
                'type'           => $meta('_fia_type'),
                'title'          => get_the_title($post),
                'stream'         => $meta('_fia_stream'),
                'code'           => $meta('_fia_code'),
                'category'       => $meta('_fia_category') ?: 'Course',
                'delivery'       => $meta('_fia_delivery'),
                'description'    => wp_trim_words(wp_strip_all_tags($post->post_content), 50),
                'duration_hours' => $duration > 0 ? $duration : null,
                'cost'           => $cost,
                'image'          => $image ? esc_url_raw($image) : '',
                'enrol_link'     => $meta('_fia_enrol_link') ? esc_url_raw($meta('_fia_enrol_link')) : '',
                'details'        => array_values($details),
            );
        }

        $response = new WP_REST_Response(array(
            'courses'    => $courses,
            'fetched_at' => gmdate('c'),
        ), 200);

        // Brief edge cache; newly published courses appear within a minute.
        $response->header('Cache-Control', 'public, max-age=60');

        return $response;
    }
}
