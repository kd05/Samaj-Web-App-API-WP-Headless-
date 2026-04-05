<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fetch posts for a post type with optional limit and meta query support.
 *
 * @param string $post_type
 * @param int    $number
 * @param array  $meta_query
 * @param array  $args
 * @return WP_Post[]
 */
function gp_get_posts_by_type($post_type, $number = -1, $meta_query = array(), $args = array())
{
    $post_type = sanitize_key((string) $post_type);

    if ($post_type === '') {
        return array();
    }

    $number = is_numeric($number) ? (int) $number : -1;

    if ($number === 0) {
        $number = -1;
    }

    $query_args = array_merge(
        array(
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => $number < 0 ? -1 : $number,
            'orderby'        => 'menu_order title',
            'order'          => 'ASC',
        ),
        $args
    );

    if (!empty($meta_query) && is_array($meta_query)) {
        $query_args['meta_query'] = $meta_query;
    }

    return get_posts($query_args);
}

/**
 * Fetch users with optional limit and meta query support.
 *
 * @param int   $number
 * @param array $meta_query
 * @param array $args
 * @return WP_User[]
 */
function gp_get_users_by_query($number = -1, $meta_query = array(), $args = array())
{
    $number = is_numeric($number) ? (int) $number : -1;

    if ($number === 0) {
        $number = -1;
    }

    $query_args = array_merge(
        array(
            'number'  => $number < 0 ? -1 : $number,
            'orderby' => 'display_name',
            'order'   => 'ASC',
        ),
        $args
    );

    if (!empty($meta_query) && is_array($meta_query)) {
        $query_args['meta_query'] = $meta_query;
    }

    $user_query = new WP_User_Query($query_args);
    $results    = $user_query->get_results();

    return is_array($results) ? $results : array();
}
