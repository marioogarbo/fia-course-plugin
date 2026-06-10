<?php
/**
 * Course editing UI: the "Course details" meta box.
 *
 * All Axcelerate-sourced fields are editable, plus admin-only fields
 * (hide price) and a free-form "Additional details" repeater so admins
 * can add/remove their own labelled fields per course — no code required.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Metabox {

    const NONCE = 'fia_course_details';

    public static function init() {
        add_action('add_meta_boxes_' . FIA_Courses_CPT::POST_TYPE, array(__CLASS__, 'register'));
        add_action('save_post_' . FIA_Courses_CPT::POST_TYPE, array(__CLASS__, 'save'));
    }

    public static function register() {
        add_meta_box(
            'fia-course-details',
            __('Course details', 'fia-courses'),
            array(__CLASS__, 'render'),
            FIA_Courses_CPT::POST_TYPE,
            'normal',
            'high'
        );
    }

    public static function render($post) {
        wp_nonce_field(self::NONCE, self::NONCE . '_nonce');

        $meta = function ($key) use ($post) {
            return get_post_meta($post->ID, $key, true);
        };

        $external_id = $meta('_fia_external_id');
        $details     = $meta('_fia_details');
        if (!is_array($details)) {
            $details = array();
        }
        ?>
        <?php if ($meta('_fia_missing')) : ?>
            <p style="padding: 8px 12px; background: #fcf0f1; border: 1px solid #d63638; border-radius: 4px;">
                <strong><?php esc_html_e('This course was not found in Axcelerate during the last sync.', 'fia-courses'); ?></strong>
                <?php esc_html_e('It may have been removed or renamed. Consider unpublishing it.', 'fia-courses'); ?>
            </p>
        <?php endif; ?>

        <style>
            .fia-meta-grid { display: grid; grid-template-columns: 160px 1fr; gap: 10px 14px; align-items: center; max-width: 640px; }
            .fia-meta-grid label { font-weight: 600; }
            .fia-meta-grid input[type="text"], .fia-meta-grid input[type="url"], .fia-meta-grid input[type="number"] { width: 100%; }
            .fia-details-row { display: flex; gap: 8px; margin-bottom: 8px; max-width: 640px; }
            .fia-details-row input { flex: 1; }
        </style>

        <div class="fia-meta-grid">
            <label for="fia-code"><?php esc_html_e('Course code', 'fia-courses'); ?></label>
            <input type="text" id="fia-code" name="fia_code" value="<?php echo esc_attr($meta('_fia_code')); ?>">

            <label for="fia-stream"><?php esc_html_e('Stream', 'fia-courses'); ?></label>
            <input type="text" id="fia-stream" name="fia_stream" value="<?php echo esc_attr($meta('_fia_stream')); ?>">

            <label for="fia-category"><?php esc_html_e('Type', 'fia-courses'); ?></label>
            <input type="text" id="fia-category" name="fia_category" value="<?php echo esc_attr($meta('_fia_category') ?: 'Course'); ?>" placeholder="Course">

            <label for="fia-delivery"><?php esc_html_e('Delivery mode', 'fia-courses'); ?></label>
            <input type="text" id="fia-delivery" name="fia_delivery" value="<?php echo esc_attr($meta('_fia_delivery')); ?>" placeholder="<?php esc_attr_e('e.g. Face-to-Face, Online', 'fia-courses'); ?>">

            <label for="fia-duration"><?php esc_html_e('Duration (hours)', 'fia-courses'); ?></label>
            <input type="number" step="0.5" min="0" id="fia-duration" name="fia_duration_hours" value="<?php echo esc_attr($meta('_fia_duration_hours')); ?>">

            <label for="fia-cost"><?php esc_html_e('Cost (AUD)', 'fia-courses'); ?></label>
            <input type="number" step="0.01" min="0" id="fia-cost" name="fia_cost" value="<?php echo esc_attr($meta('_fia_cost')); ?>">

            <label for="fia-hide-price"><?php esc_html_e('Hide price', 'fia-courses'); ?></label>
            <span>
                <input type="checkbox" id="fia-hide-price" name="fia_hide_price" value="1" <?php checked($meta('_fia_hide_price'), '1'); ?>>
                <?php esc_html_e('Don\'t show the price on the website', 'fia-courses'); ?>
            </span>

            <label for="fia-enrol-link"><?php esc_html_e('Enrolment link', 'fia-courses'); ?></label>
            <input type="url" id="fia-enrol-link" name="fia_enrol_link" value="<?php echo esc_attr($meta('_fia_enrol_link')); ?>">

            <label for="fia-image"><?php esc_html_e('Image URL', 'fia-courses'); ?></label>
            <span>
                <input type="url" id="fia-image" name="fia_image" value="<?php echo esc_attr($meta('_fia_image')); ?>">
                <span class="description"><?php esc_html_e('Used when no Featured Image is set. Setting a Featured Image overrides this.', 'fia-courses'); ?></span>
            </span>
        </div>

        <hr style="margin: 16px 0;">

        <h4 style="margin: 0 0 4px;"><?php esc_html_e('Additional details', 'fia-courses'); ?></h4>
        <p class="description" style="margin: 0 0 10px;">
            <?php esc_html_e('Add your own fields to this course (e.g. "CPD Points: 12", "Prerequisites: White Card"). They appear on the course card on the website.', 'fia-courses'); ?>
        </p>

        <div id="fia-details-rows">
            <?php foreach ($details as $detail) : ?>
                <div class="fia-details-row">
                    <input type="text" name="fia_detail_label[]" value="<?php echo esc_attr($detail['label']); ?>" placeholder="<?php esc_attr_e('Label', 'fia-courses'); ?>">
                    <input type="text" name="fia_detail_value[]" value="<?php echo esc_attr($detail['value']); ?>" placeholder="<?php esc_attr_e('Value', 'fia-courses'); ?>">
                    <button type="button" class="button fia-remove-detail" aria-label="<?php esc_attr_e('Remove detail', 'fia-courses'); ?>">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button" id="fia-add-detail"><?php esc_html_e('+ Add detail', 'fia-courses'); ?></button>

        <?php if ($external_id) : ?>
            <p class="description" style="margin-top: 16px;">
                <?php
                printf(
                    /* translators: %s: Axcelerate identifier */
                    esc_html__('Imported from Axcelerate (ID: %s). Re-syncing refreshes cost, delivery, duration, stream, code, image URL and enrolment link — your title, description, featured image, status and additional details are never overwritten.', 'fia-courses'),
                    esc_html($external_id)
                );
                ?>
            </p>
        <?php endif; ?>

        <script>
            (function () {
                var rows = document.getElementById("fia-details-rows");
                document.getElementById("fia-add-detail").addEventListener("click", function () {
                    var row = document.createElement("div");
                    row.className = "fia-details-row";
                    row.innerHTML =
                        '<input type="text" name="fia_detail_label[]" placeholder="<?php echo esc_js(__('Label', 'fia-courses')); ?>">' +
                        '<input type="text" name="fia_detail_value[]" placeholder="<?php echo esc_js(__('Value', 'fia-courses')); ?>">' +
                        '<button type="button" class="button fia-remove-detail" aria-label="<?php echo esc_js(__('Remove detail', 'fia-courses')); ?>">&times;</button>';
                    rows.appendChild(row);
                });
                rows.addEventListener("click", function (event) {
                    if (event.target.classList.contains("fia-remove-detail")) {
                        event.target.closest(".fia-details-row").remove();
                    }
                });
            })();
        </script>
        <?php
    }

    public static function save($post_id) {
        if (
            !isset($_POST[self::NONCE . '_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE . '_nonce'])), self::NONCE)
        ) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $text_fields = array(
            'fia_code'     => '_fia_code',
            'fia_stream'   => '_fia_stream',
            'fia_category' => '_fia_category',
            'fia_delivery' => '_fia_delivery',
        );
        foreach ($text_fields as $field => $meta_key) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $meta_key, sanitize_text_field(wp_unslash($_POST[$field])));
            }
        }

        if (isset($_POST['fia_duration_hours'])) {
            $duration = (float) $_POST['fia_duration_hours'];
            update_post_meta($post_id, '_fia_duration_hours', $duration > 0 ? $duration : '');
        }
        if (isset($_POST['fia_cost'])) {
            $cost = (float) $_POST['fia_cost'];
            update_post_meta($post_id, '_fia_cost', $cost > 0 ? (string) $cost : '');
        }

        update_post_meta($post_id, '_fia_hide_price', isset($_POST['fia_hide_price']) ? '1' : '');

        if (isset($_POST['fia_enrol_link'])) {
            update_post_meta($post_id, '_fia_enrol_link', esc_url_raw(wp_unslash($_POST['fia_enrol_link'])));
        }
        if (isset($_POST['fia_image'])) {
            update_post_meta($post_id, '_fia_image', esc_url_raw(wp_unslash($_POST['fia_image'])));
        }

        // Additional details repeater — pair labels with values, skip empty labels.
        $labels = isset($_POST['fia_detail_label']) ? array_map('sanitize_text_field', wp_unslash((array) $_POST['fia_detail_label'])) : array();
        $values = isset($_POST['fia_detail_value']) ? array_map('sanitize_text_field', wp_unslash((array) $_POST['fia_detail_value'])) : array();

        $details = array();
        foreach ($labels as $index => $label) {
            $label = trim($label);
            $value = isset($values[$index]) ? trim($values[$index]) : '';
            if ('' !== $label && '' !== $value) {
                $details[] = array('label' => $label, 'value' => $value);
            }
        }
        update_post_meta($post_id, '_fia_details', $details);
    }
}
