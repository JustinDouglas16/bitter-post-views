<?php

declare(strict_types=1);

namespace Bitter\PostViews\Ajax;

use Bitter\PostViews\Settings;

final class IncrementViews
{
    public function register(): void
    {
        add_action(
            'wp_ajax_bpv_increment',
            [$this, 'handle']
        );
        add_action(
            'wp_ajax_nopriv_bpv_increment',
            [$this, 'handle']
        );
    }

    public function handle(): void
    {
        // Verify nonce.
        if (
            ! isset($_POST['bpv_nonce'])
            || ! wp_verify_nonce(
                sanitize_text_field(
                    wp_unslash($_POST['bpv_nonce'])
                ),
                'bpv_increment_nonce'
            )
        ) {
            wp_send_json_error(
                ['message' => 'Invalid nonce.'],
                403
            );
            wp_die();
        }

        $postId = absint($_POST['post_id'] ?? 0);

        if ($postId === 0 || get_post_status($postId) !== 'publish') {
            wp_send_json_error(
                ['message' => 'Invalid post.'],
                400
            );
            wp_die();
        }

        // Check counting rules.
        if (! $this->shouldCount()) {
            wp_send_json_success(['counted' => false, 'views' => 0]);
            wp_die();
        }

        $current = (int) get_post_meta($postId, BPV_META_KEY, true);
        $new = $current + 1;
        update_post_meta($postId, BPV_META_KEY, $new);

        wp_send_json_success(['counted' => true, 'views' => $new]);
        wp_die();
    }

    private function shouldCount(): bool
    {
        $settings = Settings::instance();
        $count = (int) $settings->get('count', 1);

        // 0 = guests only, 1 = everyone, 2 = registered only.
        if ($count === 0 && is_user_logged_in()) {
            return false;
        }

        if ($count === 2 && ! is_user_logged_in()) {
            return false;
        }

        // Exclude bots.
        if ($settings->get('exclude_bots') && $this->isBot()) {
            return false;
        }

        return true;
    }

    private function isBot(): bool
    {
        $ua = sanitize_text_field(
            wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')
        );

        if ($ua === '') {
            return true;
        }

        $bots = [
            'bot',
            'crawl',
            'slurp',
            'spider',
            'mediapartners',
            'Googlebot',
            'Bingbot',
            'Baiduspider',
            'YandexBot',
            'DuckDuckBot',
            'facebookexternalhit',
            'Twitterbot',
            'Applebot',
        ];

        $pattern = '/' . implode('|', $bots) . '/i';

        return (bool) preg_match($pattern, $ua);
    }
}
