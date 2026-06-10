<?php
/**
 * Server-side Axcelerate API client.
 *
 * PHP port of the CPD Tracker lib/axcelerate.ts client:
 * paginated course fetching, field mapping, and response caching.
 * API tokens never leave the server.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FIA_Courses_Axcelerate_Client {

    const PAGE_SIZE       = 200;
    const TRANSIENT_KEY   = 'fia_courses_catalogue';
    const REQUEST_TIMEOUT = 30;

    /**
     * Returns the mapped course list, served from cache when fresh.
     *
     * @param bool $force_refresh Bypass the transient cache.
     * @return array{courses: array, fetched_at: string}|WP_Error
     */
    public static function get_courses($force_refresh = false) {
        if (!$force_refresh) {
            $cached = get_transient(self::TRANSIENT_KEY);
            if (false !== $cached) {
                return $cached;
            }
        }

        $settings = FIA_Courses_Settings::get_settings();

        if (empty($settings['base_url']) || empty($settings['wstoken']) || empty($settings['apitoken'])) {
            return new WP_Error(
                'fia_courses_not_configured',
                __('Axcelerate API credentials are not configured. Set them under Settings → FIA Courses.', 'fia-courses')
            );
        }

        $training_areas = array_filter(array_map('trim', explode(',', $settings['training_areas'])));

        $raw_courses = array();

        if (empty($training_areas)) {
            $result = self::fetch_courses_paginated($settings, null);
            if (is_wp_error($result)) {
                return $result;
            }
            $raw_courses = $result;
        } else {
            foreach ($training_areas as $area) {
                $result = self::fetch_courses_paginated($settings, $area);
                if (is_wp_error($result)) {
                    return $result;
                }
                $raw_courses = array_merge($raw_courses, $result);
            }
        }

        // De-duplicate by course ID + TYPE (a course can appear in multiple training areas).
        $seen   = array();
        $unique = array();
        foreach ($raw_courses as $course) {
            $key = ($course['ID'] ?? '') . '-' . ($course['TYPE'] ?? 'w');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[]   = $course;
        }

        $mapped = array_values(array_filter(array_map(
            function ($course) use ($settings) {
                return self::map_course($course, $settings);
            },
            $unique
        )));

        usort($mapped, function ($a, $b) {
            return strcasecmp($a['title'], $b['title']);
        });

        $payload = array(
            'courses'    => $mapped,
            'fetched_at' => gmdate('c'),
        );

        $ttl = max(60, (int) $settings['cache_minutes'] * 60);
        set_transient(self::TRANSIENT_KEY, $payload, $ttl);

        return $payload;
    }

    /** Clears the cached catalogue so the next request hits Axcelerate. */
    public static function flush_cache() {
        delete_transient(self::TRANSIENT_KEY);
    }

    /**
     * Fetches every page of /courses/ for one training area (or all courses when null).
     *
     * @return array|WP_Error List of raw Axcelerate course rows.
     */
    private static function fetch_courses_paginated($settings, $training_area) {
        $all_courses   = array();
        $display_start = 0;

        while (true) {
            $args = array(
                'displayLength' => self::PAGE_SIZE,
                'displayStart'  => $display_start,
            );
            if (null !== $training_area) {
                $args['trainingArea'] = $training_area;
            }

            $url = add_query_arg($args, trailingslashit($settings['base_url']) . 'courses/');

            $response = wp_remote_get($url, array(
                'timeout' => self::REQUEST_TIMEOUT,
                'headers' => array(
                    'wstoken'  => $settings['wstoken'],
                    'apitoken' => $settings['apitoken'],
                ),
            ));

            if (is_wp_error($response)) {
                return new WP_Error(
                    'fia_courses_request_failed',
                    sprintf(
                        /* translators: %s: error message */
                        __('Could not reach the Axcelerate API: %s', 'fia-courses'),
                        $response->get_error_message()
                    )
                );
            }

            $code = wp_remote_retrieve_response_code($response);
            if ($code < 200 || $code >= 300) {
                return new WP_Error(
                    'fia_courses_api_error',
                    sprintf(
                        /* translators: %d: HTTP status code */
                        __('Axcelerate API returned HTTP %d. Check your tokens and base URL.', 'fia-courses'),
                        $code
                    )
                );
            }

            $page = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($page)) {
                $page = array();
            }

            $all_courses = array_merge($all_courses, $page);

            if (count($page) < self::PAGE_SIZE) {
                break; // Last page.
            }

            $display_start += self::PAGE_SIZE;
        }

        return $all_courses;
    }

    /**
     * Decodes HTML entities (&nbsp;, &hellip;, …) and strips tags so the
     * frontend receives plain text.
     */
    private static function clean_text($value) {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace("\xC2\xA0", ' ', $value); // non-breaking spaces → regular spaces
        return trim(wp_strip_all_tags($value));
    }

    /**
     * Maps a raw Axcelerate course row to the clean shape the frontend consumes.
     * Mirrors mapToCpdActivity() in the CPD Tracker codebase.
     *
     * @return array|null Null when the row is unusable or inactive.
     */
    private static function map_course($course, $settings) {
        if (empty($course['ID']) || empty($course['NAME'])) {
            return null;
        }

        // Axcelerate returns ISACTIVE as bool or "true"/"false" strings depending on endpoint.
        if (isset($course['ISACTIVE']) && filter_var($course['ISACTIVE'], FILTER_VALIDATE_BOOLEAN) === false) {
            return null;
        }

        $type = !empty($course['TYPE']) ? $course['TYPE'] : 'w';

        $duration_hours = null;
        if (!empty($course['DURATION']) && isset($course['DURATIONTYPE']) && 'Hours' === $course['DURATIONTYPE']) {
            $duration = (float) $course['DURATION'];
            if ($duration > 0) {
                $duration_hours = $duration;
            }
        }

        $is_webinar = false !== stripos($course['NAME'], 'webinar');
        if ($is_webinar && empty($duration_hours)) {
            $duration_hours = 1;
        }

        $enrol_link = '';
        if (!empty($settings['enrol_link_template'])) {
            $enrol_link = str_replace(
                array('{id}', '{type}'),
                array(rawurlencode((string) $course['ID']), rawurlencode($type)),
                $settings['enrol_link_template']
            );
        }

        // Axcelerate uses "Unknown" as a delivery placeholder — treat it as unset
        // so it never appears on cards or in the filter dropdown.
        $delivery = isset($course['DELIVERY']) ? self::clean_text($course['DELIVERY']) : '';
        if (0 === strcasecmp($delivery, 'unknown')) {
            $delivery = '';
        }

        return array(
            'id'             => 'ax-' . $type . '-' . $course['ID'],
            'course_id'      => (int) $course['ID'],
            'type'           => $type,
            'title'          => self::clean_text($course['NAME']),
            'stream'         => isset($course['STREAMNAME']) ? self::clean_text($course['STREAMNAME']) : '',
            'code'           => isset($course['CODE']) ? self::clean_text($course['CODE']) : '',
            'category'       => $is_webinar ? 'Webinar' : 'Course',
            'delivery'       => $delivery,
            'description'    => isset($course['SHORTDESCRIPTION'])
                ? wp_trim_words(self::clean_text($course['SHORTDESCRIPTION']), 40)
                : '',
            'duration_hours' => $duration_hours,
            'cost'           => isset($course['COST']) ? wp_strip_all_tags((string) $course['COST']) : '',
            'image'          => !empty($course['PRIMARYIMAGE']) ? esc_url_raw($course['PRIMARYIMAGE']) : '',
            'enrol_link'     => $enrol_link ? esc_url_raw($enrol_link) : '',
        );
    }
}
