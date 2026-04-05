<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register mobile app REST API routes
 */
add_action('rest_api_init', function () {
    register_rest_route(gp_mobile_api_namespace(), '/login', array(
        'methods'             => 'POST',
        'callback'            => 'gp_mobile_api_login',
        'permission_callback' => '__return_true',
    ));
});


/**
 * Login endpoint for React Native app
 *
 * Supports:
 * - username
 * - email
 * - phone (if stored in user meta: phone or billing_phone)
 *
 * Expected POST body:
 * {
 *   "login": "email / username / phone",
 *   "password": "user password"
 * }
 */
function gp_mobile_api_login(WP_REST_Request $request)
{
    $login    = trim((string) $request->get_param('login'));
    $password = (string) $request->get_param('password');

    if (empty($login) || empty($password)) {
        return gp_mobile_error('Login and password are required.', 400);
    }

    $user = gp_mobile_find_user_by_login_identifier($login);

    if (!$user || !($user instanceof WP_User)) {
        return gp_mobile_error('Invalid login credentials.', 401);
    }

    /**
     * Check password manually because login may come from
     * email / username / phone lookup.
     */
    if (!wp_check_password($password, $user->user_pass, $user->ID)) {
        return gp_mobile_error('Invalid login credentials.', 401);
    }

    /**
     * Optional: block users that are not approved / inactive.
     * Uncomment and adjust if you have a custom user meta field.
     *
     * $is_active = get_user_meta($user->ID, 'is_active', true);
     * if ($is_active === '0') {
     *     return new WP_REST_Response(array(
     *         'success' => false,
     *         'message' => 'Your account is inactive.',
     *     ), 403);
     * }
     */

    $response = array(
        'user' => array(
            'id'           => $user->ID,
            'username'     => $user->user_login,
            'email'        => $user->user_email,
            'first_name'   => get_user_meta($user->ID, 'first_name', true),
            'last_name'    => get_user_meta($user->ID, 'last_name', true),
            'display_name' => $user->display_name,
            'roles'        => $user->roles,
        ),
    );

    return gp_mobile_success($response, 'Login successful.', 200);
}


/**
 * Find WP user by:
 * - username
 * - email
 * - phone meta
 */
function gp_mobile_find_user_by_login_identifier($login)
{
    $login = trim($login);

    if ($login === '') {
        return false;
    }

    /**
     * 1) Try by email
     */
    if (is_email($login)) {
        $user = get_user_by('email', $login);
        if ($user) {
            return $user;
        }
    }

    /**
     * 2) Try by username
     */
    $user = get_user_by('login', $login);
    if ($user) {
        return $user;
    }

    /**
     * 3) Try by normalized phone in user meta
     * Searches:
     * - phone
     * - billing_phone
     */
    $normalized_login = gp_mobile_normalize_phone($login);

    if ($normalized_login !== '') {
        $users = get_users(array(
            'number'  => 1,
            'fields'  => 'all',
            'meta_query' => array(
                'relation' => 'OR',
                array(
                    'key'     => 'phone',
                    'value'   => $normalized_login,
                    'compare' => 'LIKE',
                ),
                array(
                    'key'     => 'billing_phone',
                    'value'   => $normalized_login,
                    'compare' => 'LIKE',
                ),
            ),
        ));

        if (!empty($users) && !empty($users[0])) {
            return $users[0];
        }
    }

    return false;
}
