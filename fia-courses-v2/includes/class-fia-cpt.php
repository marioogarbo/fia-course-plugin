<?php
/**
 * "FIA Courses" custom post type.
 *
 * Each course is a post: drafts are unpublished imports awaiting review,
 * published posts appear in the frontend catalogue. Gives admins the native
 * WordPress workflow — list table, editor, featured image, draft → publish.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_CPT {

    const POST_TYPE = 'fia_course';

    public static function init() {
        add_action('init', array(__CLASS__, 'register'));
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', array(__CLASS__, 'columns'));
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', array(__CLASS__, 'column_content'), 10, 2);
        add_action('admin_notices', array(__CLASS__, 'render_sync_button'));
        add_action('admin_notices', array(__CLASS__, 'render_sync_result_notice'));
    }

    public static function register() {
        register_post_type(self::POST_TYPE, array(
            'labels' => array(
                'name'               => __('FIA Courses', 'fia-courses'),
                'singular_name'      => __('Course', 'fia-courses'),
                'add_new'            => __('Add Course', 'fia-courses'),
                'add_new_item'       => __('Add New Course', 'fia-courses'),
                'edit_item'          => __('Edit Course', 'fia-courses'),
                'all_items'          => __('All Courses', 'fia-courses'),
                'search_items'       => __('Search courses', 'fia-courses'),
                'not_found'          => __('No courses found. Use "Sync from Axcelerate" to import.', 'fia-courses'),
            ),
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'menu_position'      => 25,
            'menu_icon'          => 'dashicons-welcome-learn-more',
            'supports'           => array('title', 'editor', 'thumbnail'),
            'has_archive'        => false,
            'rewrite'            => false,
            'publicly_queryable' => false,
            'capability_type'    => 'post',
            'map_meta_cap'       => true,
        ));
    }

    /* ---- List table columns ---- */

    public static function columns($columns) {
        $date = isset($columns['date']) ? $columns['date'] : null;
        unset($columns['date']);

        $columns['fia_code']   = __('Code', 'fia-courses');
        $columns['fia_cost']   = __('Cost', 'fia-courses');
        $columns['fia_source'] = __('Source', 'fia-courses');
        if (null !== $date) {
            $columns['date'] = $date;
        }

        return $columns;
    }

    public static function column_content($column, $post_id) {
        switch ($column) {
            case 'fia_code':
                echo esc_html(get_post_meta($post_id, '_fia_code', true) ?: '—');
                break;

            case 'fia_cost':
                $cost = (float) get_post_meta($post_id, '_fia_cost', true);
                echo $cost > 0 ? esc_html('$' . number_format_i18n($cost)) : '—';
                break;

            case 'fia_source':
                $external_id = get_post_meta($post_id, '_fia_external_id', true);
                if (!$external_id) {
                    echo esc_html__('Manual', 'fia-courses');
                    break;
                }
                if (get_post_meta($post_id, '_fia_missing', true)) {
                    echo '<span style="color:#b32d2e;font-weight:600;">'
                        . esc_html__('No longer in Axcelerate', 'fia-courses')
                        . '</span>';
                } else {
                    echo esc_html__('Axcelerate', 'fia-courses');
                }
                break;
        }
    }

    /* ---- "Sync from Axcelerate" button on the course list screen ---- */

    public static function render_sync_button() {
        if (!self::is_course_list_screen() || !current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="notice" style="padding: 12px; display: flex; align-items: center; gap: 12px; border-left-color: #2271b1;">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin: 0;">
                <input type="hidden" name="action" value="fia_courses_sync">
                <?php wp_nonce_field('fia_courses_sync'); ?>
                <button type="submit" class="button button-primary">
                    <?php esc_html_e('Sync from Axcelerate', 'fia-courses'); ?>
                </button>
            </form>
            <span style="color: #50575e;">
                <?php esc_html_e('Imports new courses as drafts for review. Already-imported courses keep your edits. Nothing is published automatically.', 'fia-courses'); ?>
            </span>
        </div>
        <?php
    }

    public static function render_sync_result_notice() {
        if (!self::is_course_list_screen() || !isset($_GET['fia-synced'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        if (isset($_GET['fia-sync-error'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            echo '<div class="notice notice-error is-dismissible"><p>'
                . esc_html(sanitize_text_field(wp_unslash($_GET['fia-sync-error']))) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                . '</p></div>';
            return;
        }

        $created = isset($_GET['created']) ? absint($_GET['created']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $updated = isset($_GET['updated']) ? absint($_GET['updated']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $missing = isset($_GET['missing']) ? absint($_GET['missing']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $message = sprintf(
            /* translators: 1: new drafts, 2: updated, 3: missing */
            __('Sync complete: %1$d new course(s) imported as drafts, %2$d existing course(s) refreshed, %3$d course(s) no longer found in Axcelerate.', 'fia-courses'),
            $created,
            $updated,
            $missing
        );

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
    }

    private static function is_course_list_screen() {
        if (!function_exists('get_current_screen')) {
            return false;
        }
        $screen = get_current_screen();
        return $screen && 'edit-' . self::POST_TYPE === $screen->id;
    }
}
