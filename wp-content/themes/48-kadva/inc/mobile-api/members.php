<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route(gp_mobile_api_namespace(), '/members', array(
        'methods'             => 'GET',
        'callback'            => 'gp_mobile_api_get_members',
        'permission_callback' => '__return_true',
    ));
});

function gp_mobile_api_get_members(WP_REST_Request $request)
{
    $search    = trim((string) $request->get_param('search'));
    $village_id = absint($request->get_param('village_id'));
    $limit     = $request->get_param('limit');
    $limit     = is_numeric($limit) ? (int) $limit : -1;

    $meta_query = array('relation' => 'AND');

    if ($search !== '') {
        $meta_query[] = array(
            'relation' => 'OR',
            array(
                'key'     => 'first_name',
                'value'   => $search,
                'compare' => 'LIKE',
            ),
            array(
                'key'     => 'last_name',
                'value'   => $search,
                'compare' => 'LIKE',
            ),
        );
    }

    if ($village_id > 0) {
        $meta_query[] = array(
            'key'     => 'village',
            'value'   => $village_id,
            'compare' => '=',
        );
    }

    $members = gp_get_users_by_query(
        $limit,
        count($meta_query) > 1 ? $meta_query : array()
    );

    $items = array();

    foreach ($members as $member) {
        $items[] = gp_mobile_prepare_member_data($member);
    }

    return gp_mobile_success(array(
        'members' => $items,
        'total'   => count($items),
    ), 'Members fetched successfully.');
}
