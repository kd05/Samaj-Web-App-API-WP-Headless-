<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

function villages_postType()
{
    register_post_type('villages',
        array(
            'labels' => array(
                'name'               => __('Villages', '48-kadva'),
                'singular_name'      => __('Village', '48-kadva'),
                'all_items'          => __('All Villages', '48-kadva'),
                'add_new'            => __('Add New', '48-kadva'),
                'add_new_item'       => __('Add New Village', '48-kadva'),
                'edit'               => __('Edit', '48-kadva'),
                'edit_item'          => __('Edit Village', '48-kadva'),
                'new_item'           => __('New Village', '48-kadva'),
                'view_item'          => __('View Village', '48-kadva'),
                'search_items'       => __('Search Villages', '48-kadva'),
                'not_found'          => __('Nothing found in the Database.', '48-kadva'),
                'not_found_in_trash' => __('Nothing found in Trash', '48-kadva'),
                'parent_item_colon'  => ''
            ),

            'description'         => __('These are all the Villages', '48-kadva'),
            'public'              => true,
            'publicly_queryable'  => true,
            'exclude_from_search' => false, // villages should usually be searchable
            'show_ui'             => true,
            'query_var'           => true,
            'menu_position'       => 60,
            'menu_icon'           => 'dashicons-location-alt', // better suited icon

            'supports' => array(
                'title',
                'editor',           // added content support (usually needed)
                'thumbnail',        // featured image
                'page-attributes',
                'revisions'
            ),

            'rewrite' => array(
                'slug'       => 'village',
                'with_front' => false
            ),

            'hierarchical'    => true, // villages can be hierarchical if needed
            'capability_type' => 'post',
        )
    );
}

// Hook into init
add_action('init', 'villages_postType');

// Enable thumbnails for villages
add_theme_support('post-thumbnails', array('villages'));