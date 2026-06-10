<?php
/**
 * Manual Axcelerate → WordPress sync.
 *
 * Triggered only by the "Sync from Axcelerate" button — no cron, no auto-sync.
 *
 * Rules:
 *  - New courses are created as DRAFTS. Nothing is ever auto-published.
 *  - Existing courses get their factual meta refreshed (cost, delivery,
 *    enrol link, duration, stream, code, remote image) but the admin's
 *    title, description, featured image, status, and extra fields are
 *    NEVER overwritten.
 *  - Courses that disappear from Axcelerate are flagged, never deleted.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Sync {

    public static function init() {
        add_action('admin_post_fia_courses_sync', array(__CLASS__, 'handle'));
    }

    public static function handle() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to sync courses.', 'fia-courses'));
        }
        check_admin_referer('fia_courses_sync');

        $result = self::run();

        $args = array('post_type' => FIA_Courses_CPT::POST_TYPE, 'fia-synced' => '1');
        if (is_wp_error($result)) {
            $args['fia-sync-error'] = $result->get_error_message();
        } else {
            $args = array_merge($args, $result);
        }

        wp_safe_redirect(add_query_arg($args, admin_url('edit.php')));
        exit;
    }

    /**
     * @return array{created: int, updated: int, missing: int}|WP_Error
     */
    public static function run() {
        $data = FIA_Courses_Axcelerate_Client::get_courses(true); // Always fetch fresh for a manual sync.

        if (is_wp_error($data)) {
            return $data;
        }

        $courses = isset($data['courses']) ? $data['courses'] : array();

        // Map every existing imported course: external_id → post ID.
        $existing_posts = get_posts(array(
            'post_type'      => FIA_Courses_CPT::POST_TYPE,
            'post_status'    => array('publish', 'draft', 'pending', 'future', 'private'),
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => '_fia_external_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        ));

        $existing = array();
        foreach ($existing_posts as $post_id) {
            $external_id = get_post_meta($post_id, '_fia_external_id', true);
            if ($external_id) {
                $existing[$external_id] = $post_id;
            }
        }

        $created      = 0;
        $updated      = 0;
        $seen_ids     = array();

        foreach ($courses as $course) {
            $external_id            = $course['id'];
            $seen_ids[$external_id] = true;

            if (isset($existing[$external_id])) {
                self::refresh_factual_meta($existing[$external_id], $course);
                $updated++;
            } else {
                self::create_draft($course);
                $created++;
            }
        }

        // Flag imported courses that no longer exist in Axcelerate.
        $missing = 0;
        foreach ($existing as $external_id => $post_id) {
            if (isset($seen_ids[$external_id])) {
                delete_post_meta($post_id, '_fia_missing');
            } else {
                update_post_meta($post_id, '_fia_missing', '1');
                $missing++;
            }
        }

        return compact('created', 'updated', 'missing');
    }

    /** First import: full record, saved as a draft awaiting review. */
    private static function create_draft($course) {
        $post_id = wp_insert_post(array(
            'post_type'    => FIA_Courses_CPT::POST_TYPE,
            'post_status'  => 'draft',
            'post_title'   => $course['title'],
            'post_content' => $course['description'],
        ));

        if (!$post_id || is_wp_error($post_id)) {
            return;
        }

        update_post_meta($post_id, '_fia_external_id', $course['id']);
        update_post_meta($post_id, '_fia_course_id', $course['course_id']);
        update_post_meta($post_id, '_fia_type', $course['type']);
        update_post_meta($post_id, '_fia_category', $course['category']);
        self::write_factual_meta($post_id, $course);
    }

    /** Re-sync of an existing course: facts only, admin content untouched. */
    private static function refresh_factual_meta($post_id, $course) {
        self::write_factual_meta($post_id, $course);
    }

    private static function write_factual_meta($post_id, $course) {
        update_post_meta($post_id, '_fia_code', $course['code']);
        update_post_meta($post_id, '_fia_stream', $course['stream']);
        update_post_meta($post_id, '_fia_delivery', $course['delivery']);
        update_post_meta($post_id, '_fia_duration_hours', $course['duration_hours']);
        update_post_meta($post_id, '_fia_cost', $course['cost']);
        update_post_meta($post_id, '_fia_image', $course['image']);
        update_post_meta($post_id, '_fia_enrol_link', $course['enrol_link']);
    }
}
