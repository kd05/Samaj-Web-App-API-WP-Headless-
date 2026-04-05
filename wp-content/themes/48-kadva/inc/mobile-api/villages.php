<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route(gp_mobile_api_namespace(), '/villages', array(
        'methods'             => 'GET',
        'callback'            => 'gp_mobile_api_get_villages',
        'permission_callback' => '__return_true',
    ));
});

function gp_mobile_api_get_villages(WP_REST_Request $request)
{
    $limit = $request->get_param('limit');
    $limit = is_numeric($limit) ? (int) $limit : -1;

    $villages = gp_get_posts_by_type('villages', $limit);
    $items    = array();

    foreach ($villages as $village) {
        $items[] = array(
            'id'    => $village->ID,
            'title' => get_the_title($village),
            'slug'  => $village->post_name,
        );
    }

    return gp_mobile_success(array(
        'villages' => $items,
        'total'    => count($items),
    ), 'Villages fetched successfully.');
}
