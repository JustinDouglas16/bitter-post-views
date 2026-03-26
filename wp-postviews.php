<?php

declare(strict_types=1);

/**
 * Plugin Name: Bitter Post Views
 * Plugin URI:  https://github.com/your-org/bitter-post-views
 * Description: Modern post-views counter. Tracks views, shows an admin
 *              column, and optionally renders counts on the frontend
 *              (off by default).
 * Version:     1.0.0
 * Requires PHP: 8.0
 * Author:      Justin
 * License:     GPL-2.0-or-later
 * Text Domain: bitter-post-views
 */

if (! defined('ABSPATH')) {
    exit;
}

define('BPV_VERSION', '1.0.0');
define('BPV_PLUGIN_FILE', __FILE__);
define('BPV_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BPV_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BPV_META_KEY', 'views');
define('BPV_OPTIONS_KEY', 'views_options');

require_once BPV_PLUGIN_DIR . 'src/Autoloader.php';
\Bitter\PostViews\Autoloader::register();

function bpv_instance(): \Bitter\PostViews\Plugin
{
    static $instance = null;
    if ($instance === null) {
        $instance = new \Bitter\PostViews\Plugin();
    }
    return $instance;
}

add_action('plugins_loaded', static function (): void {
    bpv_instance()->init();
});

register_activation_hook(__FILE__, static function (): void {
    \Bitter\PostViews\Settings::activate();
});

/*
|--------------------------------------------------------------------------
| Backward-compatible template tags / global functions
|--------------------------------------------------------------------------
*/

if (! function_exists('the_views')) {
    function the_views(
        bool $display = true,
        string $prefix = '',
        string $suffix = ' views',
        bool $always = false
    ): string {
        $renderer = new \Bitter\PostViews\Frontend\Renderer();
        return $renderer->theViews($display, $prefix, $suffix, $always);
    }
}

if (! function_exists('get_most_viewed')) {
    /**
     * @param array<string,mixed> $args
     * @return \WP_Post[]
     */
    function get_most_viewed(array $args = []): array
    {
        $renderer = new \Bitter\PostViews\Frontend\Renderer();
        return $renderer->getMostViewed($args);
    }
}

if (! function_exists('get_least_viewed')) {
    /**
     * @param array<string,mixed> $args
     * @return \WP_Post[]
     */
    function get_least_viewed(array $args = []): array
    {
        $renderer = new \Bitter\PostViews\Frontend\Renderer();
        return $renderer->getLeastViewed($args);
    }
}