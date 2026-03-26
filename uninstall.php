<?php

declare(strict_types=1);

if (
    ! defined('WP_UNINSTALL_PLUGIN')
    || ! WP_UNINSTALL_PLUGIN
) {
    exit;
}

global $wpdb;

// Remove all post meta created by this plugin.
$wpdb->delete(
    $wpdb->postmeta,
    ['meta_key' => 'views'],
    ['%s']
);

// Remove plugin options.
delete_option('views_options');
