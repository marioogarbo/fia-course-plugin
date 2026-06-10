<?php
/**
 * Admin settings page: Settings → FIA Courses.
 *
 * Stores the Axcelerate credentials in the WP options table (server-side
 * only). In v2 these are used exclusively by the manual "Sync from
 * Axcelerate" action — the public catalogue is served from WordPress.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Settings {

    const OPTION_KEY = 'fia_courses_settings';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_settings_page'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    /** Returns saved settings merged over defaults. */
    public static function get_settings() {
        $defaults = array(
            'base_url'            => 'https://adair.app.axcelerate.com/api',
            'wstoken'             => '',
            'apitoken'            => '',
            'training_areas'      => '',
            'enrol_link_template' => 'https://www.adair.edu.au/fia-qualification-details/?course_id={id}&course_type={type}',
            'cache_minutes'       => 60,
        );

        $saved = get_option(self::OPTION_KEY, array());

        return wp_parse_args(is_array($saved) ? $saved : array(), $defaults);
    }

    public static function add_settings_page() {
        add_options_page(
            __('FIA Courses', 'fia-courses'),
            __('FIA Courses', 'fia-courses'),
            'manage_options',
            'fia-courses',
            array(__CLASS__, 'render_settings_page')
        );
    }

    public static function register_settings() {
        register_setting('fia_courses', self::OPTION_KEY, array(
            'type'              => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize_settings'),
        ));
    }

    public static function sanitize_settings($input) {
        $current = self::get_settings();
        $input   = is_array($input) ? $input : array();

        return array(
            'base_url'            => isset($input['base_url']) ? esc_url_raw(untrailingslashit(trim($input['base_url']))) : $current['base_url'],
            'wstoken'             => isset($input['wstoken']) ? sanitize_text_field($input['wstoken']) : $current['wstoken'],
            'apitoken'            => isset($input['apitoken']) ? sanitize_text_field($input['apitoken']) : $current['apitoken'],
            'training_areas'      => isset($input['training_areas']) ? sanitize_text_field($input['training_areas']) : $current['training_areas'],
            'enrol_link_template' => isset($input['enrol_link_template']) ? sanitize_text_field($input['enrol_link_template']) : $current['enrol_link_template'],
            'cache_minutes'       => $current['cache_minutes'],
        );
    }

    public static function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = self::get_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('FIA Courses', 'fia-courses'); ?></h1>
            <p>
                <?php esc_html_e('Axcelerate connection used by the "Sync from Axcelerate" button on the FIA Courses screen. Synced courses arrive as drafts; publish them from the course list. Display the catalogue with the shortcode', 'fia-courses'); ?>
                <code>[fia_courses]</code>
                <?php esc_html_e('or the "FIA Courses" Elementor widget.', 'fia-courses'); ?>
            </p>

            <form method="post" action="options.php">
                <?php settings_fields('fia_courses'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="fia-base-url"><?php esc_html_e('Axcelerate API base URL', 'fia-courses'); ?></label></th>
                        <td>
                            <input type="url" id="fia-base-url" class="regular-text"
                                   name="<?php echo esc_attr(self::OPTION_KEY); ?>[base_url]"
                                   value="<?php echo esc_attr($settings['base_url']); ?>" required>
                            <p class="description"><?php esc_html_e('e.g. https://adair.app.axcelerate.com/api', 'fia-courses'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fia-wstoken"><?php esc_html_e('WS Token', 'fia-courses'); ?></label></th>
                        <td>
                            <input type="password" id="fia-wstoken" class="regular-text" autocomplete="off"
                                   name="<?php echo esc_attr(self::OPTION_KEY); ?>[wstoken]"
                                   value="<?php echo esc_attr($settings['wstoken']); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fia-apitoken"><?php esc_html_e('API Token', 'fia-courses'); ?></label></th>
                        <td>
                            <input type="password" id="fia-apitoken" class="regular-text" autocomplete="off"
                                   name="<?php echo esc_attr(self::OPTION_KEY); ?>[apitoken]"
                                   value="<?php echo esc_attr($settings['apitoken']); ?>" required>
                            <p class="description"><?php esc_html_e('Tokens are stored server-side and are never sent to visitors\' browsers.', 'fia-courses'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fia-training-areas"><?php esc_html_e('Training areas', 'fia-courses'); ?></label></th>
                        <td>
                            <input type="text" id="fia-training-areas" class="regular-text"
                                   name="<?php echo esc_attr(self::OPTION_KEY); ?>[training_areas]"
                                   value="<?php echo esc_attr($settings['training_areas']); ?>">
                            <p class="description"><?php esc_html_e('Comma-separated Axcelerate training areas to sync (leave blank for all courses).', 'fia-courses'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fia-enrol-link"><?php esc_html_e('Enrolment link template', 'fia-courses'); ?></label></th>
                        <td>
                            <input type="text" id="fia-enrol-link" class="large-text"
                                   name="<?php echo esc_attr(self::OPTION_KEY); ?>[enrol_link_template]"
                                   value="<?php echo esc_attr($settings['enrol_link_template']); ?>">
                            <p class="description"><?php esc_html_e('Default "View Course" link for newly synced courses. {id} and {type} are replaced per course. Editable per course afterwards.', 'fia-courses'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
