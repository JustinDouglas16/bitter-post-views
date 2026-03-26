<?php

declare(strict_types=1);

namespace Bitter\PostViews\Frontend;

use Bitter\PostViews\Settings;

/**
 * Enqueues the client-side AJAX view tracker, or performs a direct
 * PHP increment when AJAX mode is disabled.
 */
final class Tracker
{
    public function register(): void
    {
        $settings = Settings::instance();

        if ($settings->get('use_ajax')) {
            add_action('wp_enqueue_scripts', [$this, 'enqueueScript']);
        } else {
            add_action(
                'template_redirect',
                [$this, 'directIncrement']
            );
        }
    }

    public function enqueueScript(): void
    {
        if (! is_singular()) {
            return;
        }

        $post = get_queried_object();

        if (! $post instanceof \WP_Post) {
            return;
        }

        wp_enqueue_script(
            'bpv-cache',
            BPV_PLUGIN_URL . 'assets/js/postviews-cache.js',
            [],
            BPV_VERSION,
            true
        );

        wp_localize_script('bpv-cache', 'bpvData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'postId'  => $post->ID,
            'nonce'   => wp_create_nonce('bpv_increment_nonce'),
        ]);
    }

    /**
     * Direct (non-AJAX) increment for environments where JS
     * tracking is disabled.
     */
    public function directIncrement(): void
    {
        if (! is_singular()) {
            return;
        }

        $post = get_queried_object();

        if (! $post instanceof \WP_Post) {
            return;
        }

        if ($post->post_status !== 'publish') {
            return;
        }

        $settings = Settings::instance();
        $count = (int) $settings->get('count', 1);

        if ($count === 0 && is_user_logged_in()) {
            return;
        }
        if ($count === 2 && ! is_user_logged_in()) {
            return;
        }
        if ($settings->get('exclude_bots') && $this->isBot()) {
            return;
        }

        $current = (int) get_post_meta(
            $post->ID,
            BPV_META_KEY,
            true
        );

        update_post_meta($post->ID, BPV_META_KEY, $current + 1);
    }

    private function isBot(): bool
    {
        $ua = sanitize_text_field(
            wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')
        );

        if ($ua === '') {
            return true;
        }

        return (bool) preg_match(
            '/bot|crawl|slurp|spider|mediapartners/i',
            $ua
        );
    }
}
