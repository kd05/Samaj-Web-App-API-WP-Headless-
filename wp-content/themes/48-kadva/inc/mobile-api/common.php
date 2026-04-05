<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('GP_MOBILE_API_NAMESPACE')) {
    define('GP_MOBILE_API_NAMESPACE', 'mobile-api/v1');
}

function gp_mobile_api_namespace()
{
    return GP_MOBILE_API_NAMESPACE;
}

function gp_mobile_success($data = array(), $message = 'Success', $status = 200)
{
    return new WP_REST_Response(array(
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ), $status);
}

function gp_mobile_error($message = 'Something went wrong.', $status = 400, $data = array())
{
    return new WP_REST_Response(array(
        'success' => false,
        'message' => $message,
        'data'    => $data,
    ), $status);
}

function gp_mobile_normalize_phone($phone)
{
    return preg_replace('/[^0-9]/', '', (string) $phone);
}

function gp_mobile_prepare_post_data($post)
{
    $post = get_post($post);

    if (!$post) {
        return null;
    }

    $data = array(
        'id'             => $post->ID,
        'title'          => get_the_title($post),
        'slug'           => $post->post_name,
        'content'        => apply_filters('the_content', $post->post_content),
        'excerpt'        => get_the_excerpt($post),
        'featured_image' => get_the_post_thumbnail_url($post->ID, 'full') ?: '',
        'menu_order'     => (int) $post->menu_order,
    );

    if (function_exists('get_fields')) {
        $data['acf'] = get_fields($post->ID) ?: array();
    }

    return $data;
}

function gp_mobile_prepare_member_data($user)
{
    $user = get_user_by('id', is_object($user) ? $user->ID : $user);

    if (!$user) {
        return null;
    }

    $date_of_birth = get_user_meta($user->ID, 'date_of_birth', true);
    $village_id    = absint(get_user_meta($user->ID, 'village', true));
    $village_title = $village_id > 0 ? get_the_title($village_id) : '';
    $gender        = get_user_meta($user->ID, 'gender', true);
    $province      = get_user_meta($user->ID, 'province', true);
    $status        = get_user_meta($user->ID, 'current_status_in_canada', true);

    return array(
        'id'         => $user->ID,
        'first_name' => get_user_meta($user->ID, 'first_name', true),
        'last_name'  => get_user_meta($user->ID, 'last_name', true),
        'age'        => gp_mobile_calculate_age_from_dob($date_of_birth),
        'acf'        => array(
            'date_of_birth'             => gp_mobile_format_dob($date_of_birth),
            'gender'                    => gp_mobile_get_gender_label($gender),
            'city'                      => get_user_meta($user->ID, 'city', true),
            'province'                  => gp_mobile_get_province_label($province),
            'designation'               => get_user_meta($user->ID, 'designation', true),
            'current_status_in_canada'  => gp_mobile_get_status_label($status),
            'village'                   => $village_title,
        ),
    );
}

function gp_mobile_calculate_age_from_dob($date_of_birth)
{
    $dob = gp_mobile_parse_dob($date_of_birth);

    if (!$dob) {
        return null;
    }

    $today = new DateTime('today');

    return (int) $dob->diff($today)->y;
}

function gp_mobile_format_dob($date_of_birth)
{
    $dob = gp_mobile_parse_dob($date_of_birth);

    if (!$dob) {
        return null;
    }

    return $dob->format('F jS, Y');
}

function gp_mobile_parse_dob($date_of_birth)
{
    $date_of_birth = trim((string) $date_of_birth);

    if ($date_of_birth === '') {
        return null;
    }

    $formats = array('Ymd', 'd/m/Y');

    foreach ($formats as $format) {
        $dob = DateTime::createFromFormat($format, $date_of_birth);

        if ($dob instanceof DateTime) {
            return $dob;
        }
    }

    return null;
}

function gp_mobile_get_gender_label($gender)
{
    $labels = array(
        'male'   => 'Male',
        'female' => 'Female',
    );

    return $labels[$gender] ?? strtoupper((string) $gender);
}

function gp_mobile_get_province_label($province)
{
    $labels = array(
        'ab' => 'Alberta',
        'bc' => 'British Columbia',
        'mb' => 'Manitoba',
        'nb' => 'New Brunswick',
        'nl' => 'Newfoundland and Labrador',
        'ns' => 'Nova Scotia',
        'on' => 'Ontario',
        'pe' => 'Prince Edward Island',
        'qc' => 'Quebec',
        'sk' => 'Saskatchewan',
        'nt' => 'Northwest Territories',
        'nu' => 'Nunavut',
        'yt' => 'Yukon',
    );

    return $labels[$province] ?? strtoupper((string) $province);
}

function gp_mobile_get_status_label($status)
{
    $labels = array(
        'student'     => 'Student',
        'work_permit' => 'Work Permit',
        'pr'          => 'Permanent Resident',
        'citizen'     => 'Citizen',
        'visitor'     => 'Visitor',
    );

    return $labels[$status] ?? strtoupper((string) $status);
}
